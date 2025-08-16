<?php

namespace App\ResvPlus\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WhatsappWebhookController
{
    public function handle(Request $request)
    {
        // GET verify
        if ($request->isMethod('get')) {
            if ($request->query('hub_mode') === 'subscribe' || $request->query('hub.mode') === 'subscribe') {
                $verify = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
                if ($verify === env('WA_VERIFY_TOKEN')) {
                    return response($request->query('hub_challenge') ?? $request->query('hub.challenge'), 200);
                }
                return response('Verify token mismatch', 403);
            }
            return response('OK', 200);
        }

        // POST events
        $payload = $request->json()->all();
        Log::info('WA webhook', ['payload'=>$payload]);

        // Find interactive reply -> Accept/Deny
        $entries = $payload['entry'] ?? [];
        foreach ($entries as $entry) {
            foreach (($entry['changes'] ?? []) as $ch) {
                $val = $ch['value'] ?? [];
                $msgs = $val['messages'] ?? [];
                foreach ($msgs as $m) {
                    $from = $m['from'] ?? null;
                    // button reply
                    $btn = $m['interactive']['button_reply']['title'] ?? null;
                    if (!$btn) continue;

                    $btn = strtolower(trim($btn));
                    $statusName = null;
                    if (in_array($btn, ['accept','yes','confirm','welcome'])) $statusName = 'Welcome';
                    if (in_array($btn, ['deny','no','cancel','denied']))    $statusName = 'Denied';
                    if (!$statusName) continue;

                    // Find latest reservation by telephone (E.164 stored in telephone)
                    $row = DB::table('ti_reservations')
                        ->select('reservation_id','telephone','status_id')
                        ->where('telephone',$from)
                        ->orderByDesc('reservation_id')
                        ->first();
                    if (!$row) continue;

                    $statusIds = DB::table('ti_statuses')
                        ->where('status_for','reservation')
                        ->pluck('status_id','status_name');
                    if (!isset($statusIds[$statusName])) continue;

                    $sid = $statusIds[$statusName];

                    DB::transaction(function() use ($row,$sid,$statusName) {
                        DB::table('ti_reservations')
                            ->where('reservation_id',$row->reservation_id)
                            ->update(['status_id'=>$sid,'status_updated_at'=>now()]);

                        DB::table('ti_status_history')->insert([
                            'object_type' => 'reservation',
                            'object_id'   => $row->reservation_id,
                            'status_id'   => $sid,
                            'comment'     => "Updated via WhatsApp: {$statusName}",
                            'notified'    => 0,
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]);
                    });
                }
            }
        }

        return response()->json(['ok'=>true]);
    }
}

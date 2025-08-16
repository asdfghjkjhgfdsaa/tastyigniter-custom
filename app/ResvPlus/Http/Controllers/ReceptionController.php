<?php

namespace App\ResvPlus\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceptionController
{
    public function index(Request $request)
    {
        // Pull latest by date/time; filter lists
        $today = now()->toDateString();

        $statusIds = DB::table('ti_statuses')
            ->where('status_for','reservation')
            ->pluck('status_id','status_name');

        $cameId   = $statusIds['Came']   ?? null;
        $deniedId = $statusIds['Denied'] ?? null;
        $welcomeId= $statusIds['Welcome']?? null;
        $noshowId = $statusIds['No-Show']?? null;

        $greens = DB::table('ti_reservations')
            ->select('reservation_id','first_name','last_name','guest_num','reserve_date','reserve_time','status_id')
            ->where('reserve_date',$today)
            ->whereIn('status_id', array_filter([$cameId, $welcomeId]))
            ->orderBy('reserve_time')->limit(200)->get();

        $reds = DB::table('ti_reservations')
            ->select('reservation_id','first_name','last_name','guest_num','reserve_date','reserve_time','status_id')
            ->where('reserve_date',$today)
            ->whereIn('status_id', array_filter([$deniedId, $noshowId]))
            ->orderBy('reserve_time')->limit(200)->get();

        return response()->view('resvplus/reception', [
            'greens'=>$greens, 'reds'=>$reds,
        ]);
    }

    public function scan(Request $request)
    {
        $token = trim((string)$request->input('token',''));
        // Keyboard wedge usually ends with Enter; we accept hex only
        $token = preg_replace('/[^A-Fa-f0-9]/','',$token);
        if ($token === '' || strlen($token) < 16) {
            return response()->json(['ok'=>false,'reason'=>'Invalid token'], 422);
        }

        $row = DB::table('ti_reservations')
            ->select('reservation_id','first_name','last_name','guest_num','reserve_date','reserve_time','status_id')
            ->whereRaw('qr_token = UNHEX(?)', [$token])
            ->first();

        if (!$row) {
            return response()->json(['ok'=>false,'reason'=>'Token not found'], 404);
        }

        $statusIds = DB::table('ti_statuses')
            ->where('status_for','reservation')
            ->pluck('status_id','status_name');

        $cameId = $statusIds['Came'] ?? null;

        // If already Came, just echo back
        if ($cameId && (int)$row->status_id === (int)$cameId) {
            return response()->json([
                'ok'=>true,'already'=>true,'status'=>'Came','res'=>$row
            ]);
        }

        // Flip to Came + write status history
        if ($cameId) {
            DB::transaction(function() use ($row,$cameId) {
                DB::table('ti_reservations')
                    ->where('reservation_id',$row->reservation_id)
                    ->update(['status_id'=>$cameId,'status_updated_at'=>now()]);

                DB::table('ti_status_history')->insert([
                    'object_type' => 'reservation',
                    'object_id'   => $row->reservation_id,
                    'status_id'   => $cameId,
                    'comment'     => 'Checked-in via QR scan',
                    'notified'    => 0,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            });
            $row->status_id = $cameId;
        }

        return response()->json(['ok'=>true,'status'=>'Came','res'=>$row]);
    }
}

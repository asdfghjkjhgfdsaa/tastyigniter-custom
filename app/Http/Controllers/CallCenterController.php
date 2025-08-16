<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class CallCenterController extends Controller
{
    /** GET /callcenter */
    public function index(Request $request)
    {
        $this->basic($request, env('CALLCENTER_BASIC_AUTH_USER',''), env('CALLCENTER_BASIC_AUTH_PASS',''));
        return view('callcenter.index');
    }

    /** GET /api/callcenter/search?phone=... */
    public function search(Request $request)
    {
        $this->basic($request, env('CALLCENTER_BASIC_AUTH_USER',''), env('CALLCENTER_BASIC_AUTH_PASS',''));
        $phone = trim((string)$request->query('phone',''));
        if ($phone === '') return response()->json(['ok'=>true,'items'=>[]]);

        $items = DB::table('ti_reservations as r')
            ->select('r.reservation_id','r.first_name','r.last_name','r.telephone',
                     'r.reserve_date','r.reserve_time','r.guest_num','r.status_id')
            ->where('r.telephone','LIKE',"%$phone%")
            ->orderByDesc('r.reservation_id')
            ->limit(50)->get();

        $statuses = DB::table('ti_statuses')->pluck('status_name','status_id');
        $items->transform(function($x) use ($statuses){
            $x->status_name = $statuses[$x->status_id] ?? null;
            return $x;
        });

        return response()->json(['ok'=>true,'items'=>$items]);
    }

    /** POST /api/callcenter/whats/send  {phone, body} */
    public function sendWhats(Request $request)
    {
        $this->basic($request, env('CALLCENTER_BASIC_AUTH_USER',''), env('CALLCENTER_BASIC_AUTH_PASS',''));

        $to   = preg_replace('/\D+/','',(string)$request->input('phone',''));
        $body = (string)$request->input('body','');
        if ($to === '' || $body === '') {
            return response()->json(['ok'=>false,'error'=>'phone and body required'],422);
        }

        $waPhoneId = env('WA_PHONE_NUMBER_ID');
        $token     = env('WA_ACCESS_TOKEN');
        if (!$waPhoneId || !$token) return response()->json(['ok'=>false,'error'=>'WA not configured'],500);

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => ['body' => $body],
        ];

        $resp = Http::withToken($token)
            ->acceptJson()
            ->post("https://graph.facebook.com/v20.0/{$waPhoneId}/messages", $payload);

        return response()->json(['ok'=>$resp->successful(),'meta'=>$resp->json()]);
    }

    /** BasicAuth helper */
    private function basic(Request $r, string $user, string $pass): void
    {
        $hdr = $r->header('Authorization');
        $ok = false;
        if ($user !== '' && $pass !== '' && $hdr && str_starts_with($hdr,'Basic ')) {
            $decoded = base64_decode(substr($hdr,6), true) ?: '';
            $ok = hash_equals($user.':'.$pass, $decoded);
        }
        if (!$ok) {
            abort(response('Unauthorized', 401)->withHeaders(['WWW-Authenticate'=>'Basic realm="CallCenter"']));
        }
    }
}

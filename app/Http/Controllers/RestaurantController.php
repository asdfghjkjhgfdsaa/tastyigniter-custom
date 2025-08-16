<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RestaurantController extends Controller
{
    /** GET /restaurant */
    public function dashboard(Request $request)
    {
        $this->basic($request, env('RESTO_BASIC_AUTH_USER',''), env('RESTO_BASIC_AUTH_PASS',''));
        return view('restaurant.dashboard');
    }

    /** GET /api/restaurant/reservations?date=YYYY-MM-DD */
    public function list(Request $request)
    {
        $this->basic($request, env('RESTO_BASIC_AUTH_USER',''), env('RESTO_BASIC_AUTH_PASS',''));
        $date = $request->query('date', Carbon::now()->toDateString());

        $rows = DB::table('ti_reservations as r')
            ->leftJoin('ti_statuses as s','s.status_id','=','r.status_id')
            ->select('r.reservation_id','r.first_name','r.last_name','r.telephone',
                     'r.reserve_date','r.reserve_time','r.guest_num',
                     's.status_name')
            ->where('r.reserve_date','=',$date)
            ->orderBy('r.reserve_time')->orderBy('r.reservation_id')
            ->get();

        return response()->json(['ok'=>true,'items'=>$rows]);
    }

    /** POST /api/restaurant/reservations/{id}/status  JSON: {status:"Welcome|Came|Denied|No-Show|Archived|Pending"} */
    public function setStatus(Request $request, int $id)
    {
        $this->basic($request, env('RESTO_BASIC_AUTH_USER',''), env('RESTO_BASIC_AUTH_PASS',''));
        $statusName = (string)$request->input('status','');
        if ($statusName === '') return response()->json(['ok'=>false,'error'=>'Missing status'],422);

        $sid = DB::table('ti_statuses')
            ->where('status_for','reservation')
            ->where('status_name',$statusName)
            ->value('status_id');

        if (!$sid) return response()->json(['ok'=>false,'error'=>'Unknown status'],422);

        $n = DB::table('ti_reservations')
            ->where('reservation_id',$id)
            ->update(['status_id'=>$sid,'status_updated_at'=>now()]);

        return response()->json(['ok'=> $n>0]);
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
            abort(response('Unauthorized', 401)->withHeaders(['WWW-Authenticate'=>'Basic realm="Restaurant"']));
        }
    }
}

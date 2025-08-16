<?php

namespace App\ResvPlus\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RunTimers extends Command
{
    protected $signature = 'resvplus:run-timers';
    protected $description = 'Apply No-Show and Archive status windows';

    public function handle(): int
    {
        $graceMin = (int)env('RESV_NO_SHOW_GRACE_MIN', 20);
        $archHrs  = (int)env('RESV_ARCHIVE_AFTER_HOURS', 24);

        $statusIds = DB::table('ti_statuses')->where('status_for','reservation')->pluck('status_id','status_name');

        $welcome = $statusIds['Welcome'] ?? null;
        $pending = $statusIds['Pending'] ?? null;
        $noshow  = $statusIds['No-Show'] ?? null;
        $came    = $statusIds['Came'] ?? null;
        $arch    = $statusIds['Archived'] ?? null;

        // No-Show: past now - grace, still Pending/Welcome
        if ($noshow && $welcome && $pending) {
            $cut = now()->subMinutes($graceMin);
            $affected = DB::table('ti_reservations')
              ->whereRaw('STR_TO_DATE(CONCAT(reserve_date," ",reserve_time), "%Y-%m-%d %H:%i:%s") < ?', [$cut])
              ->whereIn('status_id', array_filter([$pending,$welcome]))
              ->pluck('reservation_id');

            foreach ($affected as $rid) {
                DB::transaction(function() use ($rid, $noshow){
                    DB::table('ti_reservations')->where('reservation_id',$rid)->update(['status_id'=>$noshow,'status_updated_at'=>now()]);
                    DB::table('ti_status_history')->insert([
                        'object_type'=>'reservation','object_id'=>$rid,'status_id'=>$noshow,
                        'comment'=>'Auto No-Show','notified'=>0,'created_at'=>now(),'updated_at'=>now(),
                    ]);
                });
            }
        }

        // Archive: > X hours past time and status is Came/Denied/No-Show
        if ($arch && $came && $noshow) {
            $cut = now()->subHours($archHrs);
            $done = DB::table('ti_reservations')
              ->whereRaw('STR_TO_DATE(CONCAT(reserve_date," ",reserve_time), "%Y-%m-%d %H:%i:%s") < ?', [$cut])
              ->whereIn('status_id', array_filter([$came, $noshow, $statusIds['Denied'] ?? null]))
              ->pluck('reservation_id');

            foreach ($done as $rid) {
                DB::transaction(function() use ($rid, $arch){
                    DB::table('ti_reservations')->where('reservation_id',$rid)->update(['status_id'=>$arch,'status_updated_at'=>now()]);
                    DB::table('ti_status_history')->insert([
                        'object_type'=>'reservation','object_id'=>$rid,'status_id'=>$arch,
                        'comment'=>'Auto Archive','notified'=>0,'created_at'=>now(),'updated_at'=>now(),
                    ]);
                });
            }
        }

        $this->info('Timers run complete');
        return self::SUCCESS;
    }
}

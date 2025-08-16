<?php

namespace App\ResvPlus\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SendWhatsappConfirmation implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $reservationId;

    public function __construct(int $reservationId)
    {
        $this->reservationId = $reservationId;
        $this->onQueue('default');
    }

    public function handle(): void
    {
        $envOk = env('WA_ACCESS_TOKEN') && env('WA_PHONE_NUMBER_ID');
        if (!$envOk) { Log::warning('WA env missing'); return; }

        $res = DB::table('ti_reservations')->where('reservation_id',$this->reservationId)->first();
        if (!$res) return;

        // Ensure telephone is E.164 (store as given)
        $phone = $res->telephone;
        if (!$phone) { Log::warning('Reservation has no telephone', ['id'=>$this->reservationId]); return; }

        // Ensure QR token & image exist
        if (empty($res->qr_token) || empty($res->qr_image_path)) {
            $tokenHex = bin2hex(random_bytes((int)(env('QR_TOKEN_BYTES', 16))));
            $relPath  = 'qr/'.$this->reservationId.'_'.$tokenHex.'.png';
            $absPath  = storage_path('app/public/'.$relPath);

            if (!is_dir(dirname($absPath))) @mkdir(dirname($absPath), 0775, true);

            // Generate QR PNG (opaque token only)
            QrCode::format('png')->size(600)->margin(2)->generate($tokenHex, $absPath);

            // Persist binary token + path
            DB::table('ti_reservations')->where('reservation_id',$this->reservationId)->update([
                'qr_token' => DB::raw("UNHEX('{$tokenHex}')"),
                'qr_image_path' => $relPath,
            ]);

            $res->qr_image_path = $relPath;
        }

        $absPath = storage_path('app/public/'.$res->qr_image_path);

        // Upload media to WA
        $media = Http::withToken(env('WA_ACCESS_TOKEN'))
            ->attach('file', file_get_contents($absPath), basename($absPath))
            ->asMultipart()
            ->post("https://graph.facebook.com/v20.0/".env('WA_PHONE_NUMBER_ID')."/media", [
                'type' => 'image/png',
            ])->json();

        $mediaId = $media['id'] ?? null;

        // Send template (optional) or text with image; we’ll use image + caption
        if ($mediaId) {
            $caption = sprintf(
                "Reservation %s %s on %s %s\nTap a button to confirm or cancel.",
                $res->first_name, $res->last_name, (string)$res->reserve_date, (string)$res->reserve_time
            );

            Http::withToken(env('WA_ACCESS_TOKEN'))->post(
                "https://graph.facebook.com/v20.0/".env('WA_PHONE_NUMBER_ID')."/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'interactive',
                'interactive' => [
                    'type' => 'button',
                    'body' => ['text' => $caption],
                    'header' => [
                        'type' => 'image',
                        'image' => ['id' => $mediaId],
                    ],
                    'action' => [
                        'buttons' => [
                            ['type' => 'reply', 'reply' => ['id' => 'accept', 'title' => 'Accept']],
                            ['type' => 'reply', 'reply' => ['id' => 'deny',   'title' => 'Deny']],
                        ],
                    ],
                ],
            ]);
        }
    }
}

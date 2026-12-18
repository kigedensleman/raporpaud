<?php

namespace App\Services;

use App\Models\Core\SystemSetting;
use App\Support\IndonesianPhoneNumber;
use Illuminate\Support\Facades\Http;
use Throwable;

class FonnteWhatsAppSender
{
    /**
     * Send a single, non-sensitive configuration test message.
     * The token is never included in logs or returned in the result.
     *
     * @return array{success: bool, message: string}
     */
    public function sendTest(string $phone, ?string $token = null): array
    {
        return $this->sendMessage(
            $phone,
            'Pesan uji koneksi RaporPAUD. Ini hanya tes layanan WhatsApp; tidak ada data murid yang disertakan.',
            $token,
        );
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function sendMessage(string $phone, string $message, ?string $token = null): array
    {
        $token = filled($token) ? trim($token) : SystemSetting::getValue('whatsapp_otp_fonnte_token', null, true);

        if (! filled($token)) {
            return ['success' => false, 'message' => 'API Token Fonnte belum disimpan.'];
        }

        $target = IndonesianPhoneNumber::normalize($phone);
        if (! $target) {
            return ['success' => false, 'message' => 'Format nomor tidak valid. Gunakan nomor Indonesia, misalnya 0812xxxx atau 62812xxxx.'];
        }

        try {
            $response = Http::asForm()
                ->withHeaders(['Authorization' => $token])
                ->connectTimeout(8)
                ->timeout(20)
                ->post('https://api.fonnte.com/send', [
                    'target' => $target,
                    'message' => $message,
                    'countryCode' => '0',
                ]);
        } catch (Throwable) {
            return ['success' => false, 'message' => 'Tidak dapat menghubungi layanan Fonnte. Periksa koneksi server dan coba lagi.'];
        }

        $payload = $response->json();
        $accepted = is_array($payload)
            && (($payload['status'] ?? $payload['Status'] ?? false) === true);

        if (! $response->successful() || ! $accepted) {
            $reason = strtolower((string) (is_array($payload) ? ($payload['reason'] ?? '') : ''));
            $safeMessage = match (true) {
                str_contains($reason, 'token') => 'Fonnte menolak token. Periksa token dan status perangkat pengirim.',
                str_contains($reason, 'quota') => 'Kuota Fonnte tidak mencukupi untuk mengirim pesan.',
                str_contains($reason, 'target') => 'Fonnte menolak format nomor tujuan.',
                default => 'Fonnte belum menerima pesan. Periksa token, perangkat pengirim, dan kuota.',
            };

            return ['success' => false, 'message' => $safeMessage];
        }

        return ['success' => true, 'message' => 'Fonnte menerima pesan untuk antrean pengiriman. Ini belum memastikan pesan sudah diterima di WhatsApp tujuan.'];
    }
}

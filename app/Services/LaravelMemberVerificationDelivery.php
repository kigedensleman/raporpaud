<?php

namespace App\Services;

use App\Contracts\MemberVerificationDelivery;
use App\Mail\MemberVerificationCodeMail;
use App\Models\Core\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LaravelMemberVerificationDelivery implements MemberVerificationDelivery
{
    public function __construct(private readonly FonnteWhatsAppSender $whatsapp) {}

    public function send(User $user, string $channel, string $code, int $expiresInMinutes): bool
    {
        try {
            if ($channel === 'email') {
                $mailer = config('mail.default');
                $transport = is_string($mailer) ? config("mail.mailers.{$mailer}.transport") : null;
                if (! is_string($transport) || in_array($transport, ['log', 'array', 'failover', 'roundrobin'], true)) {
                    return false;
                }

                Mail::to($user->email)->send(new MemberVerificationCodeMail($code, $expiresInMinutes));

                return true;
            }

            if ($channel === 'whatsapp' && filled($user->whatsapp_phone)) {
                $whatsappProvider = SystemSetting::getValue('whatsapp_otp_provider', 'none');
                $fonnteToken = SystemSetting::getValue('whatsapp_otp_fonnte_token', null, true);
                if ($whatsappProvider !== 'fonnte' || ! filled($fonnteToken)) {
                    return false;
                }

                $result = $this->whatsapp->sendMessage(
                    $user->whatsapp_phone,
                    "Kode verifikasi SmartRapor Anda: {$code}. Berlaku {$expiresInMinutes} menit. Jangan bagikan kode ini kepada siapa pun. Jika Anda tidak meminta kode, abaikan pesan ini.",
                );

                return (bool) ($result['success'] ?? false);
            }
        } catch (Throwable) {
            // Never include the code, recipient, or provider credentials in logs or responses.
            return false;
        }

        return false;
    }
}

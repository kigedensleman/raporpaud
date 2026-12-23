<?php

namespace Tests\Feature;

use App\Mail\MemberVerificationCodeMail;
use App\Models\Core\SystemSetting;
use App\Models\User;
use App\Services\FonnteWhatsAppSender;
use App\Services\LaravelMemberVerificationDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class LaravelMemberVerificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:' . base64_encode(str_repeat('k', 32))]);
    }

    public function test_email_delivery_uses_member_verification_mailable(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $whatsapp = Mockery::mock(FonnteWhatsAppSender::class);
        $delivery = new LaravelMemberVerificationDelivery($whatsapp);
        $user = new User(['name' => 'Member', 'email' => 'member@example.test']);

        $this->assertTrue($delivery->send($user, 'email', '012345', 5));

        Mail::assertSent(MemberVerificationCodeMail::class, function (MemberVerificationCodeMail $mail): bool {
            return $mail->code === '012345' && $mail->expiresInMinutes === 5;
        });
        $whatsapp->shouldNotReceive('sendMessage');
    }

    public function test_email_refuses_log_and_array_transports_so_otp_is_not_logged_or_marked_sent(): void
    {
        Mail::fake();
        $whatsapp = Mockery::mock(FonnteWhatsAppSender::class);
        $delivery = new LaravelMemberVerificationDelivery($whatsapp);
        $user = new User(['name' => 'Member', 'email' => 'member-log@example.test']);

        config(['mail.default' => 'log']);
        $this->assertFalse($delivery->send($user, 'email', '123456', 5));
        config(['mail.default' => 'array']);
        $this->assertFalse($delivery->send($user, 'email', '123456', 5));

        Mail::assertNothingOutgoing();
    }

    public function test_whatsapp_delivery_fails_closed_when_provider_is_not_fonnte(): void
    {
        SystemSetting::setValue('whatsapp_otp_provider', 'none');
        $whatsapp = Mockery::mock(FonnteWhatsAppSender::class);
        $whatsapp->shouldNotReceive('sendMessage');
        $delivery = new LaravelMemberVerificationDelivery($whatsapp);
        $user = new User([
            'name' => 'Member',
            'email' => 'member-disabled-wa@example.test',
            'whatsapp_phone' => '081234567890',
        ]);

        $this->assertFalse($delivery->send($user, 'whatsapp', '123456', 5));
    }

    public function test_whatsapp_delivery_delegates_code_message_to_configured_sender(): void
    {
        SystemSetting::setValue('whatsapp_otp_provider', 'fonnte');
        SystemSetting::setValue('whatsapp_otp_fonnte_token', 'test-token', true);
        $user = new User([
            'name' => 'Member',
            'email' => 'member-wa@example.test',
            'whatsapp_phone' => '081234567890',
        ]);
        $whatsapp = Mockery::mock(FonnteWhatsAppSender::class);
        $whatsapp->shouldReceive('sendMessage')
            ->once()
            ->with($user->whatsapp_phone, Mockery::on(fn (string $message): bool => str_contains($message, '012345')))
            ->andReturn(['success' => true, 'message' => 'accepted']);
        $delivery = new LaravelMemberVerificationDelivery($whatsapp);

        $this->assertTrue($delivery->send($user, 'whatsapp', '012345', 5));
    }
}

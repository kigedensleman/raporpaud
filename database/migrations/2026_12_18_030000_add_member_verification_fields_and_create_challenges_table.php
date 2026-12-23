<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('whatsapp_phone', 32)->nullable()->after('email_verified_at');
            $table->timestamp('whatsapp_verified_at')->nullable()->after('whatsapp_phone');
            $table->string('member_verification_channel', 16)->nullable()->after('whatsapp_verified_at');
            $table->timestamp('member_verified_at')->nullable()->after('member_verification_channel');
        });

        Schema::create('member_verification_challenges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 16);
            $table->string('purpose', 48);
            // HMAC digest of normalized destination; never store the raw destination here.
            $table->char('destination_hash', 64);
            $table->string('code_hash');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();

            $table->index(
                ['user_id', 'channel', 'purpose'],
                'member_verification_user_channel_purpose_index'
            );
            $table->index('expires_at', 'member_verification_expires_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_verification_challenges');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'whatsapp_phone',
                'whatsapp_verified_at',
                'member_verification_channel',
                'member_verified_at',
            ]);
        });
    }
};

<?php

namespace App\Contracts;

use App\Models\User;

interface MemberVerificationDelivery
{
    public function send(User $user, string $channel, string $code, int $expiresInMinutes): bool;
}

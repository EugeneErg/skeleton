<?php

declare(strict_types=1);

namespace App\SignIn;

final readonly class Entrance
{
    public function __construct(public string $user, public string $token) {}
}

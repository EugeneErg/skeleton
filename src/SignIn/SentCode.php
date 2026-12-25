<?php

declare(strict_types=1);

namespace App\SignIn;

final readonly class SentCode
{
    public function __construct(public string $id) {}
}

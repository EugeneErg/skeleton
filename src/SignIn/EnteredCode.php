<?php

declare(strict_types=1);

namespace App\SignIn;

use EugeneErg\Assert\Attributes as A;

final readonly class EnteredCode
{
    public function __construct(public string $id, #[A\Regex('/^\d{6}$/D')] public string $code) {}
}

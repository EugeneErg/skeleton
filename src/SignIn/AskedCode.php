<?php

declare(strict_types=1);

namespace App\SignIn;

use EugeneErg\Assert\Attributes as A;

final readonly class AskedCode
{
    public function __construct(#[A\Email] public string $email) {}
}

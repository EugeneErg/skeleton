<?php

declare(strict_types=1);

namespace App\Tasks;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertConsole\Attributes\Option;

final readonly class ForgetArguments
{
    public function __construct(#[Option('forget those finished so many days ago'), A\Between(0, 3650)] public int $days = 30) {}
}

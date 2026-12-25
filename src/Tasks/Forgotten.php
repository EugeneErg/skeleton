<?php

declare(strict_types=1);

namespace App\Tasks;

final readonly class Forgotten
{
    public function __construct(public string $owner, public int $count) {}
}

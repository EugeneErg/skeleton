<?php

declare(strict_types=1);

namespace App\Tasks;

/** What the job is given: the words by which others ask for it. */
final readonly class ForgetOld
{
    public function __construct(public int $days = 30) {}
}

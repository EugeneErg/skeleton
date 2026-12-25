<?php

declare(strict_types=1);

namespace App\Tasks;

use EugeneErg\Jobs\Attributes\Every;
use EugeneErg\Jobs\Attributes\Job;

/** The same every night, by itself. */
final readonly class ForgetOldTasks
{
    public function __construct(private OldTasks $old) {}

    #[Job('tasks.forget')]
    #[Every('20 3 * * *')]
    public function __invoke(ForgetOld $job): void
    {
        $this->old->forget($job->days);
    }
}

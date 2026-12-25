<?php

declare(strict_types=1);

namespace App\Tasks;

use EugeneErg\Jobs\Attributes\Every;
use EugeneErg\Jobs\Attributes\Job;
use Psr\Clock\ClockInterface;

/** The same every night, by itself. */
final readonly class ForgetOldTasks
{
    public function __construct(private Tasks $tasks, private ClockInterface $clock) {}

    #[Job('tasks.forget')]
    #[Every('20 3 * * *')]
    public function __invoke(ForgetOld $job): void
    {
        $this->tasks->forgetFinished($this->clock->now()->modify("-{$job->days} days"));
    }
}

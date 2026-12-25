<?php

declare(strict_types=1);

namespace App\Tasks;

use EugeneErg\Sync\Signals;
use Psr\Clock\ClockInterface;

/** Forgets what was finished long ago, and lets those who look at it know. */
final readonly class OldTasks
{
    public function __construct(private Tasks $tasks, private Signals $signals, private ClockInterface $clock) {}

    /** @return int how many were forgotten */
    public function forget(int $days): int
    {
        $forgotten = $this->tasks->forgetFinished($this->clock->now()->modify("-{$days} days"));
        $this->signals->changed(...array_map(static fn(Forgotten $of): string => TasksTopic::of($of->owner), $forgotten));

        return array_sum(array_column($forgotten, 'count'));
    }
}

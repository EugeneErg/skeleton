<?php

declare(strict_types=1);

namespace App\Tasks;

use EugeneErg\AssertConsole\Attributes\Command;
use EugeneErg\AssertConsole\Output;
use Psr\Clock\ClockInterface;

#[Command('tasks:forget', 'Removes the tasks finished long ago')]
final readonly class ForgetTasks
{
    public function __construct(private Tasks $tasks, private ClockInterface $clock) {}

    public function __invoke(ForgetArguments $arguments, Output $output): void
    {
        $count = $this->tasks->forgetFinished($this->clock->now()->modify("-{$arguments->days} days"));
        $output->line("Forgotten: {$count}.");
    }
}

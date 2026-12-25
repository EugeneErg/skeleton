<?php

declare(strict_types=1);

namespace App\Tasks;

use EugeneErg\AssertConsole\Attributes\Command;
use EugeneErg\AssertConsole\Output;

#[Command('tasks:forget', 'Removes the tasks finished long ago')]
final readonly class ForgetTasks
{
    public function __construct(private OldTasks $old) {}

    public function __invoke(ForgetArguments $arguments, Output $output): void
    {
        $count = $this->old->forget($arguments->days);
        $output->line("Forgotten: {$count}.");
    }
}

<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Tasks\Migrations\CreateTasks;
use App\Tasks\Sync\TaskSync;
use EugeneErg\Framework\Database\DatabaseModule;
use EugeneErg\Framework\Definition;
use EugeneErg\Framework\Module;
use Override;

/** An example of all that a module may have. Write your own beside it, and remove this one. */
final class TasksModule implements Module
{
    #[Override]
    public function define(Definition $module): void
    {
        $module->uses(DatabaseModule::class);
        $module->bind(Tasks::class, TasksInDatabase::class);
        $module->sync(TaskSync::class);
        $module->command(ForgetTasks::class);
        $module->jobs(ForgetOldTasks::class);
        $module->migrations(CreateTasks::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Tasks\Http\ShowPhoto;
use App\Tasks\Migrations\AddPhoto;
use App\Tasks\Migrations\CreateTasks;
use App\Tasks\Sync\TaskSync;
use EugeneErg\Framework\Database\DatabaseModule;
use EugeneErg\Framework\Definition;
use EugeneErg\Framework\Http\WebModule;
use EugeneErg\Framework\Module;
use EugeneErg\Framework\SignIn\SignedIn;
use EugeneErg\Framework\SignIn\SignInModule;
use EugeneErg\Framework\Uploads\UploadsModule;
use Override;

/** An example of all that a module may have. Write your own beside it, and remove this one. */
final class TasksModule implements Module
{
    #[Override]
    public function define(Definition $module): void
    {
        $module->uses(DatabaseModule::class, SignInModule::class, UploadsModule::class, WebModule::class);
        $module->bind(Tasks::class, TasksInDatabase::class);
        $module->sync(TaskSync::class);
        $module->commands(ForgetTasks::class);
        $module->jobs(ForgetOldTasks::class);
        $module->migrations(CreateTasks::class, AddPhoto::class);
        $module->route('GET', '/photos/{photo}', ShowPhoto::class, SignedIn::class);
    }
}

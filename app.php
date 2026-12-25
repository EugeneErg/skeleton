<?php

declare(strict_types=1);

use App\Site\SiteModule;
use App\Tasks\TasksModule;
use EugeneErg\Framework\App;
use EugeneErg\Framework\Cors\CorsModule;
use EugeneErg\Framework\Database\DatabaseModule;
use EugeneErg\Framework\Http\WebModule;
use EugeneErg\Framework\Jobs\JobsModule;
use EugeneErg\Framework\Sync\SyncModule;

return new App(
    // ready ones
    new DatabaseModule(),
    new WebModule(),
    new CorsModule(),
    new SyncModule(),
    new JobsModule(),
    // your own
    new SiteModule(),
    new TasksModule(),
);

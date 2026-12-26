<?php

declare(strict_types=1);

use App\Live\LiveModule;
use App\SignIn\CodeModule;
use App\Site\SiteModule;
use App\Tasks\TasksModule;
use EugeneErg\Framework\App;
use EugeneErg\Framework\Cors\CorsModule;
use EugeneErg\Framework\Database\DatabaseModule;
use EugeneErg\Framework\Http\WebModule;
use EugeneErg\Framework\Jobs\JobsModule;
use EugeneErg\Framework\SignIn\SignInModule;
use EugeneErg\Framework\Sync\SyncModule;
use EugeneErg\Framework\Uploads\UploadsModule;

return new App(
    // ready ones
    new DatabaseModule(),
    new WebModule(),
    new CorsModule(),
    new SyncModule(),
    new JobsModule(),
    new SignInModule(),
    new UploadsModule(),
    // your own
    new SiteModule(),
    new CodeModule(),
    new LiveModule(),
    new TasksModule(),
);

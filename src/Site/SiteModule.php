<?php

declare(strict_types=1);

namespace App\Site;

use EugeneErg\AssertSync\AssertHydrator;
use EugeneErg\Framework\Definition;
use EugeneErg\Framework\Http\WebModule;
use EugeneErg\Framework\Module;
use EugeneErg\Router\ForEveryone;
use EugeneErg\Sync\Contracts\Accounts;
use EugeneErg\Sync\Contracts\Hydrator;
use Override;

/** What is of the whole site, and not of one part of it. */
final class SiteModule implements Module
{
    #[Override]
    public function define(Definition $module): void
    {
        $module->uses(WebModule::class);
        $module->bind(Accounts::class, Everybody::class);
        $module->share(Accounts::class);
        $module->bind(Hydrator::class, AssertHydrator::class); // the arguments of sync are checked by the rules of Assert
        $module->share(Hydrator::class);
        $module->route('GET', '/health', Health::class, new ForEveryone());
    }
}

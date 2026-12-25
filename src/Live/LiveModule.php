<?php

declare(strict_types=1);

namespace App\Live;

use EugeneErg\Framework\Definition;
use EugeneErg\Framework\Module;
use Override;

/** By what it is told that something has changed. Another way is one more class here; the rest of the code does not know. */
final class LiveModule implements Module
{
    #[Override]
    public function define(Definition $module): void
    {
        $module->settings(LiveSettings::class);
        $module->signals(ToBrowsers::class);
    }
}

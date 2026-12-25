<?php

declare(strict_types=1);

namespace App\Tests\Tasks;

use EugeneErg\Sync\Contracts\SignalSender;
use Override;

/** Remembers the signals. */
final class Heard implements SignalSender
{
    /** @var list<list<string>> */
    public array $topics = [];

    #[Override]
    public function send(array $topics): void
    {
        $this->topics[] = $topics;
    }
}

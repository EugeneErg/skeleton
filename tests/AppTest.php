<?php

declare(strict_types=1);

namespace App\Tests;

use EugeneErg\AssertContainer\Problem;
use EugeneErg\Framework\App;

/**
 * @internal
 */
final class AppTest extends ApplicationCase
{
    public function testItIsPutTogetherRight(): void
    {
        /** @var App $app */
        $app = require __DIR__ . '/../app.php';

        self::assertSame([], array_map(static fn(Problem $problem): string => $problem->text(), $app->check()->problems));
    }

    public function testItIsAlive(): void
    {
        self::assertSame(204, $this->statusOf('/health'));
        self::assertSame(404, $this->statusOf('/nothing'));
    }
}

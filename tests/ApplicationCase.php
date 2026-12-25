<?php

declare(strict_types=1);

namespace App\Tests;

use EugeneErg\AssertConsole\MemoryOutput;
use EugeneErg\AssertEnv\Environment;
use EugeneErg\Framework\App;
use EugeneErg\Preparer\Sql;
use EugeneErg\PreparerPdo\Connection;
use EugeneErg\Sync\Testing\Front;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Override;
use PHPUnit\Framework\TestCase;

/** The whole application with a real database, empty before every test. */
abstract class ApplicationCase extends TestCase
{
    private App $app;
    private Environment $environment;

    #[Override]
    protected function setUp(): void
    {
        /** @var App $app */
        $app = require __DIR__ . '/../app.php';
        $this->app = $app;
        $this->environment = new Environment(getenv());

        if (preg_match('/dbname=\w+_test(;|$)/D', (string) getenv('DATABASE_DSN')) !== 1) {
            throw new LogicException('The tests empty the database, so its name must end with _test: see DATABASE_DSN.');
        }

        $this->console('migrate');
        $this->service(Connection::class)->execute(Sql::statement('DELETE FROM tasks'));
        $this->service(Connection::class)->execute(Sql::statement('DELETE FROM jobs'));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    final protected function service(string $class): object
    {
        return $this->app->start($this->environment)->get($class);
    }

    /** @return list<string> what the command has written */
    final protected function console(string $command, string ...$arguments): array
    {
        $output = new MemoryOutput();
        $code = $this->app->console($this->environment, $output)->run(['console', $command, ...array_values($arguments)]);
        self::assertSame(0, $code, implode("\n", $output->lines()));

        return $output->lines();
    }

    final protected function front(): Front
    {
        return new Front($this->app->http($this->environment), new Psr17Factory());
    }

    final protected function statusOf(string $address): int
    {
        return $this->app->http($this->environment)->handle(new ServerRequest('GET', $address))->getStatusCode();
    }
}

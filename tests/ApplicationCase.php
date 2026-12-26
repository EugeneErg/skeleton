<?php

declare(strict_types=1);

namespace App\Tests;

use Closure;
use EugeneErg\AssertConsole\MemoryOutput;
use EugeneErg\AssertEnv\Environment;
use EugeneErg\Framework\App;
use EugeneErg\Preparer\Sql;
use EugeneErg\PreparerPdo\Connection;
use EugeneErg\Sessions\Sessions;
use EugeneErg\Sync\Testing\Front;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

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
        $this->environment = new Environment(['UPLOADS_FOLDER' => sys_get_temp_dir() . '/app-files', 'CODE_SECRET' => str_repeat('s', 32), 'CODES_BY' => 'log', ...getenv()]);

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

    /** @param null|string $user the id of who has signed in, null for a guest */
    final protected function front(?string $user = null): Front
    {
        return new Front($this->app->http($this->environment), new Psr17Factory(), $this->headers($user));
    }

    /**
     * @param Closure(): mixed $work
     *
     * @return string what the application has written to its log meanwhile
     */
    final protected function logOf(Closure $work): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'log');
        $before = (string) ini_set('error_log', $file);

        try {
            $work();

            return (string) file_get_contents($file);
        } finally {
            ini_set('error_log', $before);
            unlink($file);
        }
    }

    /**
     * @param array<string, string> $body
     *
     * @return array{int, array<mixed>} the status and the data of the answer
     */
    final protected function post(string $address, array $body = [], ?string $token = null): array
    {
        $headers = ['Content-Type' => 'application/json', ...($token === null ? [] : ['Authorization' => "Bearer {$token}"])];
        $request = new ServerRequest('POST', $address, $headers, json_encode((object) $body, JSON_THROW_ON_ERROR));
        $response = $this->app->http($this->environment)->handle($request);
        $data = json_decode((string) $response->getBody(), true);

        return [$response->getStatusCode(), \is_array($data) ? $data : []];
    }

    final protected function statusOf(string $address): int
    {
        return $this->get($address)->getStatusCode();
    }

    /** @param null|string $user the id of who has signed in, null for a guest */
    final protected function get(string $address, ?string $user = null): ResponseInterface
    {
        return $this->app->http($this->environment)->handle(new ServerRequest('GET', $address, $this->headers($user)));
    }

    /** @return array<string, string> */
    private function headers(?string $user): array
    {
        return $user === null ? [] : ['Authorization' => 'Bearer ' . $this->service(Sessions::class)->start($user)->token];
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Tasks;

use App\Tasks\ForgetOld;
use App\Tasks\OldTasks;
use App\Tasks\Tasks;
use App\Tasks\TasksTopic;
use App\Tests\ApplicationCase;
use EugeneErg\Jobs\Jobs;
use EugeneErg\Sync\Reading\ErrorCode;
use EugeneErg\Sync\Reading\ReadError;
use EugeneErg\Sync\Signals;
use EugeneErg\Sync\Testing\Front;
use EugeneErg\Sync\Topics;
use Psr\Clock\ClockInterface;
use Psr\Log\NullLogger;

/**
 * @internal
 */
final class TasksTest extends ApplicationCase
{
    public function testTheFrontAddsATaskAndFinishesIt(): void
    {
        $front = $this->front('anna');
        $id = Front::newId();
        $front->run('addTask', ['id' => $id, 'title' => 'Write a module']);
        $front->run('addTask', ['id' => Front::newId(), 'title' => 'Remove the example']);
        $front->run('finishTask', ['id' => $id]);

        self::assertSame(
            [['title' => 'Write a module', 'isDone' => true], ['title' => 'Remove the example', 'isDone' => false]],
            $front->list('tasks', ['title', 'isDone']),
        );
    }

    public function testATaskHasATitle(): void
    {
        $refusal = $this->front('anna')->refusal('addTask', ['id' => Front::newId(), 'title' => '']);

        self::assertSame('/title', $refusal->violations[0]->pointer ?? null);
        self::assertSame([], $this->front('anna')->list('tasks', ['title']));
    }

    public function testFinishedTasksAreForgotten(): void
    {
        $tasks = $this->service(Tasks::class);
        $tasks->finish('anna', $tasks->add('anna', 'Done'));
        $tasks->add('anna', 'Not done');

        self::assertSame(['Forgotten: 0.'], $this->console('tasks:forget'));
        self::assertSame(['Forgotten: 1.'], $this->console('tasks:forget', '--days=0'));
        self::assertSame([['title' => 'Not done']], $this->front('anna')->list('tasks', ['title']));
    }

    public function testTheyAreForgottenInTheBackgroundToo(): void
    {
        $tasks = $this->service(Tasks::class);
        $tasks->finish('anna', $tasks->add('anna', 'Done'));
        $this->service(Jobs::class)->add(new ForgetOld(days: 0));

        self::assertSame(['Jobs: 1.'], $this->console('jobs:work', '--once'));
        self::assertSame([], $tasks->take('anna', 1));
    }

    public function testWhoseTasksAreForgottenHearsOfIt(): void
    {
        $tasks = $this->service(Tasks::class);
        $tasks->finish('anna', $tasks->add('anna', 'Done'));
        $tasks->finish('anna', $tasks->add('anna', 'Done too'));
        $tasks->add('boris', 'Not done');
        $topics = new Topics('a secret of the test');
        $heard = new Heard();

        self::assertSame(2, (new OldTasks($tasks, new Signals($topics, new NullLogger(), $heard), $this->service(ClockInterface::class)))->forget(0));
        self::assertSame([[$topics->hash(TasksTopic::of('anna'))]], $heard->topics);
    }

    public function testNobodyReachesTheTasksOfAnother(): void
    {
        $id = Front::newId();
        $key = $this->front('anna')->run('addTask', ['id' => $id, 'title' => 'Of Anna'])->key($id);

        self::assertSame([], $this->front('boris')->list('tasks', ['title']));
        self::assertSame('no_task', $this->front('boris')->refusal('finishTask', ['id' => $key])->reason);
        self::assertSame([['title' => 'Of Anna', 'isDone' => false]], $this->front('anna')->list('tasks', ['title', 'isDone']));
    }

    public function testAGuestHasNoTasks(): void
    {
        $log = $this->logOf(function (): void {
            try {
                $this->front()->list('tasks', ['title']);
                self::fail('A guest has got the list.');
            } catch (ReadError $error) {
                self::assertSame(ErrorCode::Denied, $error->error);
            }
        });

        self::assertStringContainsString('Sign in to see your tasks.', $log);
    }
}

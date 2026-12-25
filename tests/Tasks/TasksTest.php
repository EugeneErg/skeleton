<?php

declare(strict_types=1);

namespace App\Tests\Tasks;

use App\Tasks\ForgetOld;
use App\Tasks\Tasks;
use App\Tests\ApplicationCase;
use EugeneErg\Jobs\Jobs;
use EugeneErg\Sync\Testing\Front;

/**
 * @internal
 */
final class TasksTest extends ApplicationCase
{
    public function testTheFrontAddsATaskAndFinishesIt(): void
    {
        $front = $this->front();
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
        $refusal = $this->front()->refusal('addTask', ['id' => Front::newId(), 'title' => '']);

        self::assertSame('/title', $refusal->violations[0]->pointer ?? null);
        self::assertSame([], $this->front()->list('tasks', ['title']));
    }

    public function testFinishedTasksAreForgotten(): void
    {
        $tasks = $this->service(Tasks::class);
        $tasks->finish($tasks->add('Done'));
        $tasks->add('Not done');

        self::assertSame(['Forgotten: 0.'], $this->console('tasks:forget'));
        self::assertSame(['Forgotten: 1.'], $this->console('tasks:forget', '--days=0'));
        self::assertSame([['title' => 'Not done']], $this->front()->list('tasks', ['title']));
    }

    public function testTheyAreForgottenInTheBackgroundToo(): void
    {
        $tasks = $this->service(Tasks::class);
        $tasks->finish($tasks->add('Done'));
        $this->service(Jobs::class)->add(new ForgetOld(days: 0));

        self::assertSame(['Jobs: 1.'], $this->console('jobs:work', '--once'));
        self::assertSame([], $tasks->take(1));
    }
}

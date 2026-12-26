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
use EugeneErg\Sync\Testing\Front;
use EugeneErg\Sync\Testing\Heard;
use EugeneErg\Sync\Topics;
use EugeneErg\Preparer\Sql;
use EugeneErg\PreparerPdo\Connection;
use Psr\Clock\ClockInterface;

/**
 * @internal
 */
final class TasksTest extends ApplicationCase
{
    private const string GIF = "GIF89a\x01\0\x01\0\x80\0\0\0\0\0\xFF\xFF\xFF!\xF9\x04\x01\0\0\0\0,\0\0\0\0\x01\0\x01\0\0\x02\x01D\0;";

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
        $heard = new Heard(new Topics('a secret of the test'));

        self::assertSame(2, (new OldTasks($tasks, $heard->signals(), $this->service(ClockInterface::class)))->forget(0));
        self::assertSame([1, 0], [$heard->times(TasksTopic::of('anna')), $heard->times(TasksTopic::of('boris'))]);
    }

    public function testATaskHasAPhotoThatOnlyItsOwnerSees(): void
    {
        $front = $this->front('anna');
        $id = Front::newId();
        $key = $front->run('addTask', ['id' => $id, 'title' => 'Paint it', 'photo' => $front->file(self::GIF)])->key($id);
        $photo = $front->list('tasks', ['photo'])[0]['photo'] ?? null;
        self::assertIsString($photo);

        $shown = $this->get($photo, 'anna');
        self::assertSame([200, 'image/webp'], [$shown->getStatusCode(), $shown->getHeaderLine('Content-Type')]);
        self::assertSame([404, 401], [$this->get($photo, 'boris')->getStatusCode(), $this->get($photo)->getStatusCode()]);

        $front->run('finishTask', ['id' => $key]);
        self::assertSame(['Forgotten: 1.'], $this->console('tasks:forget', '--days=0'));
        self::assertSame(404, $this->get($photo, 'anna')->getStatusCode());
        self::assertNotContains(basename($photo), $this->kept(), 'the file goes with the task');
    }

    public function testAPhotoIsAPicture(): void
    {
        $front = $this->front('anna');
        $page = $front->file('<!DOCTYPE html><script>steal()</script>');

        self::assertSame('not_a_photo', $front->refusal('addTask', ['id' => Front::newId(), 'title' => 'Paint it', 'photo' => $page])->reason);
        self::assertSame([], $front->list('tasks', ['title']));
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

    /** @return list<string> the ids of the files that are kept */
    private function kept(): array
    {
        $rows = $this->service(Connection::class)->fetchAll(Sql::statement('SELECT id FROM uploads WHERE expires_at IS NULL'));

        return array_map(static fn(array $row): string => \is_string($row['id'] ?? null) ? $row['id'] : '', $rows);
    }
}

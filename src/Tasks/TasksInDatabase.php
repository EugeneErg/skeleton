<?php

declare(strict_types=1);

namespace App\Tasks;

use DateTimeImmutable;
use EugeneErg\Preparer\Source\Rows;
use EugeneErg\Preparer\Type\AbstractType;
use EugeneErg\PreparerPdo\Connection;
use LogicException;
use Override;
use Psr\Clock\ClockInterface;

final readonly class TasksInDatabase implements Tasks
{
    public function __construct(private Connection $database, private TaskTable $table, private ClockInterface $clock) {}

    #[Override]
    public function take(int $limit, ?int $after = null, ?int $until = null): array
    {
        $tasks = $this->table->tasks;
        $rows = (new Rows(limit: $limit))->from($tasks)->orderBy($tasks->id);

        if ($after !== null) {
            $rows->where($tasks->getInteger('id')->greater($after));
        }

        if ($until !== null) {
            $rows->where($tasks->getInteger('id')->lessOrEquals($until));
        }

        return $this->all($rows);
    }

    #[Override]
    public function some(array $ids): array
    {
        return $this->all((new Rows())->from($this->table->tasks)->where($this->table->tasks->id->in(...$ids)));
    }

    #[Override]
    public function add(string $title): int
    {
        $new = (new Rows())->insert($this->table->tasks, ['revision' => 1, 'title' => $title, 'finished_at' => null]);
        $added = $this->database->fetchOne($new->select($this->columns()), class: Task::class);

        return $added->id ?? throw new LogicException('The database has not told what it has added.');
    }

    #[Override]
    public function finish(int $id): void
    {
        $tasks = $this->table->tasks;
        $this->database->execute((new Rows())
            ->from($tasks)
            ->where($tasks->id->equals($id))
            ->where($tasks->finished_at->isNull())
            ->update($tasks, ['revision' => $tasks->getInteger('revision')->plus(1), 'finished_at' => $this->clock->now()]));
    }

    #[Override]
    public function forgetFinished(DateTimeImmutable $before): int
    {
        $tasks = $this->table->tasks;

        return $this->database->execute((new Rows())
            ->from($tasks)
            ->where($tasks->getDateTime('finished_at')->lessOrEquals($before))
            ->delete($tasks));
    }

    /** @return list<Task> made by the names of its constructor */
    private function all(Rows $rows): array
    {
        return $this->database->fetchAll($rows->select($this->columns()), class: Task::class);
    }

    /** @return array<string, AbstractType> */
    private function columns(): array
    {
        $tasks = $this->table->tasks;

        return ['id' => $tasks->id, 'revision' => $tasks->revision, 'title' => $tasks->title, 'isDone' => $tasks->finished_at->isNull()->not()];
    }
}

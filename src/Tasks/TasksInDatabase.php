<?php

declare(strict_types=1);

namespace App\Tasks;

use DateTimeImmutable;
use EugeneErg\Preparer\Source\Rows;
use EugeneErg\Preparer\Type\AbstractType;
use EugeneErg\PreparerPdo\Connection;
use EugeneErg\Uploads\Uploads;
use LogicException;
use Override;
use Psr\Clock\ClockInterface;

final readonly class TasksInDatabase implements Tasks
{
    public function __construct(private Connection $database, private TaskTable $table, private ClockInterface $clock, private Uploads $uploads) {}

    #[Override]
    public function take(string $owner, int $limit, ?int $after = null, ?int $until = null): array
    {
        $tasks = $this->table->tasks;
        $rows = (new Rows(limit: $limit))->from($tasks)->where($tasks->owner->equals($owner))->orderBy($tasks->id);

        if ($after !== null) {
            $rows->where($tasks->getInteger('id')->greater($after));
        }

        if ($until !== null) {
            $rows->where($tasks->getInteger('id')->lessOrEquals($until));
        }

        return $this->all($rows);
    }

    #[Override]
    public function some(string $owner, array $ids): array
    {
        $tasks = $this->table->tasks;

        return $this->all((new Rows())->from($tasks)->where($tasks->owner->equals($owner))->where($tasks->id->in(...$ids)));
    }

    #[Override]
    public function add(string $owner, string $title, ?string $photo = null): int
    {
        $new = (new Rows())->insert($this->table->tasks, ['owner' => $owner, 'revision' => 1, 'title' => $title, 'finished_at' => null, 'photo' => $photo]);

        return $this->database->transaction(function () use ($new, $photo): int {
            if ($photo !== null) {
                $this->uploads->keep($photo);
            }

            $added = $this->database->fetchOne($new->select($this->columns()), class: Task::class);

            return $added->id ?? throw new LogicException('The database has not told what it has added.');
        });
    }

    #[Override]
    public function hasPhoto(string $owner, string $photo): bool
    {
        $tasks = $this->table->tasks;

        return $this->all((new Rows(limit: 1))->from($tasks)->where($tasks->owner->equals($owner))->where($tasks->photo->equals($photo))) !== [];
    }

    #[Override]
    public function finish(string $owner, int $id): bool
    {
        $tasks = $this->table->tasks;
        $this->database->execute((new Rows())
            ->from($tasks)
            ->where($tasks->owner->equals($owner))
            ->where($tasks->id->equals($id))
            ->where($tasks->finished_at->isNull())
            ->update($tasks, ['revision' => $tasks->getInteger('revision')->plus(1), 'finished_at' => $this->clock->now()]));

        return $this->some($owner, [$id]) !== [];
    }

    #[Override]
    public function forgetFinished(DateTimeImmutable $before): array
    {
        $tasks = $this->table->tasks;
        $old = static fn(): Rows => (new Rows())->from($tasks)->where($tasks->getDateTime('finished_at')->lessOrEquals($before));

        return $this->database->transaction(function () use ($tasks, $old): array {
            $rows = $old()->groupBy($tasks->owner);
            $counts = $this->database->fetchAll($rows->select(['owner' => $tasks->owner, 'count' => $rows->count()]), class: Forgotten::class);

            foreach ($this->all($old()->where($tasks->photo->isNull()->not())) as $task) {
                $this->uploads->drop((string) $task->photo);
            }

            $this->database->execute($old()->delete($tasks));

            return $counts;
        });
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

        return ['id' => $tasks->id, 'revision' => $tasks->revision, 'title' => $tasks->title, 'isDone' => $tasks->finished_at->isNull()->not(), 'photo' => $tasks->photo];
    }
}

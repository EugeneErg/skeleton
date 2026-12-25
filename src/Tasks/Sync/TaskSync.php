<?php

declare(strict_types=1);

namespace App\Tasks\Sync;

use App\Tasks\Tasks;
use EugeneErg\Sync\Attributes\Command;
use EugeneErg\Sync\Attributes\Lookup;
use EugeneErg\Sync\Attributes\Read;
use EugeneErg\Sync\Commands\Context as CommandContext;
use EugeneErg\Sync\Reading\Context;
use EugeneErg\Sync\Reading\Page;
use EugeneErg\Sync\Reading\Slice;

/** What the front may see and do. */
final readonly class TaskSync
{
    /** Who has read the list reads it again when this changes. */
    private const string TOPIC = 'tasks';

    public function __construct(private Tasks $tasks) {}

    /** All the tasks, the old ones first. */
    #[Read('tasks', TaskView::class)]
    public function tasks(Page $page, Context $context): Slice
    {
        $context->follow(self::TOPIC);
        $tasks = $this->tasks->take($page->size + 1, self::cursor($page->after), self::cursor($page->until));

        return Slice::of(array_map(TaskView::of(...), $tasks), $page, static fn(TaskView $task): string => (string) $task->id);
    }

    /**
     * @param list<int> $ids
     *
     * @return list<TaskView>
     */
    #[Lookup(TaskView::class)]
    public function some(array $ids, Context $context): array
    {
        $context->follow(self::TOPIC);

        return array_map(TaskView::of(...), $this->tasks->some($ids));
    }

    /** Adds a task to the end of the list. */
    #[Command('addTask')]
    public function add(NewTask $new, CommandContext $context): void
    {
        $context->created($new->id, $this->tasks->add($new->title));
        $context->changed(self::TOPIC);
    }

    /** Marks a task as done. */
    #[Command('finishTask')]
    public function finish(FinishedTask $task, CommandContext $context): void
    {
        $this->tasks->finish($task->id);
        $context->changed(self::TOPIC);
    }

    private static function cursor(?string $cursor): ?int
    {
        return $cursor === null ? null : (int) $cursor;
    }
}

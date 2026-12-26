<?php

declare(strict_types=1);

namespace App\Tasks\Sync;

use App\Tasks\Tasks;
use App\Tasks\TasksTopic;
use EugeneErg\Sync\Attributes\Command;
use EugeneErg\Sync\Attributes\Lookup;
use EugeneErg\Sync\Attributes\Read;
use EugeneErg\Sync\Commands\Context as CommandContext;
use EugeneErg\Sync\Commands\Rejected;
use EugeneErg\Sync\Reading\Context;
use EugeneErg\Sync\Reading\Denied;
use EugeneErg\Sync\Reading\Page;
use EugeneErg\Sync\Reading\Slice;
use EugeneErg\Uploads\FileResponses;
use EugeneErg\Uploads\Uploads;

/** What the front may see and do. */
final readonly class TaskSync
{
    public function __construct(private Tasks $tasks, private Uploads $uploads) {}

    /** The tasks of the user, the old ones first. */
    #[Read('tasks', TaskView::class)]
    public function tasks(Page $page, Context $context): Slice
    {
        $owner = self::owner($context);
        $context->follow(TasksTopic::of($owner));
        $tasks = $this->tasks->take($owner, $page->size + 1, self::cursor($page->after), self::cursor($page->until));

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
        $owner = self::owner($context);
        $context->follow(TasksTopic::of($owner));

        return array_map(TaskView::of(...), $this->tasks->some($owner, $ids));
    }

    /** Adds a task to the end of the list. */
    #[Command('addTask', rejects: ['not_a_photo' => 'A browser does not show such a file.'])]
    public function add(NewTask $new, CommandContext $context): void
    {
        // what the file is, its content tells: what is said of it is not to be believed
        if ($new->photo !== null && !\in_array($this->uploads->type($new->photo), FileResponses::IMAGES, true)) {
            throw new Rejected('not_a_photo', 'It is no picture that a browser shows.');
        }

        $context->created($new->id, $this->tasks->add($context->account->id, $new->title, $new->photo));
        $context->changed(TasksTopic::of($context->account->id));
    }

    /** Marks a task as done. */
    #[Command('finishTask')]
    public function finish(FinishedTask $task, CommandContext $context): void
    {
        if (!$this->tasks->finish($context->account->id, $task->id)) {
            throw new Rejected('no_task', 'There is no such task.');
        }

        $context->changed(TasksTopic::of($context->account->id));
    }

    private static function owner(Context $context): string
    {
        return $context->account->id ?? throw new Denied('Sign in to see your tasks.');
    }

    private static function cursor(?string $cursor): ?int
    {
        return $cursor === null ? null : (int) $cursor;
    }
}

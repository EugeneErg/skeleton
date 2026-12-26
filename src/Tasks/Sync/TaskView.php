<?php

declare(strict_types=1);

namespace App\Tasks\Sync;

use App\Tasks\Task;
use EugeneErg\Sync\Attributes\Key;
use EugeneErg\Sync\Attributes\Type;
use EugeneErg\Sync\Attributes\Version;

/** Something to do. */
#[Type('task')]
final readonly class TaskView
{
    /**
     * @param string      $title  what is to be done
     * @param bool        $isDone whether it is done already
     * @param null|string $photo  the address of a picture of it
     */
    public function __construct(#[Key] public int $id, #[Version] public int $revision, public string $title, public bool $isDone, public ?string $photo) {}

    public static function of(Task $task): self
    {
        return new self($task->id, $task->revision, $task->title, $task->isDone, $task->photo === null ? null : "/photos/{$task->photo}");
    }
}

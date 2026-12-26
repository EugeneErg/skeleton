<?php

declare(strict_types=1);

namespace App\Tasks;

use DateTimeImmutable;

interface Tasks
{
    /** @return list<Task> of this user, in the order they were added, after one and up to another */
    public function take(string $owner, int $limit, ?int $after = null, ?int $until = null): array;

    /**
     * @param list<int> $ids
     *
     * @return list<Task> those of them that are of this user
     */
    public function some(string $owner, array $ids): array;

    /**
     * @param null|string $photo the id of a file; it is kept with the task, and goes with it
     *
     * @return int the id of the new one
     */
    public function add(string $owner, string $title, ?string $photo = null): int;

    /** @return bool whether the photo is of a task of this user */
    public function hasPhoto(string $owner, string $photo): bool;

    /** @return bool whether the user has such a task */
    public function finish(string $owner, int $id): bool;

    /** @return list<Forgotten> whose tasks were forgotten, and how many */
    public function forgetFinished(DateTimeImmutable $before): array;
}

<?php

declare(strict_types=1);

namespace App\Tasks;

use DateTimeImmutable;

interface Tasks
{
    /** @return list<Task> in the order they were added, after one and up to another */
    public function take(int $limit, ?int $after = null, ?int $until = null): array;

    /**
     * @param list<int> $ids
     *
     * @return list<Task>
     */
    public function some(array $ids): array;

    /** @return int the id of the new one */
    public function add(string $title): int;

    public function finish(int $id): void;

    /** @return int how many were forgotten */
    public function forgetFinished(DateTimeImmutable $before): int;
}

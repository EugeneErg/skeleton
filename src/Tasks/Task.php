<?php

declare(strict_types=1);

namespace App\Tasks;

final readonly class Task
{
    public function __construct(public int $id, public int $revision, public string $title, public bool $isDone, public ?string $photo = null) {}
}

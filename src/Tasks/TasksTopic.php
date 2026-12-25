<?php

declare(strict_types=1);

namespace App\Tasks;

/** Who has read the tasks of a user reads them again when this changes. */
final readonly class TasksTopic
{
    public static function of(string $owner): string
    {
        return "tasks of {$owner}";
    }
}

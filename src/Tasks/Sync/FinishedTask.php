<?php

declare(strict_types=1);

namespace App\Tasks\Sync;

use EugeneErg\Sync\Attributes\KeyOf;

final readonly class FinishedTask
{
    public function __construct(#[KeyOf(TaskView::class)] public int $id) {}
}

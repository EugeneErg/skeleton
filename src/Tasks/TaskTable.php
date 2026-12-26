<?php

declare(strict_types=1);

namespace App\Tasks;

use EugeneErg\Preparer\Schema\Column;
use EugeneErg\Preparer\Source\Table;

/** The table as it is now. The migrations have tables of their own: those stay as they were at their time. */
final readonly class TaskTable
{
    public Table $tasks;

    public function __construct()
    {
        $this->tasks = new Table('tasks', columns: [
            'id' => Column::bigInt()->identity()->primaryKey(),
            'owner' => Column::varchar(64),
            'revision' => Column::integer(),
            'title' => Column::varchar(200),
            'finished_at' => Column::dateTime(timeZone: true)->nullable(),
            'photo' => Column::varchar(32)->nullable(),
        ]);
    }
}

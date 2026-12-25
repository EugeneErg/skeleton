<?php

declare(strict_types=1);

namespace App\Tasks\Migrations;

use EugeneErg\Migrations\Migration;
use EugeneErg\Preparer\Ddl\CreateTable;
use EugeneErg\Preparer\Schema\Column;
use EugeneErg\Preparer\Schema\Index;
use EugeneErg\Preparer\Source\Table;
use Override;

final readonly class CreateTasks implements Migration
{
    #[Override]
    public function name(): string
    {
        return 'tasks:table'; // stays forever: the database knows the migration by it
    }

    #[Override]
    public function steps(): array
    {
        return [
            new CreateTable(new Table('tasks', columns: [
                'id' => Column::bigInt()->identity()->primaryKey(),
                'owner' => Column::varchar(64),
                'revision' => Column::integer(),
                'title' => Column::varchar(200),
                'finished_at' => Column::dateTime(timeZone: true)->nullable(),
            ], indexes: ['owner' => Index::on('owner', 'id')])),
        ];
    }
}

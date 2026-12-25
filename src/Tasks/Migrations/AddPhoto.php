<?php

declare(strict_types=1);

namespace App\Tasks\Migrations;

use EugeneErg\Migrations\Migration;
use EugeneErg\Preparer\Ddl\AlterTable;
use EugeneErg\Preparer\Schema\Column;
use EugeneErg\Preparer\Source\Table;
use Override;

/** A table that people have already is changed by one more migration, and the first one stays as it was. */
final readonly class AddPhoto implements Migration
{
    #[Override]
    public function name(): string
    {
        return 'tasks:photo';
    }

    #[Override]
    public function steps(): array
    {
        return [new AlterTable(new Table('tasks'), ['photo' => Column::varchar(32)->nullable()])];
    }
}

<?php

declare(strict_types=1);

namespace App\Tasks\Sync;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\Sync\Attributes\File;
use EugeneErg\Sync\Attributes\NewKey;

final readonly class NewTask
{
    /**
     * @param string      $title what is to be done
     * @param null|string $photo a picture of it
     */
    public function __construct(
        #[NewKey(TaskView::class)]
        public string $id,
        #[A\Length(min: 1, max: 200)]
        public string $title,
        #[File]
        public ?string $photo = null,
    ) {}
}

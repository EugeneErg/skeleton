<?php

declare(strict_types=1);

namespace App\Tasks\Http;

use EugeneErg\AssertHttp\Attributes\Path;

final readonly class PhotoOfTask
{
    public function __construct(#[Path] public string $photo) {}
}

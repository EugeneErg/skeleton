<?php

declare(strict_types=1);

namespace App\Tasks\Http;

use EugeneErg\AssertHttp\Attributes\Status;
use EugeneErg\AssertHttp\Problems\FailureException;

#[Status(404)]
final class NoSuchPhoto extends FailureException {}

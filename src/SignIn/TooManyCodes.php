<?php

declare(strict_types=1);

namespace App\SignIn;

use EugeneErg\AssertHttp\Attributes\Status;
use EugeneErg\AssertHttp\Problems\FailureException;

#[Status(429)]
final class TooManyCodes extends FailureException {}

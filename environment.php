<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use EugeneErg\AssertEnv\Environment;

// The variables of the server win over those written in .env.
Dotenv::createImmutable(__DIR__)->safeLoad();

return new Environment(array_filter([...$_ENV, ...getenv()], is_string(...)));

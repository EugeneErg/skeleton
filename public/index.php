<?php

declare(strict_types=1);

use EugeneErg\AssertEnv\Environment;
use EugeneErg\Framework\App;

require __DIR__ . '/../vendor/autoload.php';

/** @var App $app */
$app = require __DIR__ . '/../app.php';

/** @var Environment $environment */
$environment = require __DIR__ . '/../environment.php';

$app->serve($environment);

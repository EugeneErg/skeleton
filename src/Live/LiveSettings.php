<?php

declare(strict_types=1);

namespace App\Live;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertEnv\Secret;

final readonly class LiveSettings
{
    public function __construct(
        #[A\From('CENTRIFUGO_URL'), A\Url]
        public ?string $url = null,
        #[A\From('CENTRIFUGO_SECRET')]
        public ?Secret $secret = null,
    ) {}
}

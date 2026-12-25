<?php

declare(strict_types=1);

namespace App\SignIn;

use EugeneErg\Assert\Attributes as A;
use EugeneErg\AssertEnv\Secret;

final readonly class CodeSettings
{
    public function __construct(
        #[A\From('CODE_SECRET')]
        public Secret $secret,
        #[A\From('CODES_BY')]
        public CodesBy $by,
        #[A\From('MAIL_FROM'), A\Email]
        public ?string $from = null,
    ) {}
}

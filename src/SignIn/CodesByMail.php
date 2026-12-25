<?php

declare(strict_types=1);

namespace App\SignIn;

use DateTimeImmutable;
use EugeneErg\Auths\Otp\CodeSenderInterface;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use Override;
use RuntimeException;
use SensitiveParameter;

/** By mail() of PHP. Put a service of letters here, when you have one. */
final readonly class CodesByMail implements CodeSenderInterface
{
    public function __construct(private CodeSettings $settings) {}

    #[Override]
    public function send(ChannelAddress $to, #[SensitiveParameter] string $code, Action $action, DateTimeImmutable $expiresAt): void
    {
        $headers = $this->settings->from === null ? [] : ['From' => $this->settings->from];

        if (!mail($to->value, 'Your code', "{$code} signs you in. If it was not you, ignore this letter.", $headers)) {
            throw new RuntimeException('The letter with a code was not taken.');
        }
    }
}

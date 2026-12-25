<?php

declare(strict_types=1);

namespace App\SignIn;

use EugeneErg\Auths\Otp\ChallengeRepositoryInterface;
use EugeneErg\Auths\Otp\CodeSenderInterface;
use EugeneErg\Auths\Otp\Otp;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Framework\Definition;
use EugeneErg\Framework\Http\WebModule;
use EugeneErg\Framework\Module;
use EugeneErg\Framework\SignIn\SignedIn;
use EugeneErg\Framework\SignIn\SignInModule;
use EugeneErg\Router\ForEveryone;
use Override;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/** A code is sent to an address, and whoever enters it is let in. A new address is a new user. */
final class CodeModule implements Module
{
    #[Override]
    public function define(Definition $module): void
    {
        $module->uses(SignInModule::class, WebModule::class);
        $module->settings(CodeSettings::class);
        $module->bind(CodeSenderInterface::class, static fn(CodeSettings $settings, LoggerInterface $log): CodeSenderInterface => match ($settings->by) {
            CodesBy::Mail => new CodesByMail($settings),
            CodesBy::Log => new CodesToLog($log),
        });
        $module->bind(Otp::class, static fn(CodeSenderInterface $sender, ChallengeRepositoryInterface $challenges, ClockInterface $clock, CodeSettings $settings): Otp => new Otp(new ProviderType('email'), $sender, $challenges, $clock, $settings->secret->reveal()));
        $module->routes(new ForEveryone(), new SignInRoutes());
        $module->route('POST', '/sign-out', LetOut::class, SignedIn::class);
    }
}

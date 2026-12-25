<?php

declare(strict_types=1);

namespace App\SignIn;

use EugeneErg\AssertHttp\Output;
use EugeneErg\AssertHttp\Psr\ResponseWriter;
use EugeneErg\Auths\Exceptions\TooManyChallengesException;
use EugeneErg\Auths\Otp\Otp;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Framework\Http\Requests;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class SendCode implements RequestHandlerInterface
{
    public function __construct(private Requests $requests, private Otp $otp, private ResponseWriter $answers) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $asked = $this->requests->read($request, AskedCode::class);

        try {
            $sent = $this->otp->start(new ChannelAddress(strtolower($asked->email)), new Action('sign-in'));
        } catch (TooManyChallengesException) {
            throw new TooManyCodes('Too many codes were sent there. Try again in an hour.');
        }

        return $this->answers->write(Output::of(new SentCode($sent->id->value)));
    }
}

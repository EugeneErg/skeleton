<?php

declare(strict_types=1);

namespace App\SignIn;

use EugeneErg\AssertHttp\Output;
use EugeneErg\AssertHttp\Psr\ResponseWriter;
use EugeneErg\Auths\Exceptions\VerificationFailedException;
use EugeneErg\Auths\Identity\Identities;
use EugeneErg\Auths\Otp\ChallengeId;
use EugeneErg\Auths\Otp\Otp;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\UserId;
use EugeneErg\Framework\Http\Requests;
use EugeneErg\Sessions\Sessions;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class LetIn implements RequestHandlerInterface
{
    public function __construct(
        private Requests $requests,
        private Otp $otp,
        private Identities $identities,
        private Sessions $sessions,
        private ResponseWriter $answers,
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $entered = $this->requests->read($request, EnteredCode::class);

        try {
            $proof = $this->otp->verify(new ChallengeId($entered->id), $entered->code, new Action('sign-in'));
        } catch (VerificationFailedException) {
            throw new WrongCode('The code is wrong or out of date.');
        }

        $user = $this->identities->ownerOf($proof);

        if ($user === null) {                                    // a new one: here a row of your table of users is made
            $this->identities->attach(new UserId(bin2hex(random_bytes(16))), $proof);
            $user = $this->identities->ownerOf($proof) ?? throw new WrongCode();
        }

        return $this->answers->write(Output::of(new Entrance($user->value, $this->sessions->start($user->value)->token)));
    }
}

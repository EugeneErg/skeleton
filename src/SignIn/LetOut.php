<?php

declare(strict_types=1);

namespace App\SignIn;

use EugeneErg\Router\Caller;
use EugeneErg\Sessions\Session;
use EugeneErg\Sessions\Sessions;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class LetOut implements RequestHandlerInterface
{
    public function __construct(private Sessions $sessions, private ResponseFactoryInterface $responses) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $session = Caller::of($request, Session::class);
        $this->sessions->end($session->owner, $session->id);

        return $this->responses->createResponse(204);
    }
}

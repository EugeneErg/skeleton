<?php

declare(strict_types=1);

namespace App\Site;

use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** For who watches over the server. */
final readonly class Health implements RequestHandlerInterface
{
    public function __construct(private ResponseFactoryInterface $responses) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->responses->createResponse(204);
    }
}

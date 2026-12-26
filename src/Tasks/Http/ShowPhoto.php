<?php

declare(strict_types=1);

namespace App\Tasks\Http;

use App\Tasks\Tasks;
use EugeneErg\Framework\Http\Requests;
use EugeneErg\Router\Caller;
use EugeneErg\Sessions\Session;
use EugeneErg\Uploads\FileResponses;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** A photo is seen by whose task it is. */
final readonly class ShowPhoto implements RequestHandlerInterface
{
    public function __construct(private Tasks $tasks, private Requests $requests, private FileResponses $files) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $photo = $this->requests->read($request, PhotoOfTask::class)->photo;

        if (!$this->tasks->hasPhoto(Caller::of($request, Session::class)->owner, $photo)) {
            throw new NoSuchPhoto('There is no such photo.');
        }

        return $this->files->give($request, $photo);
    }
}

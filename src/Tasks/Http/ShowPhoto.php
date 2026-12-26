<?php

declare(strict_types=1);

namespace App\Tasks\Http;

use App\Tasks\Tasks;
use EugeneErg\Framework\Http\Requests;
use EugeneErg\Router\Caller;
use EugeneErg\Sessions\Session;
use EugeneErg\Uploads\FileResponses;
use EugeneErg\Uploads\SmallerCopies;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** A photo is seen by whose task it is. */
final readonly class ShowPhoto implements RequestHandlerInterface
{
    /** Of the square the photo fits into, pixels. */
    private const int SIDE = 400;

    public function __construct(private Tasks $tasks, private Requests $requests, private SmallerCopies $copies, private FileResponses $files) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $photo = $this->requests->read($request, PhotoOfTask::class)->photo;

        // a small one is enough for a list, and it does not tell where the photo was taken
        $copy = $this->tasks->hasPhoto(Caller::of($request, Session::class)->owner, $photo) ? $this->copies->of($photo, self::SIDE) : null;

        return $this->files->give($request, $copy ?? throw new NoSuchPhoto('There is no such photo.'));
    }
}

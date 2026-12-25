<?php

declare(strict_types=1);

namespace App\Live;

use EugeneErg\Sync\Contracts\SignalSender;
use EugeneErg\SyncCentrifugo\Centrifugo;
use EugeneErg\SyncCentrifugo\NotSent;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Override;
use Psr\Http\Client\ClientExceptionInterface;

/** The open pages, by Centrifugo. When there is no address of it, nobody is told, and the pages ask by themselves. */
final readonly class ToBrowsers implements SignalSender
{
    private const float SECONDS = 1.0; // whoever has changed the data waits for this

    private ?Centrifugo $centrifugo;

    public function __construct(LiveSettings $settings)
    {
        $factory = new HttpFactory();
        $this->centrifugo = $settings->url === null
            ? null
            : new Centrifugo(new Client(['timeout' => self::SECONDS]), $factory, $factory, $settings->url, $settings->secret?->reveal() ?? '');
    }

    /**
     * @throws ClientExceptionInterface
     * @throws NotSent
     */
    #[Override]
    public function send(array $topics): void
    {
        $this->centrifugo?->send($topics);
    }
}

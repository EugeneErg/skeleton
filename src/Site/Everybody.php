<?php

declare(strict_types=1);

namespace App\Site;

use EugeneErg\Sync\Account;
use EugeneErg\Sync\Contracts\Accounts;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Nobody signs in: whoever asks is the same user, sees everything and may do everything. NOT FOR A REAL SITE: put
 * SignInModule into app.php and remove this class.
 */
final readonly class Everybody implements Accounts
{
    #[Override]
    public function current(ServerRequestInterface $request): Account
    {
        return new Account('everybody');
    }
}

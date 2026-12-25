<?php

declare(strict_types=1);

namespace App\SignIn;

use EugeneErg\Router\Group;
use EugeneErg\Router\RouteGroup;
use Override;

final readonly class SignInRoutes implements RouteGroup
{
    #[Override]
    public function define(Group $routes): void
    {
        $routes->post('/sign-in/code', SendCode::class);
        $routes->post('/sign-in', LetIn::class);
    }
}

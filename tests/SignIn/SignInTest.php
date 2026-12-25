<?php

declare(strict_types=1);

namespace App\Tests\SignIn;

use App\Tests\ApplicationCase;

/**
 * @internal
 */
final class SignInTest extends ApplicationCase
{
    public function testACodeLetsInOnce(): void
    {
        $address = self::address();
        ['id' => $id, 'code' => $code] = $this->sentTo($address);

        self::assertSame(403, $this->post('/sign-in', ['id' => $id, 'code' => $code === '000000' ? '000001' : '000000'])[0]);

        [$status, $entrance] = $this->post('/sign-in', ['id' => $id, 'code' => $code]);
        self::assertSame(200, $status);
        self::assertSame(403, $this->post('/sign-in', ['id' => $id, 'code' => $code])[0]);

        [, $again] = $this->post('/sign-in', $this->sentTo(strtoupper($address)));
        self::assertSame($entrance['user'] ?? null, $again['user'] ?? null, 'one address is one user');
    }

    public function testWhoIsOutHasToSignInAgain(): void
    {
        [, $entrance] = $this->post('/sign-in', $this->sentTo(self::address()));
        $token = $entrance['token'] ?? null;
        self::assertIsString($token);

        self::assertSame(204, $this->post('/sign-out', token: $token)[0]);
        self::assertSame(401, $this->post('/sign-out', token: $token)[0]);
    }

    public function testTheAddressIsChecked(): void
    {
        self::assertSame(422, $this->post('/sign-in/code', ['email' => 'nobody'])[0]);
    }

    public function testCodesAreNotSentWithoutEnd(): void
    {
        $address = self::address();

        for ($sent = 0; $sent < 5; ++$sent) {
            $this->sentTo($address);
        }

        self::assertSame(429, $this->post('/sign-in/code', ['email' => $address])[0]);
    }

    /** A new one every time: the codes sent to an address are counted. */
    private static function address(): string
    {
        return bin2hex(random_bytes(8)) . '@shop.example';
    }

    /** @return array{id: string, code: string} */
    private function sentTo(string $address): array
    {
        $id = null;
        $log = $this->logOf(function () use ($address, &$id): void {
            [$status, $sent] = $this->post('/sign-in/code', ['email' => $address]);
            self::assertSame(200, $status);
            $id = $sent['id'] ?? null;
        });

        self::assertIsString($id);
        self::assertSame(1, preg_match('/The code for \S+ is (\d{6})\./', $log, $found));

        return ['id' => $id, 'code' => $found[1] ?? ''];
    }
}

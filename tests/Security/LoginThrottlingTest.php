<?php

namespace App\Tests\Security;

use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class LoginThrottlingTest extends WebTestCase
{
    public function testRepeatedInvalidPasswordsAreThrottled(): void
    {
        $client = self::createClient();
        $email = sprintf('throttle-%s@example.test', bin2hex(random_bytes(8)));
        UserFactory::createOne(['email' => $email]);
        $ip = sprintf('198.18.%d.%d', random_int(0, 255), random_int(1, 254));
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_ACCEPT_LANGUAGE' => 'en',
            'REMOTE_ADDR' => $ip,
        ];
        $body = json_encode(['username' => $email, 'password' => 'Definitely-Wrong-Password-123'], JSON_THROW_ON_ERROR);

        for ($i = 0; $i < 5; ++$i) {
            $client->request('POST', '/api/login_check', server: $server, content: $body);
            self::assertResponseStatusCodeSame(401);
            self::assertStringNotContainsString('Too many failed login attempts', $client->getResponse()->getContent());
        }

        $client->request('POST', '/api/login_check', server: $server, content: $body);
        self::assertContains($client->getResponse()->getStatusCode(), [401, 429]);
        self::assertStringContainsString('Too many failed login attempts', $client->getResponse()->getContent());

        $server['REMOTE_ADDR'] = str_replace('198.18.', '198.19.', $ip);
        $client->request('POST', '/api/login_check', server: $server, content: $body);
        self::assertResponseStatusCodeSame(401);
        self::assertStringNotContainsString('Too many failed login attempts', $client->getResponse()->getContent());
    }
}

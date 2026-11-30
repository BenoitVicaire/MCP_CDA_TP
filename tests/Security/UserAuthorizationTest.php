<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class UserAuthorizationTest extends WebTestCase
{
    private KernelBrowser $client;
    private User $owner;
    private User $other;
    private User $admin;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->owner = UserFactory::createOne(['email' => 'owner@example.test']);
        $this->other = UserFactory::createOne(['email' => 'other@example.test']);
        $this->admin = UserFactory::createOne([
            'email' => 'admin@example.test',
            'roles' => ['ROLE_ADMIN'],
        ]);
    }

    private function authenticate(User $actor): void
    {
        // Only token decoding is mocked; the real Doctrine user provider and
        // Symfony/API Platform authorization are exercised.
        $manager = $this->createMock(JWTTokenManagerInterface::class);
        $manager->method('getUserIdClaim')->willReturn('username');
        $manager->expects(self::once())->method('parse')
            ->with('authorization-test-token')
            ->willReturn(['username' => $actor->getUserIdentifier()]);
        self::getContainer()->set('lexik_jwt_authentication.jwt_manager', $manager);
    }

    private function requestAs(User $actor, string $method, string $path, ?array $payload = null): void
    {
        $this->authenticate($actor);
        $this->client->request($method, $path, server: [
            'HTTP_AUTHORIZATION' => 'Bearer authorization-test-token',
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'PATCH' === $method ? 'application/merge-patch+json' : 'application/json',
        ], content: null === $payload ? null : json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function reload(int $id): ?User
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->clear();

        return $em->find(User::class, $id);
    }

    public function testOwnerCanReadOwnAccountWithoutPassword(): void
    {
        $this->requestAs($this->owner, 'GET', '/api/users/'.$this->owner->getId());
        self::assertResponseStatusCodeSame(200);
        $data = json_decode($this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame($this->owner->getEmail(), $data['email']);
        self::assertArrayNotHasKey('password', $data);
        self::assertArrayNotHasKey('plainPassword', $data);
    }

    #[DataProvider('itemMethods')]
    public function testOtherUserCannotAccessOrModifyAccount(string $method): void
    {
        $id = $this->owner->getId();
        $hash = $this->owner->getPassword();
        $payload = in_array($method, ['PUT', 'PATCH'], true) ? [
            'email' => 'changed@example.test',
            'firstname' => 'Changed',
            'lastname' => 'Changed',
            'plainPassword' => 'NewPassword-12345',
        ] : null;

        $this->requestAs($this->other, $method, '/api/users/'.$id, $payload);
        self::assertResponseStatusCodeSame(403);
        $saved = $this->reload($id);
        self::assertNotNull($saved);
        self::assertSame('owner@example.test', $saved->getEmail());
        self::assertSame('Test', $saved->getFirstname());
        self::assertSame($hash, $saved->getPassword());
    }

    public static function itemMethods(): iterable
    {
        foreach (['GET', 'PUT', 'PATCH', 'DELETE'] as $method) {
            yield $method => [$method];
        }
    }

    #[DataProvider('updateMethods')]
    public function testOwnerCanUpdateOwnAccountWithoutChangingPassword(string $method): void
    {
        $id = $this->owner->getId();
        $hash = $this->owner->getPassword();
        $this->requestAs($this->owner, $method, '/api/users/'.$id, [
            'email' => 'owner@example.test',
            'firstname' => 'Updated',
            'lastname' => 'Account',
        ]);
        self::assertResponseStatusCodeSame(200);
        $saved = $this->reload($id);
        self::assertNotNull($saved);
        self::assertSame('Updated', $saved->getFirstname());
        self::assertSame($hash, $saved->getPassword());
    }

    #[DataProvider('updateMethods')]
    public function testOwnerCannotUseAnotherAccountsEmail(string $method): void
    {
        $id = $this->owner->getId();
        $this->requestAs($this->owner, $method, '/api/users/'.$id, [
            'email' => 'other@example.test',
            'firstname' => 'Updated',
            'lastname' => 'Account',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('owner@example.test', $this->reload($id)?->getEmail());
    }

    public function testPutPreservesAdministratorRole(): void
    {
        $id = $this->admin->getId();
        $hash = $this->admin->getPassword();
        $this->requestAs($this->admin, 'PUT', '/api/users/'.$id, [
            'email' => 'admin@example.test',
            'firstname' => 'Updated',
            'lastname' => 'Account',
        ]);
        self::assertResponseStatusCodeSame(200);
        $saved = $this->reload($id);
        self::assertNotNull($saved);
        self::assertContains('ROLE_ADMIN', $saved->getRoles());
        self::assertSame($hash, $saved->getPassword());
    }

    public static function updateMethods(): iterable
    {
        yield 'PUT' => ['PUT'];
        yield 'PATCH' => ['PATCH'];
    }

    #[DataProvider('forbiddenFields')]
    public function testOwnerCannotMassAssignProtectedFields(string $field, mixed $value): void
    {
        $id = $this->owner->getId();
        $hash = $this->owner->getPassword();
        $this->requestAs($this->owner, 'PATCH', '/api/users/'.$id, [
            'firstname' => 'Changed',
            $field => $value,
        ]);
        self::assertContains($this->client->getResponse()->getStatusCode(), [400, 422]);
        $saved = $this->reload($id);
        self::assertNotNull($saved);
        self::assertSame(['ROLE_USER'], $saved->getRoles());
        self::assertSame($hash, $saved->getPassword());
        self::assertSame('Test', $saved->getFirstname());
    }

    public static function forbiddenFields(): iterable
    {
        yield 'roles' => ['roles', ['ROLE_ADMIN']];
        yield 'password hash' => ['password', 'not-a-real-hash'];
    }

    public function testOwnerCannotDeleteOwnAccount(): void
    {
        $id = $this->owner->getId();
        $this->requestAs($this->owner, 'DELETE', '/api/users/'.$id);
        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->reload($id));
    }

    public function testUserCannotListAccounts(): void
    {
        $this->requestAs($this->owner, 'GET', '/api/users');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanListAccounts(): void
    {
        $this->requestAs($this->admin, 'GET', '/api/users');
        self::assertResponseStatusCodeSame(200);
    }

    public function testAdminCanReadOtherAccount(): void
    {
        $this->requestAs($this->admin, 'GET', '/api/users/'.$this->owner->getId());
        self::assertResponseStatusCodeSame(200);
        $data = json_decode($this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('owner@example.test', $data['email']);
    }

    public function testAdminCanModifyOtherAccount(): void
    {
        $id = $this->owner->getId();
        $this->requestAs($this->admin, 'PATCH', '/api/users/'.$id, ['firstname' => 'AdminUpdated']);
        self::assertResponseStatusCodeSame(200);
        self::assertSame('AdminUpdated', $this->reload($id)?->getFirstname());
    }

    public function testAdminCanDeleteOtherAccount(): void
    {
        $id = $this->owner->getId();
        $this->requestAs($this->admin, 'DELETE', '/api/users/'.$id);
        self::assertResponseStatusCodeSame(204);
        self::assertNull($this->reload($id));
    }

    public function testOwnerCanChangePasswordAndItIsHashed(): void
    {
        $id = $this->owner->getId();
        $oldHash = $this->owner->getPassword();
        $password = 'NewPassword-12345';
        $this->requestAs($this->owner, 'PATCH', '/api/users/'.$id, ['plainPassword' => $password]);
        self::assertResponseStatusCodeSame(200);
        $saved = $this->reload($id);
        self::assertNotNull($saved);
        self::assertNotSame($oldHash, $saved->getPassword());
        self::assertNotSame($password, $saved->getPassword());
        self::assertTrue(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($saved, $password));
    }

    public function testShortPasswordIsRejected(): void
    {
        $id = $this->owner->getId();
        $hash = $this->owner->getPassword();
        $this->requestAs($this->owner, 'PATCH', '/api/users/'.$id, ['plainPassword' => 'short']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame($hash, $this->reload($id)?->getPassword());
    }
}

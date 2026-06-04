<?php

namespace App\Tests\Controller;

use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private DocumentManager $dm;
    private string $token = '';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->dm     = static::getContainer()->get(DocumentManager::class);
        $hasher       = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setName('Profile Tester');
        $user->setEmail('profile.test@example.com');
        $user->setPassword($hasher->hashPassword($user, 'password123'));
        $this->dm->persist($user);
        $this->dm->flush();

        $this->client->request('POST', '/api/auth/login', [], [], ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'profile.test@example.com', 'password' => 'password123']));
        $this->token = json_decode($this->client->getResponse()->getContent(), true)['token'] ?? '';
    }

    public function testGetMe(): void
    {
        $this->client->request('GET', '/api/users/me', [], [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->token]);

        $this->assertResponseIsSuccessful();
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame('profile.test@example.com', $data['email']);
        $this->assertSame('Profile Tester', $data['name']);
        $this->assertArrayHasKey('createdAt', $data);
    }

    public function testUpdateMeName(): void
    {
        $this->client->request('PUT', '/api/users/me', [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token],
            json_encode(['name' => 'Updated Name', 'email' => 'profile.test@example.com']));

        $this->assertResponseIsSuccessful();
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame('Updated Name', $data['name']);
    }

    public function testUpdateMeInvalidEmail(): void
    {
        $this->client->request('PUT', '/api/users/me', [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token],
            json_encode(['name' => 'Test', 'email' => 'not-an-email']));

        $this->assertResponseStatusCodeSame(422);
    }

    public function testGetMeUnauthenticated(): void
    {
        $this->client->request('GET', '/api/users/me');
        $this->assertResponseStatusCodeSame(401);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->dm->getRepository(User::class)
            ->createQueryBuilder()->remove()
            ->field('email')->in(['profile.test@example.com'])
            ->getQuery()->execute();
    }
}

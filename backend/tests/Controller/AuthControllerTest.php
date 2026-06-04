<?php

namespace App\Tests\Controller;

use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AuthControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private DocumentManager $dm;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->dm = static::getContainer()->get(DocumentManager::class);

        // Clean up test users
        $this->dm->getRepository(User::class)
            ->createQueryBuilder()
            ->remove()
            ->field('email')->in(['test@example.com', 'dup@example.com'])
            ->getQuery()
            ->execute();
    }

    public function testRegisterSuccess(): void
    {
        $this->client->request(
            'POST',
            '/api/auth/register',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password123',
            ])
        );

        $this->assertResponseStatusCodeSame(201);
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('user', $data);
        $this->assertSame('test@example.com', $data['user']['email']);
    }

    public function testRegisterDuplicateEmail(): void
    {
        // First registration
        $this->client->request(
            'POST',
            '/api/auth/register',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name' => 'Dup User',
                'email' => 'dup@example.com',
                'password' => 'password123',
            ])
        );
        $this->assertResponseStatusCodeSame(201);

        // Duplicate
        $this->client->request(
            'POST',
            '/api/auth/register',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name' => 'Dup User 2',
                'email' => 'dup@example.com',
                'password' => 'password123',
            ])
        );
        $this->assertResponseStatusCodeSame(409);
    }

    public function testRegisterInvalidData(): void
    {
        $this->client->request(
            'POST',
            '/api/auth/register',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name' => '',
                'email' => 'not-an-email',
                'password' => '123',
            ])
        );

        $this->assertResponseStatusCodeSame(422);
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('errors', $data);
    }

    public function testLoginSuccess(): void
    {
        // Register first
        $this->client->request(
            'POST',
            '/api/auth/register',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name' => 'Login Test',
                'email' => 'test@example.com',
                'password' => 'password123',
            ])
        );

        // Login
        $this->client->request(
            'POST',
            '/api/auth/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'email' => 'test@example.com',
                'password' => 'password123',
            ])
        );

        $this->assertResponseIsSuccessful();
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('token', $data);
    }

    public function testLoginWrongPassword(): void
    {
        // Register first
        $this->client->request(
            'POST',
            '/api/auth/register',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'name' => 'Login Test',
                'email' => 'test@example.com',
                'password' => 'password123',
            ])
        );

        $this->client->request(
            'POST',
            '/api/auth/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'email' => 'test@example.com',
                'password' => 'wrong',
            ])
        );

        $this->assertResponseStatusCodeSame(401);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->dm->getRepository(User::class)
            ->createQueryBuilder()
            ->remove()
            ->field('email')->in(['test@example.com', 'dup@example.com'])
            ->getQuery()
            ->execute();
    }
}

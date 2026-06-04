<?php

namespace App\Tests\Controller;

use App\Document\Reservation;
use App\Document\Session;
use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SessionControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private DocumentManager $dm;
    private string $userToken  = '';
    private string $adminToken = '';
    private string $sessionId  = '';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->dm     = static::getContainer()->get(DocumentManager::class);
        $hasher       = static::getContainer()->get(UserPasswordHasherInterface::class);

        // Regular user
        $user = new User();
        $user->setName('Regular User');
        $user->setEmail('session.user@test.com');
        $user->setPassword($hasher->hashPassword($user, 'password123'));
        $this->dm->persist($user);

        // Admin user
        $admin = new User();
        $admin->setName('Admin');
        $admin->setEmail('session.admin@test.com');
        $admin->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $admin->setPassword($hasher->hashPassword($admin, 'password123'));
        $this->dm->persist($admin);

        $this->dm->flush();

        $this->userToken  = $this->fetchToken('session.user@test.com');
        $this->adminToken = $this->fetchToken('session.admin@test.com');
    }

    private function fetchToken(string $email): string
    {
        $this->client->request('POST', '/api/auth/login', [], [], ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => $email, 'password' => 'password123']));
        return json_decode($this->client->getResponse()->getContent(), true)['token'] ?? '';
    }

    public function testListSessionsPaginated(): void
    {
        $this->client->request('GET', '/api/sessions?page=1&limit=5', [], [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->userToken]);

        $this->assertResponseIsSuccessful();
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('pagination', $data);
        $this->assertSame(1, $data['pagination']['page']);
        $this->assertSame(5, $data['pagination']['limit']);
    }

    public function testCreateSessionForbiddenForRegularUser(): void
    {
        $this->client->request('POST', '/api/sessions', [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . $this->userToken],
            json_encode(['language' => 'English', 'date' => '2025-12-01', 'time' => '10:00', 'location' => 'Paris', 'totalSeats' => 20]));

        $this->assertResponseStatusCodeSame(403);
    }

    public function testCreateSessionSuccessForAdmin(): void
    {
        $this->client->request('POST', '/api/sessions', [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken],
            json_encode(['language' => 'English', 'date' => '2025-12-01', 'time' => '10:00', 'location' => 'Paris', 'totalSeats' => 20]));

        $this->assertResponseStatusCodeSame(201);
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->sessionId = $data['id'];
        $this->assertSame('English', $data['language']);
        $this->assertSame(20, $data['totalSeats']);
        $this->assertSame(20, $data['availableSeats']);
    }

    public function testDeleteSessionCascadesReservations(): void
    {
        // Create session
        $session = new Session();
        $session->setLanguage('TestLang');
        $session->setDate(new \DateTime('+30 days'));
        $session->setTime('10:00');
        $session->setLocation('Test City');
        $session->setTotalSeats(5);
        $this->dm->persist($session);

        // Create a reservation
        $user = $this->dm->getRepository(User::class)->findOneBy(['email' => 'session.user@test.com']);
        $res  = new Reservation();
        $res->setSessionId($session->getId() ?? 'tmp');
        $res->setUserId($user->getId());
        $this->dm->persist($res);
        $this->dm->flush();

        $sessionId     = $session->getId();
        $reservationId = $res->getId();

        // Admin deletes session
        $this->client->request('DELETE', "/api/sessions/{$sessionId}", [], [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken]);

        $this->assertResponseStatusCodeSame(204);

        // Reservation must be gone
        $this->dm->clear();
        $this->assertNull($this->dm->getRepository(Reservation::class)->find($reservationId));
    }

    public function testCreateSessionValidationFails(): void
    {
        $this->client->request('POST', '/api/sessions', [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . $this->adminToken],
            json_encode(['language' => '', 'date' => '2025-12-01', 'time' => 'bad', 'location' => '', 'totalSeats' => -1]));

        $this->assertResponseStatusCodeSame(422);
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('errors', $data);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        foreach (['session.user@test.com', 'session.admin@test.com'] as $email) {
            $this->dm->getRepository(User::class)
                ->createQueryBuilder()->remove()->field('email')->equals($email)->getQuery()->execute();
        }
        if ($this->sessionId) {
            $this->dm->getRepository(Session::class)
                ->createQueryBuilder()->remove()->field('id')->equals($this->sessionId)->getQuery()->execute();
        }
    }
}

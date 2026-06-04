<?php

namespace App\Tests\Controller;

use App\Document\Reservation;
use App\Document\Session;
use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ReservationControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private DocumentManager $dm;
    private string $token = '';
    private string $userId = '';
    private string $sessionId = '';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->dm = static::getContainer()->get(DocumentManager::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        // Create test user
        $user = new User();
        $user->setName('Res Tester');
        $user->setEmail('reservation.test@example.com');
        $user->setPassword($hasher->hashPassword($user, 'password123'));
        $this->dm->persist($user);

        // Create test session
        $session = new Session();
        $session->setLanguage('French');
        $session->setDate(new \DateTime('2025-12-01'));
        $session->setTime('14:00');
        $session->setLocation('Lyon');
        $session->setTotalSeats(10);
        $this->dm->persist($session);

        $this->dm->flush();

        $this->userId = $user->getId();
        $this->sessionId = $session->getId();

        // Get JWT token
        $this->client->request(
            'POST',
            '/api/auth/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'reservation.test@example.com', 'password' => 'password123'])
        );
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->token = $data['token'] ?? '';
    }

    public function testListReservationsEmpty(): void
    {
        $this->client->request('GET', '/api/reservations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
        ]);

        $this->assertResponseIsSuccessful();
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertIsArray($data);
    }

    public function testCreateReservation(): void
    {
        $this->client->request(
            'POST',
            '/api/reservations',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
            ],
            json_encode(['sessionId' => $this->sessionId])
        );

        $this->assertResponseStatusCodeSame(201);
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame($this->sessionId, $data['sessionId']);
    }

    public function testDuplicateReservationFails(): void
    {
        // First booking
        $this->client->request(
            'POST',
            '/api/reservations',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
            ],
            json_encode(['sessionId' => $this->sessionId])
        );

        // Duplicate
        $this->client->request(
            'POST',
            '/api/reservations',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
            ],
            json_encode(['sessionId' => $this->sessionId])
        );

        $this->assertResponseStatusCodeSame(409);
    }

    public function testCancelReservation(): void
    {
        // Create reservation
        $this->client->request(
            'POST',
            '/api/reservations',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
            ],
            json_encode(['sessionId' => $this->sessionId])
        );
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $reservationId = $data['id'];

        // Cancel
        $this->client->request(
            'DELETE',
            "/api/reservations/{$reservationId}",
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->token]
        );

        $this->assertResponseStatusCodeSame(204);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->dm->getRepository(Reservation::class)
            ->createQueryBuilder()->remove()
            ->field('userId')->equals($this->userId)
            ->getQuery()->execute();

        $this->dm->getRepository(Session::class)
            ->createQueryBuilder()->remove()
            ->field('id')->equals($this->sessionId)
            ->getQuery()->execute();

        $this->dm->getRepository(User::class)
            ->createQueryBuilder()->remove()
            ->field('email')->equals('reservation.test@example.com')
            ->getQuery()->execute();
    }
}

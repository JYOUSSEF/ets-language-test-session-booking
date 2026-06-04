<?php

namespace App\Tests\Unit;

use App\Document\Reservation;
use App\Document\Session;
use App\Document\User;
use PHPUnit\Framework\TestCase;

class DocumentTest extends TestCase
{
    // ─── User Tests ───

    public function testUserDefaultRoles(): void
    {
        $user = new User();
        $this->assertContains('ROLE_USER', $user->getRoles());
    }

    public function testUserSettersGetters(): void
    {
        $user = new User();
        $user->setName('Alice Dupont');
        $user->setEmail('alice@example.com');
        $user->setPassword('hashed_pw');

        $this->assertSame('Alice Dupont', $user->getName());
        $this->assertSame('alice@example.com', $user->getEmail());
        $this->assertSame('alice@example.com', $user->getUserIdentifier());
    }

    public function testUserEraseCredentials(): void
    {
        $user = new User();
        $user->setPassword('secret');
        $user->eraseCredentials();
        $this->assertSame('secret', $user->getPassword());
    }

    // ─── Session Tests ───

    public function testSessionTotalSeatsSetsAvailableSeats(): void
    {
        $session = new Session();
        $session->setTotalSeats(20);

        $this->assertSame(20, $session->getTotalSeats());
        $this->assertSame(20, $session->getAvailableSeats());
    }

    public function testSessionDecrementAvailableSeats(): void
    {
        $session = new Session();
        $session->setTotalSeats(5);
        $session->decrementAvailableSeats();

        $this->assertSame(4, $session->getAvailableSeats());
        $this->assertTrue($session->hasAvailableSeats());
    }

    public function testSessionDecrementDoesNotGoBelowZero(): void
    {
        $session = new Session();
        $session->setTotalSeats(1);
        $session->decrementAvailableSeats();
        $session->decrementAvailableSeats();

        $this->assertSame(0, $session->getAvailableSeats());
        $this->assertFalse($session->hasAvailableSeats());
    }

    public function testSessionIncrementAvailableSeats(): void
    {
        $session = new Session();
        $session->setTotalSeats(5);
        $session->decrementAvailableSeats();
        $session->incrementAvailableSeats();

        $this->assertSame(5, $session->getAvailableSeats());
    }

    public function testSessionIncrementDoesNotExceedTotal(): void
    {
        $session = new Session();
        $session->setTotalSeats(5);
        $session->incrementAvailableSeats();

        $this->assertSame(5, $session->getAvailableSeats());
    }

    public function testSessionFieldSetters(): void
    {
        $session = new Session();
        $date = new \DateTime('2025-06-15');
        $session->setLanguage('English');
        $session->setDate($date);
        $session->setTime('10:00');
        $session->setLocation('Paris Centre');

        $this->assertSame('English', $session->getLanguage());
        $this->assertSame($date, $session->getDate());
        $this->assertSame('10:00', $session->getTime());
        $this->assertSame('Paris Centre', $session->getLocation());
    }

    // ─── Reservation Tests ───

    public function testReservationDefaults(): void
    {
        $reservation = new Reservation();
        $this->assertInstanceOf(
            \DateTimeInterface::class,
            $reservation->getReservedAt()
        );
    }

    public function testReservationSettersGetters(): void
    {
        $reservation = new Reservation();
        $reservation->setSessionId('session-abc');
        $reservation->setUserId('user-xyz');

        $this->assertSame('session-abc', $reservation->getSessionId());
        $this->assertSame('user-xyz', $reservation->getUserId());
    }
}

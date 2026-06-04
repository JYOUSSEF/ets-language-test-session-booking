<?php

namespace App\Document;

use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;

#[ODM\Document(collection: 'reservations')]
#[ODM\Index(keys: ['sessionId' => 1, 'userId' => 1], options: ['unique' => true])]
class Reservation
{
    #[ODM\Id]
    private ?string $id = null;

    #[ODM\Field(type: 'string')]
    private string $sessionId = '';

    #[ODM\Field(type: 'string')]
    private string $userId = '';

    #[ODM\Field(type: 'date')]
    private \DateTimeInterface $reservedAt;

    public function __construct()
    {
        $this->reservedAt = new \DateTime();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getSessionId(): string
    {
        return $this->sessionId;
    }

    public function setSessionId(string $sessionId): static
    {
        $this->sessionId = $sessionId;
        return $this;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function setUserId(string $userId): static
    {
        $this->userId = $userId;
        return $this;
    }

    public function getReservedAt(): \DateTimeInterface
    {
        return $this->reservedAt;
    }

    public function setReservedAt(\DateTimeInterface $reservedAt): static
    {
        $this->reservedAt = $reservedAt;
        return $this;
    }
}
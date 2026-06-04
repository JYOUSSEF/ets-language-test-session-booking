<?php

namespace App\Document;

use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use Symfony\Component\Validator\Constraints as Assert;

#[ODM\Document(collection: 'sessions')]
class Session
{
    #[ODM\Id]
    private ?string $id = null;

    #[ODM\Field(type: 'string')]
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 100)]
    private string $language = '';

    #[ODM\Field(type: 'date')]
    #[Assert\NotNull]
    private \DateTimeInterface $date;

    #[ODM\Field(type: 'string')]
    #[Assert\NotBlank]
    #[Assert\Regex(
        pattern: '/^\d{2}:\d{2}$/',
        message: 'Time must be in HH:MM format'
    )]
    private string $time = '';

    #[ODM\Field(type: 'string')]
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 200)]
    private string $location = '';

    #[ODM\Field(type: 'int')]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    private int $totalSeats = 0;

    #[ODM\Field(type: 'int')]
    private int $availableSeats = 0;

    #[ODM\Field(type: 'date')]
    private \DateTimeInterface $createdAt;

    public function __construct()
    {
        $this->date = new \DateTime();
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function setLanguage(string $language): static
    {
        $this->language = $language;
        return $this;
    }

    public function getDate(): \DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): static
    {
        $this->date = $date;
        return $this;
    }

    public function getTime(): string
    {
        return $this->time;
    }

    public function setTime(string $time): static
    {
        $this->time = $time;
        return $this;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function setLocation(string $location): static
    {
        $this->location = $location;
        return $this;
    }

    public function getTotalSeats(): int
    {
        return $this->totalSeats;
    }

    public function setTotalSeats(int $totalSeats): static
    {
        $this->totalSeats = $totalSeats;
        $this->availableSeats = $totalSeats;
        return $this;
    }

    public function getAvailableSeats(): int
    {
        return $this->availableSeats;
    }

    public function setAvailableSeats(int $availableSeats): static
    {
        $this->availableSeats = $availableSeats;
        return $this;
    }

    public function decrementAvailableSeats(): static
    {
        if ($this->availableSeats > 0) {
            $this->availableSeats--;
        }
        return $this;
    }

    public function incrementAvailableSeats(): static
    {
        if ($this->availableSeats < $this->totalSeats) {
            $this->availableSeats++;
        }
        return $this;
    }

    public function hasAvailableSeats(): bool
    {
        return $this->availableSeats > 0;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }
}
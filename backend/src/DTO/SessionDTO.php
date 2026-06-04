<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class SessionDTO
{
    #[Assert\NotBlank(message: 'La langue est obligatoire')]
    #[Assert\Length(min: 2, max: 100)]
    public string $language = '';

    #[Assert\NotBlank(message: 'La date est obligatoire')]
    public string $date = '';

    #[Assert\NotBlank(message: "L'heure est obligatoire")]
    #[Assert\Regex(
        pattern: '/^\d{2}:\d{2}$/',
        message: "L'heure doit être au format HH:MM"
    )]
    public string $time = '';

    #[Assert\NotBlank(message: 'Le lieu est obligatoire')]
    #[Assert\Length(min: 2, max: 200)]
    public string $location = '';

    #[Assert\NotNull(message: 'Le nombre de places est obligatoire')]
    #[Assert\Positive(message: 'Le nombre de places doit être positif')]
    public int $totalSeats = 0;
}

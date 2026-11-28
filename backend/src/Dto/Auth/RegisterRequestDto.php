<?php

declare(strict_types=1);

namespace App\Dto\Auth;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RegisterRequestDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Requis')]
        public string $email = '',
        #[Assert\NotBlank(message: 'Requis')]
        public string $password = '',
        /** Obligatoire pour une inscription libre (email de vérification), inutile si on revendique une personne. */
        #[Assert\When(
            expression: 'this.personId === null',
            constraints: [new Assert\NotBlank(message: 'Requis')],
        )]
        public string $callbackUrl = '',
        #[Assert\Positive]
        public ?int $personId = null,
    ) {
    }
}

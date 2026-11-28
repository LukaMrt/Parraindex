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
        #[Assert\Positive]
        public ?int $personId = null,
    ) {
    }
}

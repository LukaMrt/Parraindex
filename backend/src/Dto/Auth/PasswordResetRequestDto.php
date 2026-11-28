<?php

declare(strict_types=1);

namespace App\Dto\Auth;

final readonly class PasswordResetRequestDto
{
    public function __construct(
        /** Non validé : une adresse inconnue doit répondre comme une connue (pas d'énumération). */
        public string $email = '',
    ) {
    }
}

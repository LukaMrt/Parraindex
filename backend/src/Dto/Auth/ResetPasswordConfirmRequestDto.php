<?php

declare(strict_types=1);

namespace App\Dto\Auth;

final readonly class ResetPasswordConfirmRequestDto
{
    public function __construct(
        /** Non validé ici : AuthService rejette un jeton vide ou invalide avec son propre message. */
        public string $token = '',
    ) {
    }
}

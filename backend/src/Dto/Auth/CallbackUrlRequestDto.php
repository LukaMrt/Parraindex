<?php

declare(strict_types=1);

namespace App\Dto\Auth;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Corps des endpoints qui envoient un lien par email (vérification, réinitialisation).
 */
final readonly class CallbackUrlRequestDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Requis')]
        public string $callbackUrl = '',
        /** Non validé : une adresse inconnue doit répondre comme une connue (pas d'énumération). */
        public string $email = '',
    ) {
    }
}

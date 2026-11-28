<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Person\User;
use App\Service\AuthService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:reset-password',
    description: 'Réinitialise le mot de passe d\'un utilisateur à "password"',
)]
final readonly class ResetPasswordCommand
{
    public function __construct(
        private AuthService $authService,
    ) {
    }

    /**
     * #[MapEntity] (Symfony 8.1) charge l'utilisateur depuis l'argument et
     * échoue avec un message clair si l'identifiant est inconnu.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: "ID de l'utilisateur", name: 'id')]
        #[MapEntity(message: 'Utilisateur introuvable.')]
        User $user,
    ): int {
        $this->authService->resetPassword($user, 'password');

        $io->success(sprintf('Mot de passe de %s réinitialisé à "password".', $user->getEmail()));

        return Command::SUCCESS;
    }
}

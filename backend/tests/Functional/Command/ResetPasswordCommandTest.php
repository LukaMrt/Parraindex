<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use App\Entity\Person\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ResetPasswordCommandTest extends KernelTestCase
{
    public function testResetsPasswordOfExistingUser(): void
    {
        $user = $this->findUser('luka.maret@etu.univ-lyon1.fr');

        $result = self::runCommand('app:reset-password', ['id' => (string) $user->getId()]);

        $this->assertCommandIsSuccessful($result);
        self::assertStringContainsString('luka.maret@etu.univ-lyon1.fr', $result->getDisplay());

        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertInstanceOf(UserPasswordHasherInterface::class, $hasher);
        self::assertTrue($hasher->isPasswordValid($this->findUser('luka.maret@etu.univ-lyon1.fr'), 'password'));
    }

    public function testFailsForUnknownUser(): void
    {
        // runCommand() relance l'exception : en CLI, Application l'affiche et sort en 1.
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Utilisateur introuvable.');

        self::runCommand('app:reset-password', ['id' => '999999']);
    }

    private function findUser(string $email): User
    {
        /** @var UserRepository $repository */
        $repository = self::getContainer()->get(UserRepository::class);
        $user       = $repository->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);

        return $user;
    }
}

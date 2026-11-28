<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Person\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Exception\ExpiredSignedUriException;
use Symfony\Component\HttpFoundation\Exception\SignedUriException;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class AuthService
{
    private const string RESET_URI = '/reset-password';

    /** Durée ISO 8601 : un int passé à UriSigner::sign() serait un timestamp absolu, pas une durée. */
    private const string RESET_TOKEN_TTL = 'PT1H';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private MailerInterface $mailer,
        private string $mailUser,
        private string $mailName,
        private UriSigner $uriSigner,
        private string $appUrl,
    ) {
    }

    public function findUserByEmail(string $email): ?User
    {
        return $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    public function sendResetLink(User $user): void
    {
        $resetUrl = htmlspecialchars(
            rtrim($this->appUrl, '/') . '/reset-password?token=' . $this->generateResetToken($user),
            ENT_QUOTES,
        );

        $email = new Email()
            ->from(new Address($this->mailUser, $this->mailName))
            ->to((string) $user->getEmail())
            ->subject('Réinitialisation de votre mot de passe')
            ->html(
                '<h1>Réinitialisation de mot de passe</h1>' .
                '<p>Cliquez sur ce lien pour recevoir un nouveau mot de passe temporaire (valable 1 heure) :</p>' .
                '<p><a href="' . $resetUrl . '">Réinitialiser mon mot de passe</a></p>'
            );

        $this->mailer->send($email);
    }

    public function validateAndApplyRandomPassword(string $token): string
    {
        $user = $this->validateResetToken($token);

        $password = $this->generateRandomPassword();

        // Hash the password in memory — only flush after, so a DB failure
        // doesn't leave the user with an unknown password.
        $hashed = $this->passwordHasher->hashPassword($user, $password);
        $user->setPassword($hashed);
        $this->entityManager->flush();

        return $password;
    }

    public function resetPassword(User $user, string $plainPassword): void
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $this->entityManager->flush();
    }

    private function generateRandomPassword(): string
    {
        $chars    = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$%';
        $password = '';
        for ($i = 0; $i < 12; ++$i) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $password;
    }

    /**
     * Jeton opaque pour le front : URI interne signée par UriSigner, encodée en base64url.
     * Le hash du mot de passe sert de « version » (Symfony 8.2) : il est intégré au HMAC
     * sans apparaître dans le jeton, et le lien devient invalide dès que le mot de passe
     * change, donc après sa première utilisation.
     */
    private function generateResetToken(User $user): string
    {
        $userId = $user->getId() ?? throw new \LogicException('Cannot generate a reset token for an unsaved user.');
        $signed = $this->uriSigner->sign(
            self::RESET_URI . '?user=' . $userId,
            new \DateInterval(self::RESET_TOKEN_TTL),
            $this->tokenVersion($user),
        );

        return rtrim(strtr(base64_encode($signed), '+/', '-_'), '=');
    }

    private function validateResetToken(string $token): User
    {
        $signed = base64_decode(strtr($token, '-_', '+/'), true);
        if ($signed === false || !str_starts_with($signed, self::RESET_URI . '?')) {
            throw new \InvalidArgumentException('Token invalide');
        }

        parse_str((string) parse_url($signed, PHP_URL_QUERY), $query);
        $userId = $query['user'] ?? null;
        $user   = is_string($userId) && ctype_digit($userId)
            ? $this->entityManager->find(User::class, (int) $userId)
            : null;

        if (!$user instanceof User) {
            throw new \InvalidArgumentException('Token invalide');
        }

        try {
            $this->uriSigner->verify($signed, $this->tokenVersion($user));
        } catch (ExpiredSignedUriException $exception) {
            throw new \InvalidArgumentException('Ce lien a expiré', previous: $exception);
        } catch (SignedUriException $exception) {
            throw new \InvalidArgumentException('Token invalide', previous: $exception);
        }

        return $user;
    }

    private function tokenVersion(User $user): string
    {
        return (string) $user->getPassword();
    }
}

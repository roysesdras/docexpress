<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Auth;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Services\Mail\MailerService;

final class AuthService
{
    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly MailerService $mailer = new MailerService()
    ) {
    }

    public function hashPassword(string $plain): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($plain, $algo);
    }

    /**
     * @return array{ok: bool, error?: string, user_id?: int}
     */
    public function register(string $fullName, string $email, ?string $phone, string $password): array
    {
        $normalizedEmail = mb_strtolower(trim($email));
        if ($this->users->findByEmail($normalizedEmail) !== null) {
            return ['ok' => false, 'error' => 'Un compte existe déjà avec cette adresse email.'];
        }

        $userId = $this->users->create($fullName, $normalizedEmail, $phone, $this->hashPassword($password));
        $this->sendVerificationEmail($userId, $normalizedEmail, $fullName);

        Session::regenerate();
        Session::set('user_id', $userId);
        Auth::clearCache();

        return ['ok' => true, 'user_id' => $userId];
    }

    public function sendVerificationEmail(int $userId, string $email, string $fullName): bool
    {
        $rawToken = bin2hex(random_bytes(32));
        $hash = hash('sha256', $rawToken);
        $this->users->createAuthToken($userId, $hash, 'email_verify', 86400);

        $verifyUrl = url('/verify-email?token=' . urlencode($rawToken));
        return $this->mailer->sendEmailVerification($email, $fullName, $verifyUrl);
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            return ['ok' => false, 'error' => "Aucun compte n'existe avec cette adresse email. Veuillez créer un compte pour commencer."];
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Mot de passe incorrect.'];
        }

        if ((int) $user['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'Ce compte est désactivé.'];
        }

        $this->users->touchLastLogin((int) $user['id']);
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Auth::clearCache();

        return ['ok' => true];
    }

    public function logout(): void
    {
        Auth::clearCache();
        Session::destroy();
    }

    public function verifyEmailToken(string $rawToken): bool
    {
        $hash = hash('sha256', $rawToken);
        $token = $this->users->findValidAuthToken($hash, 'email_verify');
        if ($token === null) {
            return false;
        }

        $this->users->markEmailVerified((int) $token['user_id']);
        $this->users->markTokenUsed((int) $token['id']);
        Auth::clearCache();

        return true;
    }

    public function requestPasswordReset(string $email): void
    {
        $user = $this->users->findByEmail($email);
        if ($user === null || (int) $user['is_active'] !== 1) {
            return;
        }

        $rawToken = bin2hex(random_bytes(32));
        $hash = hash('sha256', $rawToken);
        $this->users->createAuthToken((int) $user['id'], $hash, 'password_reset', 3600);

        $resetUrl = url('/reset-password?token=' . urlencode($rawToken));
        $this->mailer->sendPasswordReset((string) $user['email'], (string) $user['full_name'], $resetUrl);
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function resetPassword(string $rawToken, string $newPassword): array
    {
        $hash = hash('sha256', $rawToken);
        $token = $this->users->findValidAuthToken($hash, 'password_reset');
        if ($token === null) {
            return ['ok' => false, 'error' => 'Ce lien de réinitialisation est invalide ou expiré.'];
        }

        $this->users->updatePassword((int) $token['user_id'], $this->hashPassword($newPassword));
        $this->users->markTokenUsed((int) $token['id']);

        return ['ok' => true];
    }
}

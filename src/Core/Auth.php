<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\UserRepository;

final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $cachedUser = null;
    private static bool $resolved = false;

    public static function id(): ?int
    {
        $id = Session::get('user_id');
        return is_int($id) || (is_string($id) && ctype_digit($id)) ? (int) $id : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$cachedUser;
        }

        self::$resolved = true;
        $id = self::id();
        if ($id === null) {
            return null;
        }

        $repo = new UserRepository();
        $user = $repo->findByIdWithPlan($id);
        if ($user === null || (int) $user['is_active'] !== 1) {
            Session::forget('user_id');
            return null;
        }

        self::$cachedUser = $user;
        return self::$cachedUser;
    }

    public static function clearCache(): void
    {
        self::$cachedUser = null;
        self::$resolved = false;
    }

    public static function requireAuth(): ?Response
    {
        if (!self::check()) {
            Session::flash('warning', 'Veuillez vous connecter pour accéder à votre espace.');
            return Response::redirect('/login');
        }

        return null;
    }

    public static function requireGuest(): ?Response
    {
        if (self::check()) {
            return Response::redirect('/dashboard');
        }

        return null;
    }
}

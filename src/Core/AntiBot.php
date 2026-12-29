<?php

declare(strict_types=1);

namespace App\Core;

final class AntiBot
{
    private const int MAX_FORM_AGE_SECONDS = 3600;

    /** @var list<string> */
    private const array DISPOSABLE_DOMAINS = [
        'mailinator.com',
        'yopmail.com',
        'tempmail.com',
        'temp-mail.org',
        'guerrillamail.com',
        '10minutemail.com',
        'trashmail.com',
        'throwawaymail.com',
        'sharklasers.com',
        'dispostable.com',
    ];

    public static function renderFields(string $formName): string
    {
        $ts = time();
        $sig = self::sign($formName, $ts);

        return '<div aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;height:0;width:0;overflow:hidden;">'
            . '<label for="website_url_' . e($formName) . '">Site web</label>'
            . '<input type="text" id="website_url_' . e($formName) . '" name="website_url" value="" tabindex="-1" autocomplete="off">'
            . '</div>'
            . '<input type="hidden" name="_form_name" value="' . e($formName) . '">'
            . '<input type="hidden" name="_form_ts" value="' . $ts . '">'
            . '<input type="hidden" name="_form_sig" value="' . e($sig) . '">';
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public static function verify(Request $request, string $expectedForm, int $minSeconds = 2): array
    {
        // 1. Vérification du pot de miel (honeypot)
        $honeypot = trim((string) $request->input('website_url', ''));
        if ($honeypot !== '') {
            return ['ok' => false, 'error' => 'Soumission rejetée par le contrôle de sécurité.'];
        }

        // 2. Vérification de l'origine HTTP (Origin ou Referer)
        if (!self::verifyOrigin($request)) {
            return ['ok' => false, 'error' => 'Origine de la requête non autorisée. Veuillez réessayer depuis le site.'];
        }

        // 3. Vérification de la signature HMAC et du délai humain
        $formName = (string) $request->input('_form_name', '');
        $tsRaw = (string) $request->input('_form_ts', '');
        $sig = (string) $request->input('_form_sig', '');

        if ($formName !== $expectedForm || !ctype_digit($tsRaw) || $sig === '') {
            return ['ok' => false, 'error' => 'Formulaire invalide ou expiré. Veuillez actualiser la page.'];
        }

        $ts = (int) $tsRaw;
        $expectedSig = self::sign($expectedForm, $ts);
        if (!hash_equals($expectedSig, $sig)) {
            return ['ok' => false, 'error' => 'Vérification de sécurité échouée. Veuillez actualiser la page.'];
        }

        $elapsed = time() - $ts;
        if ($elapsed < $minSeconds) {
            return ['ok' => false, 'error' => 'Soumission trop rapide. Veuillez patienter un instant avant de valider.'];
        }

        if ($elapsed > self::MAX_FORM_AGE_SECONDS) {
            return ['ok' => false, 'error' => 'Le formulaire a expiré. Veuillez actualiser la page et réessayer.'];
        }

        return ['ok' => true];
    }

    public static function isDisposableEmail(string $email): bool
    {
        $parts = explode('@', mb_strtolower(trim($email)));
        if (count($parts) !== 2) {
            return false;
        }
        return in_array($parts[1], self::DISPOSABLE_DOMAINS, true);
    }

    public static function looksLikeSpamText(string $text): bool
    {
        return preg_match('/(https?:\/\/|www\.|<a\s|\[url=)/i', $text) === 1;
    }

    public static function isStrongPassword(string $password): bool
    {
        return mb_strlen($password) >= 8
            && preg_match('/[A-Za-z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1;
    }

    private static function sign(string $formName, int $timestamp): string
    {
        $key = (string) config('app.key', '');
        if ($key === '') {
            $key = 'docexpress-fallback-key';
        }
        $sessionId = session_id() ?: 'nosession';
        return hash_hmac('sha256', $formName . '|' . $timestamp . '|' . $sessionId, $key);
    }

    private static function verifyOrigin(Request $request): bool
    {
        $appHost = (string) parse_url((string) config('app.url', ''), PHP_URL_HOST);
        if ($appHost === '') {
            return true;
        }

        $origin = $request->header('origin');
        if ($origin !== null && $origin !== '') {
            $originHost = (string) parse_url($origin, PHP_URL_HOST);
            return strcasecmp($originHost, $appHost) === 0;
        }

        $referer = $request->header('referer');
        if ($referer !== null && $referer !== '') {
            $refererHost = (string) parse_url($referer, PHP_URL_HOST);
            return strcasecmp($refererHost, $appHost) === 0;
        }

        return true;
    }
}

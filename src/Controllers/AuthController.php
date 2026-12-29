<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AntiBot;
use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Services\Auth\AuthService;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService = new AuthService()
    ) {
    }

    public function showLogin(Request $request): Response
    {
        if ($redirect = Auth::requireGuest()) {
            return $redirect;
        }

        $html = View::render('auth/login', [
            'title' => 'Connexion | DocExpress',
        ], 'public');
        Session::forget('_old_input');
        return $this->noCacheHtml($html);
    }

    public function login(Request $request): Response
    {
        if ($redirect = Auth::requireGuest()) {
            return $redirect;
        }

        $botCheck = AntiBot::verify($request, 'login', 2);
        if (!$botCheck['ok']) {
            Session::flash('error', $botCheck['error'] ?? 'Vérification de sécurité échouée.');
            return Response::redirect('/login');
        }

        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        $ipKey = 'login:ip:' . $request->ip();
        $emailKey = 'login:email:' . $email;
        if (RateLimiter::tooManyAttempts($ipKey, 10, 300) || ($email !== '' && RateLimiter::tooManyAttempts($emailKey, 6, 300))) {
            Session::set('_old_input', ['email' => $email]);
            Session::flash('error', 'Trop de tentatives de connexion. Réessayez dans 5 minutes.');
            return Response::redirect('/login');
        }

        $validator = new Validator();
        if (!$validator->validate(['email' => $email, 'password' => $password], ['email' => 'required|email', 'password' => 'required'])) {
            Session::set('_old_input', ['email' => $email]);
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/login');
        }

        $result = $this->authService->login($email, $password);
        if (!$result['ok']) {
            RateLimiter::hit($ipKey, 300);
            RateLimiter::hit($emailKey, 300);
            Session::set('_old_input', ['email' => $email]);
            Session::flash('error', $result['error'] ?? 'Connexion impossible.');
            return Response::redirect('/login');
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($emailKey);
        Session::forget('_old_input');
        Session::flash('success', 'Connexion réussie. Bon retour sur votre espace.');
        return Response::redirect('/dashboard');
    }

    public function showRegister(Request $request): Response
    {
        if ($redirect = Auth::requireGuest()) {
            return $redirect;
        }

        $html = View::render('auth/register', [
            'title' => 'Créer un compte | DocExpress',
        ], 'public');
        Session::forget('_old_input');
        return $this->noCacheHtml($html);
    }

    public function register(Request $request): Response
    {
        if ($redirect = Auth::requireGuest()) {
            return $redirect;
        }

        $botCheck = AntiBot::verify($request, 'register', 3);
        if (!$botCheck['ok']) {
            Session::flash('error', $botCheck['error'] ?? 'Vérification de sécurité échouée.');
            return Response::redirect('/register');
        }

        $rateKey = 'register:ip:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5, 600)) {
            Session::flash('error', 'Trop de tentatives d\'inscription. Réessayez dans quelques minutes.');
            return Response::redirect('/register');
        }

        $data = [
            'full_name' => trim((string) $request->input('full_name', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
            'phone' => trim((string) $request->input('phone', '')),
            'password' => (string) $request->input('password', ''),
            'password_confirmation' => (string) $request->input('password_confirmation', ''),
        ];

        $keepOld = [
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
        ];

        $validator = new Validator();
        $valid = $validator->validate($data, [
            'full_name' => 'required|min:2|max:150',
            'email' => 'required|email|max:190',
            'phone' => 'phone|max:25',
            'password' => 'required|min:8|confirmed',
        ]);

        if (!$valid) {
            Session::set('_old_input', $keepOld);
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/register');
        }

        if (AntiBot::looksLikeSpamText($data['full_name'])) {
            Session::set('_old_input', $keepOld);
            Session::flash('error', 'Le nom complet contient des caractères non autorisés.');
            return Response::redirect('/register');
        }

        if (AntiBot::isDisposableEmail($data['email'])) {
            Session::set('_old_input', $keepOld);
            Session::flash('error', 'Les adresses email temporaires ne sont pas autorisées. Utilisez une adresse permanente.');
            return Response::redirect('/register');
        }

        if (!AntiBot::isStrongPassword($data['password'])) {
            Session::set('_old_input', $keepOld);
            Session::flash('error', 'Le mot de passe doit contenir au moins 8 caractères, dont au moins une lettre et un chiffre.');
            return Response::redirect('/register');
        }

        RateLimiter::hit($rateKey, 600);
        $normalizedPhone = Validator::normalizePhone($data['phone']);
        $result = $this->authService->register($data['full_name'], $data['email'], $normalizedPhone, $data['password']);
        if (!$result['ok']) {
            Session::set('_old_input', $keepOld);
            Session::flash('error', $result['error'] ?? 'Inscription impossible.');
            return Response::redirect('/register');
        }

        Session::forget('_old_input');
        Session::flash('success', 'Votre compte est créé. Un email de vérification vient de vous être envoyé.');
        return Response::redirect('/dashboard');
    }

    public function logout(Request $request): Response
    {
        $this->authService->logout();
        Session::start();
        Session::flash('info', 'Vous avez été déconnecté.');
        return Response::redirect('/login');
    }

    public function verifyEmail(Request $request): Response
    {
        $token = (string) $request->query('token', '');
        if ($token !== '' && $this->authService->verifyEmailToken($token)) {
            Session::flash('success', 'Votre adresse email est maintenant vérifiée.');
        } else {
            Session::flash('error', 'Ce lien de vérification est invalide ou expiré.');
        }

        return Response::redirect(Auth::check() ? '/dashboard' : '/login');
    }

    public function showForgotPassword(Request $request): Response
    {
        if ($redirect = Auth::requireGuest()) {
            return $redirect;
        }

        return $this->noCacheHtml(View::render('auth/forgot-password', [
            'title' => 'Mot de passe oublié | DocExpress',
        ], 'public'));
    }

    public function sendResetLink(Request $request): Response
    {
        if ($redirect = Auth::requireGuest()) {
            return $redirect;
        }

        $botCheck = AntiBot::verify($request, 'forgot_password', 2);
        if (!$botCheck['ok']) {
            Session::flash('error', $botCheck['error'] ?? 'Vérification de sécurité échouée.');
            return Response::redirect('/forgot-password');
        }

        $rateKey = 'forgot:ip:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5, 600)) {
            Session::flash('error', 'Trop de demandes. Veuillez patienter avant de réessayer.');
            return Response::redirect('/forgot-password');
        }

        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $validator = new Validator();
        if (!$validator->validate(['email' => $email], ['email' => 'required|email'])) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/forgot-password');
        }

        RateLimiter::hit($rateKey, 600);
        $this->authService->requestPasswordReset($email);

        Session::flash('success', 'Si un compte correspond à cette adresse, un lien de réinitialisation a été envoyé.');
        return Response::redirect('/login');
    }

    public function showResetPassword(Request $request): Response
    {
        if ($redirect = Auth::requireGuest()) {
            return $redirect;
        }

        $token = (string) $request->query('token', '');
        if ($token === '') {
            Session::flash('error', 'Lien de réinitialisation manquant.');
            return Response::redirect('/forgot-password');
        }

        return $this->noCacheHtml(View::render('auth/reset-password', [
            'title' => 'Nouveau mot de passe | DocExpress',
            'token' => $token,
        ], 'public'));
    }

    public function resetPassword(Request $request): Response
    {
        if ($redirect = Auth::requireGuest()) {
            return $redirect;
        }

        $token = (string) $request->input('token', '');
        $botCheck = AntiBot::verify($request, 'reset_password', 2);
        if (!$botCheck['ok']) {
            Session::flash('error', $botCheck['error'] ?? 'Vérification de sécurité échouée.');
            return Response::redirect('/reset-password?token=' . urlencode($token));
        }

        $password = (string) $request->input('password', '');
        $confirmation = (string) $request->input('password_confirmation', '');

        $validator = new Validator();
        $valid = $validator->validate([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'password' => 'required|min:8|confirmed',
        ]);

        if (!$valid) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/reset-password?token=' . urlencode($token));
        }

        if (!AntiBot::isStrongPassword($password)) {
            Session::flash('error', 'Le mot de passe doit contenir au moins 8 caractères, dont au moins une lettre et un chiffre.');
            return Response::redirect('/reset-password?token=' . urlencode($token));
        }

        $result = $this->authService->resetPassword($token, $password);
        if (!$result['ok']) {
            Session::flash('error', $result['error'] ?? 'Réinitialisation impossible.');
            return Response::redirect('/forgot-password');
        }

        Session::flash('success', 'Votre mot de passe a été mis à jour. Vous pouvez vous connecter.');
        return Response::redirect('/login');
    }

    private function noCacheHtml(string $html): Response
    {
        return new Response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}

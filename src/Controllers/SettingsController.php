<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\PaymentRepository;
use App\Repositories\UserRepository;
use App\Services\Auth\AuthService;

final class SettingsController
{
    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly PaymentRepository $payments = new PaymentRepository(),
        private readonly AuthService $authService = new AuthService()
    ) {
    }

    public function index(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        if ($request->query('paddle') === 'success') {
            Session::flash('success', 'Merci pour votre paiement par carte. Votre offre s\'active automatiquement sous quelques instants.');
        }

        $user = Auth::user();
        $userId = (int) $user['id'];
        $stats = $this->users->getDashboardStats($userId);
        $payments = $this->payments->findAllByUser($userId, 15);

        return Response::html(View::render('settings/index', [
            'title' => 'Paramètres | DocExpress',
            'pageTitle' => 'Paramètres du compte',
            'authUser' => $user,
            'stats' => $stats,
            'payments' => $payments,
        ], 'app'));
    }

    public function updateAccount(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $data = [
            'full_name' => (string) $request->input('full_name', ''),
            'phone' => (string) $request->input('phone', ''),
        ];

        $validator = new Validator();
        if (!$validator->validate($data, ['full_name' => 'required|min:2|max:150', 'phone' => 'phone|max:25'])) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/settings');
        }

        $this->users->updateAccount((int) $user['id'], $data['full_name'], Validator::normalizePhone($data['phone']));
        Auth::clearCache();
        Session::flash('success', 'Vos informations personnelles ont été mises à jour.');
        return Response::redirect('/settings');
    }

    public function updatePassword(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $currentPassword = (string) $request->input('current_password', '');
        $newPassword = (string) $request->input('password', '');
        $confirmation = (string) $request->input('password_confirmation', '');

        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            Session::flash('error', 'Le mot de passe actuel est incorrect.');
            return Response::redirect('/settings');
        }

        $validator = new Validator();
        $valid = $validator->validate([
            'password' => $newPassword,
            'password_confirmation' => $confirmation,
        ], [
            'password' => 'required|min:8|confirmed',
        ]);

        if (!$valid) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/settings');
        }

        $this->users->updatePassword((int) $user['id'], $this->authService->hashPassword($newPassword));
        Session::regenerate();
        Session::flash('success', 'Votre mot de passe a été modifié avec succès.');
        return Response::redirect('/settings');
    }

    public function resendVerification(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        if ($user['email_verified_at'] !== null) {
            Session::flash('info', 'Votre adresse email est déjà vérifiée.');
            return Response::redirect('/settings');
        }

        $this->authService->sendVerificationEmail((int) $user['id'], (string) $user['email'], (string) $user['full_name']);
        Session::flash('success', 'Un nouvel email de vérification vient d\'être envoyé.');
        return Response::redirect('/settings');
    }
}

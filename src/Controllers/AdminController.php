<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\AdminRepository;
use App\Repositories\PlanRepository;

final class AdminController
{
    public function __construct(
        private readonly AdminRepository $admin = new AdminRepository(),
        private readonly PlanRepository $plans = new PlanRepository()
    ) {
    }

    public function index(Request $request): Response
    {
        if ($redirect = Auth::requireAdmin()) {
            return $redirect;
        }

        $search = trim((string) $request->query('q', ''));

        return Response::html(View::render('admin/index', [
            'title' => 'Administration | DocExpress',
            'pageTitle' => 'Administration',
            'authUser' => Auth::user(),
            'stats' => $this->admin->getOverviewStats(),
            'users' => $this->admin->listUsers($search),
            'payments' => $this->admin->listRecentPayments(30),
            'plans' => $this->plans->findAll(),
            'search' => $search,
        ], 'app'));
    }

    public function updateUserPlan(Request $request): Response
    {
        if ($redirect = Auth::requireAdmin()) {
            return $redirect;
        }

        $targetUserId = (int) ($request->param('id') ?? 0);
        $planCode = strtolower(trim((string) $request->input('plan_code', 'free')));
        $durationRaw = (string) $request->input('duration_days', '');
        $days = ctype_digit($durationRaw) ? (int) $durationRaw : null;

        $plan = $this->plans->findByCode($planCode);
        if ($targetUserId <= 0 || $plan === null) {
            Session::flash('error', 'Paramètres de plan invalides.');
            return Response::redirect('/admin');
        }

        if ($planCode === 'free') {
            $days = null;
        }

        $this->admin->setUserPlan($targetUserId, (int) $plan['id'], $days);
        Auth::clearCache();
        Session::flash('success', 'Offre utilisateur mise à jour (' . $plan['name'] . ').');
        return Response::redirect('/admin');
    }

    public function toggleUser(Request $request): Response
    {
        if ($redirect = Auth::requireAdmin()) {
            return $redirect;
        }

        $targetUserId = (int) ($request->param('id') ?? 0);
        if ($targetUserId <= 0 || $targetUserId === (int) Auth::id()) {
            Session::flash('error', 'Action non autorisée sur votre propre compte.');
            return Response::redirect('/admin');
        }

        $this->admin->toggleUserActive($targetUserId);
        Session::flash('success', 'Statut du compte utilisateur mis à jour.');
        return Response::redirect('/admin');
    }
}

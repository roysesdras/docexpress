<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Documents\DocumentRegistry;
use App\Repositories\BusinessProfileRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\UserRepository;

final class DashboardController
{
    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly BusinessProfileRepository $profiles = new BusinessProfileRepository(),
        private readonly DocumentRepository $documents = new DocumentRepository(),
        private readonly DocumentRegistry $registry = new DocumentRegistry()
    ) {
    }

    public function index(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $requestedDoc = trim((string) $request->query('doc', ''));
        if ($requestedDoc !== '' && $this->registry->get($requestedDoc) !== null) {
            return Response::redirect('/documents/create?type=' . urlencode($requestedDoc));
        }

        $user = Auth::user();
        $userId = (int) $user['id'];
        $stats = $this->users->getDashboardStats($userId);
        $profiles = $this->profiles->findAllByUser($userId);
        $recentDocuments = $this->documents->findRecentByUser($userId, 5);

        return Response::html(View::render('dashboard/index', [
            'title' => 'Tableau de bord | DocExpress',
            'pageTitle' => 'Tableau de bord',
            'authUser' => $user,
            'stats' => $stats,
            'profiles' => $profiles,
            'recentDocuments' => $recentDocuments,
            'registry' => $this->registry,
        ], 'app'));
    }
}

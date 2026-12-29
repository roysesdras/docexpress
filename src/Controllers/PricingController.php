<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\PlanRepository;
use App\Services\Billing\FedaPayService;

final class PricingController
{
    public function __construct(
        private readonly PlanRepository $plans = new PlanRepository(),
        private readonly FedaPayService $fedapay = new FedaPayService()
    ) {
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $layout = $user !== null ? 'app' : 'public';

        return Response::html(View::render('pricing/index', [
            'title' => 'Offres et tarifs | DocExpress',
            'pageTitle' => 'Offres et tarifs',
            'authUser' => $user,
            'plans' => $this->plans->findAll(),
            'fedapayConfigured' => $this->fedapay->isConfigured(),
            'fedapayEnv' => $this->fedapay->environment(),
        ], $layout));
    }
}

<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\BillingController;
use App\Controllers\CatalogController;
use App\Controllers\ClientController;
use App\Controllers\DashboardController;
use App\Controllers\DocumentController;
use App\Controllers\ExportController;
use App\Controllers\HomeController;
use App\Controllers\PricingController;
use App\Controllers\ProfileController;
use App\Controllers\SettingsController;
use App\Controllers\TemplateController;
use App\Core\Router;

return static function (Router $router): void {
    // Public
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/health', [HomeController::class, 'health']);
    $router->get('/mentions-legales', [HomeController::class, 'legalNotice']);
    $router->get('/politique-de-confidentialite', [HomeController::class, 'privacyPolicy']);
    $router->get('/conditions-d-utilisation', [HomeController::class, 'terms']);
    $router->get('/politique-de-remboursement', [HomeController::class, 'refundPolicy']);
    $router->get('/offres', [PricingController::class, 'index']);

    // Authentification
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->post('/logout', [AuthController::class, 'logout']);
    $router->get('/verify-email', [AuthController::class, 'verifyEmail']);
    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
    $router->post('/forgot-password', [AuthController::class, 'sendResetLink']);
    $router->get('/reset-password', [AuthController::class, 'showResetPassword']);
    $router->post('/reset-password', [AuthController::class, 'resetPassword']);

    // Espace personnel
    $router->get('/dashboard', [DashboardController::class, 'index']);

    // Profils professionnels & fichiers protégés
    $router->get('/profiles', [ProfileController::class, 'index']);
    $router->get('/profiles/create', [ProfileController::class, 'create']);
    $router->post('/profiles', [ProfileController::class, 'store']);
    $router->get('/profiles/{id}/edit', [ProfileController::class, 'edit']);
    $router->post('/profiles/{id}', [ProfileController::class, 'update']);
    $router->post('/profiles/{id}/default', [ProfileController::class, 'setDefault']);
    $router->post('/profiles/{id}/delete', [ProfileController::class, 'delete']);
    $router->get('/files/logos/{filename}', [ProfileController::class, 'serveLogo']);

    // Carnet clients
    $router->get('/clients', [ClientController::class, 'index']);
    $router->get('/clients/create', [ClientController::class, 'create']);
    $router->post('/clients', [ClientController::class, 'store']);
    $router->get('/clients/{id}/edit', [ClientController::class, 'edit']);
    $router->post('/clients/{id}', [ClientController::class, 'update']);
    $router->post('/clients/{id}/delete', [ClientController::class, 'delete']);

    // Catalogue produits & prestations
    $router->get('/catalog', [CatalogController::class, 'index']);
    $router->get('/catalog/create', [CatalogController::class, 'create']);
    $router->post('/catalog', [CatalogController::class, 'store']);
    $router->get('/catalog/{id}/edit', [CatalogController::class, 'edit']);
    $router->post('/catalog/{id}', [CatalogController::class, 'update']);
    $router->post('/catalog/{id}/delete', [CatalogController::class, 'delete']);

    // Documents & exports
    $router->get('/documents', [DocumentController::class, 'index']);
    $router->get('/documents/create', [DocumentController::class, 'create']);
    $router->post('/documents', [DocumentController::class, 'store']);
    $router->post('/documents/ai-draft', [DocumentController::class, 'aiDraft']);
    $router->get('/documents/{uuid}', [ExportController::class, 'show']);
    $router->get('/documents/{uuid}/pdf', [ExportController::class, 'pdf']);
    $router->get('/documents/{uuid}/word', [ExportController::class, 'word']);
    $router->post('/documents/{uuid}/email', [ExportController::class, 'sendEmail']);
    $router->get('/documents/{uuid}/edit', [DocumentController::class, 'edit']);
    $router->post('/documents/{uuid}', [DocumentController::class, 'update']);
    $router->post('/documents/{uuid}/finalize', [DocumentController::class, 'finalize']);
    $router->post('/documents/{uuid}/duplicate', [DocumentController::class, 'duplicate']);
    $router->post('/documents/{uuid}/convert', [DocumentController::class, 'convert']);
    $router->post('/documents/{uuid}/save-template', [TemplateController::class, 'saveFromDocument']);
    $router->post('/documents/{uuid}/delete', [DocumentController::class, 'delete']);

    // Modèles personnels sauvegardés
    $router->get('/templates', [TemplateController::class, 'index']);
    $router->post('/templates/{id}/delete', [TemplateController::class, 'delete']);

    // Paramètres du compte & facturation FedaPay
    $router->get('/settings', [SettingsController::class, 'index']);
    $router->post('/settings/account', [SettingsController::class, 'updateAccount']);
    $router->post('/settings/password', [SettingsController::class, 'updatePassword']);
    $router->post('/settings/resend-verification', [SettingsController::class, 'resendVerification']);

    $router->post('/billing/checkout', [BillingController::class, 'checkout']);
    $router->get('/billing/callback', [BillingController::class, 'callback']);
    $router->post('/webhooks/fedapay', [BillingController::class, 'webhook']);
    $router->post('/webhooks/paddle', [BillingController::class, 'paddleWebhook']);

    // Administration (réservé aux emails ADMIN_EMAILS)
    $router->get('/admin', [AdminController::class, 'index']);
    $router->post('/admin/users/{id}/plan', [AdminController::class, 'updateUserPlan']);
    $router->post('/admin/users/{id}/toggle', [AdminController::class, 'toggleUser']);
};

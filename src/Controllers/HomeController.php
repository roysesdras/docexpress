<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use Throwable;

final class HomeController
{
    public function index(Request $request): Response
    {
        return Response::html(View::render('home/index', [
            'title' => 'DocExpress | Vos documents professionnels, simplement',
            'phpVersion' => PHP_VERSION,
        ], 'public'));
    }

    public function legalNotice(Request $request): Response
    {
        return Response::html(View::render('legal/page', [
            'title' => 'Mentions légales | DocExpress',
            'heading' => 'Mentions légales',
            'updatedAt' => 'Décembre 2026',
            'sections' => [
                [
                    'title' => 'Éditeur de la plateforme',
                    'body' => 'DocExpress est un service en ligne de création, de gestion et d\'export de documents professionnels édité par DigiRoys.',
                ],
                [
                    'title' => 'Hébergement et sécurité',
                    'body' => 'La plateforme est hébergée sur serveur sécurisé avec chiffrement HTTPS. Les données et fichiers téléversés sont isolés par compte utilisateur.',
                ],
                [
                    'title' => 'Propriété intellectuelle',
                    'body' => 'Les éléments graphiques, modèles et contenus de DocExpress restent la propriété de leur éditeur. Les documents générés par l\'utilisateur lui appartiennent intégralement.',
                ],
            ],
        ], 'public'));
    }

    public function privacyPolicy(Request $request): Response
    {
        return Response::html(View::render('legal/page', [
            'title' => 'Politique de confidentialité | DocExpress',
            'heading' => 'Politique de confidentialité',
            'updatedAt' => 'Décembre 2026',
            'sections' => [
                [
                    'title' => 'Données collectées',
                    'body' => 'Nous collectons uniquement les informations nécessaires au fonctionnement de votre compte, de vos profils professionnels, de votre carnet clients et de vos documents.',
                ],
                [
                    'title' => 'Utilisation et confidentialité',
                    'body' => 'Vos données ne sont jamais revendues ni partagées à des fins publicitaires. Chaque compte dispose d\'un accès strictement isolé à ses documents et logos.',
                ],
                [
                    'title' => 'Conservation et suppression',
                    'body' => 'Vous pouvez modifier ou supprimer vos profils et documents à tout moment depuis votre espace personnel.',
                ],
            ],
        ], 'public'));
    }

    public function terms(Request $request): Response
    {
        return Response::html(View::render('legal/page', [
            'title' => 'Conditions d\'utilisation | DocExpress',
            'heading' => 'Conditions d\'utilisation',
            'updatedAt' => 'Décembre 2026',
            'sections' => [
                [
                    'title' => 'Objet du service',
                    'body' => 'DocExpress met à disposition des outils de création et d\'export de documents commerciaux, administratifs et associatifs au format PDF et Word.',
                ],
                [
                    'title' => 'Responsabilité de l\'utilisateur',
                    'body' => 'L\'utilisateur reste responsable de l\'exactitude des informations légales, fiscales et commerciales renseignées sur les documents qu\'il émet.',
                ],
                [
                    'title' => 'Disponibilité et quotas',
                    'body' => 'L\'accès aux fonctionnalités et aux quotas mensuels dépend de l\'offre associée au compte utilisateur.',
                ],
                [
                    'title' => 'Politique de remboursement',
                    'body' => 'Vous disposez d\'un délai de 14 jours calendaires suivant votre paiement pour demander un remboursement intégral si le service ne répond pas à vos attentes ou en cas d\'erreur de facturation. Toute demande s\'effectue par email à support@digiroys.app en précisant l\'adresse email du compte et la référence de transaction.',
                ],
            ],
        ], 'public'));
    }

    public function refundPolicy(Request $request): Response
    {
        return Response::html(View::render('legal/page', [
            'title' => 'Politique de remboursement | DocExpress',
            'heading' => 'Politique de remboursement',
            'updatedAt' => 'Décembre 2026',
            'sections' => [
                [
                    'title' => 'Délai de remboursement (14 jours)',
                    'body' => 'Conformément aux bonnes pratiques SaaS et aux conditions de nos prestataires de paiement (FedaPay et Paddle), tout abonnement ou pass payant acheté sur DocExpress peut faire l\'objet d\'une demande de remboursement intégral dans les 14 jours calendaires suivant la date d\'achat.',
                ],
                [
                    'title' => 'Comment demander un remboursement',
                    'body' => 'Envoyez simplement un email à support@digiroys.app en indiquant l\'adresse email associée à votre compte DocExpress ainsi que la référence de votre paiement. Votre demande est traitée sous 3 à 5 jours ouvrés.',
                ],
                [
                    'title' => 'Mode de remboursement et résiliation',
                    'body' => 'Le remboursement est effectué sur le moyen de paiement d\'origine (carte bancaire ou Mobile Money). En cas d\'annulation, votre compte repasse automatiquement sur l\'offre Gratuit sans suppression de vos documents existants.',
                ],
            ],
        ], 'public'));
    }

    public function health(Request $request): Response
    {
        $dbStatus = 'ok';
        $dbVersion = null;

        try {
            $pdo = Database::connection();
            $dbVersion = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        } catch (Throwable $e) {
            $dbStatus = 'error';
        }

        return Response::json([
            'status' => $dbStatus === 'ok' ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'php' => PHP_VERSION,
            'database' => [
                'status' => $dbStatus,
                'version' => $dbVersion,
            ],
            'timestamp' => date('c'),
        ], $dbStatus === 'ok' ? 200 : 503);
    }
}

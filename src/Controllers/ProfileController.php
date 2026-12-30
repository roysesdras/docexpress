<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\BusinessProfileRepository;
use App\Services\Storage\FileStorageService;
use RuntimeException;

final class ProfileController
{
    private const array CURRENCIES = ['XOF', 'XAF', 'EUR', 'USD', 'MAD', 'CAD', 'GBP'];

    public function __construct(
        private readonly BusinessProfileRepository $profiles = new BusinessProfileRepository(),
        private readonly FileStorageService $storage = new FileStorageService()
    ) {
    }

    public function index(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $list = $this->profiles->findAllByUser((int) $user['id']);

        return Response::html(View::render('profiles/index', [
            'title' => 'Profils professionnels | DocExpress',
            'pageTitle' => 'Profils professionnels',
            'authUser' => $user,
            'profiles' => $list,
            'canCreate' => count($list) < (int) $user['max_profiles'],
        ], 'app'));
    }

    public function create(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        if ($this->profiles->countByUser((int) $user['id']) >= (int) $user['max_profiles']) {
            Session::flash('warning', 'Vous avez atteint la limite de profils de votre offre actuelle.');
            return Response::redirect('/profiles');
        }

        return Response::html(View::render('profiles/form', [
            'title' => 'Nouveau profil professionnel | DocExpress',
            'pageTitle' => 'Nouveau profil professionnel',
            'authUser' => $user,
            'profile' => null,
            'currencies' => self::CURRENCIES,
            'action' => '/profiles',
        ], 'app'));
    }

    public function store(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $userId = (int) $user['id'];
        $existingCount = $this->profiles->countByUser($userId);

        if ($existingCount >= (int) $user['max_profiles']) {
            Session::flash('error', 'Limite de profils atteinte pour votre offre.');
            return Response::redirect('/profiles');
        }

        $data = $this->extractFormData($request);
        $validator = new Validator();
        if (!$validator->validate($data, $this->rules())) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/profiles/create');
        }
        $data['phone'] = Validator::normalizePhone($data['phone']);

        try {
            $data['logo_path'] = $data['profile_type'] === 'professional' ? $this->handleUpload('logo') : null;
            $data['signature_path'] = $this->handleUpload('signature');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/profiles/create');
        }

        if ($existingCount === 0) {
            $data['is_default'] = 1;
        }

        $this->profiles->create($userId, $data);
        $label = $data['profile_type'] === 'personal' ? 'Profil personnel' : 'Profil professionnel';
        Session::flash('success', $label . ' créé avec succès.');
        return Response::redirect('/profiles');
    }

    public function edit(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $id = (int) ($request->param('id') ?? 0);
        $profile = $this->profiles->findByIdAndUser($id, (int) $user['id']);

        if ($profile === null) {
            Session::flash('error', 'Profil introuvable.');
            return Response::redirect('/profiles');
        }

        return Response::html(View::render('profiles/form', [
            'title' => 'Modifier le profil | DocExpress',
            'pageTitle' => 'Modifier le profil professionnel',
            'authUser' => $user,
            'profile' => $profile,
            'currencies' => self::CURRENCIES,
            'action' => '/profiles/' . $id,
        ], 'app'));
    }

    public function update(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $userId = (int) $user['id'];
        $id = (int) ($request->param('id') ?? 0);
        $existing = $this->profiles->findByIdAndUser($id, $userId);

        if ($existing === null) {
            Session::flash('error', 'Profil introuvable.');
            return Response::redirect('/profiles');
        }

        $data = $this->extractFormData($request);
        $validator = new Validator();
        if (!$validator->validate($data, $this->rules())) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/profiles/' . $id . '/edit');
        }
        $data['phone'] = Validator::normalizePhone($data['phone']);

        $logoPath = $existing['logo_path'] ?? null;
        $signaturePath = $existing['signature_path'] ?? null;

        try {
            if ($data['profile_type'] === 'personal') {
                $this->storage->deleteLogo($logoPath);
                $logoPath = null;
            } else {
                if ($request->input('remove_logo') === '1') {
                    $this->storage->deleteLogo($logoPath);
                    $logoPath = null;
                }
                $newLogo = $this->handleUpload('logo');
                if ($newLogo !== null) {
                    $this->storage->deleteLogo($logoPath);
                    $logoPath = $newLogo;
                }
            }

            if ($request->input('remove_signature') === '1') {
                $this->storage->deleteLogo($signaturePath);
                $signaturePath = null;
            }
            $newSignature = $this->handleUpload('signature');
            if ($newSignature !== null) {
                $this->storage->deleteLogo($signaturePath);
                $signaturePath = $newSignature;
            }
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/profiles/' . $id . '/edit');
        }

        $data['logo_path'] = $logoPath;
        $data['signature_path'] = $signaturePath;

        $this->profiles->update($id, $userId, $data);
        $label = $data['profile_type'] === 'personal' ? 'Profil personnel' : 'Profil professionnel';
        Session::flash('success', $label . ' mis à jour.');
        return Response::redirect('/profiles');
    }

    public function setDefault(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $id = (int) ($request->param('id') ?? 0);
        if ($this->profiles->findByIdAndUser($id, $userId) === null) {
            Session::flash('error', 'Profil introuvable.');
            return Response::redirect('/profiles');
        }

        $this->profiles->setDefault($id, $userId);
        Session::flash('success', 'Profil par défaut mis à jour.');
        return Response::redirect('/profiles');
    }

    public function delete(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $id = (int) ($request->param('id') ?? 0);
        $profile = $this->profiles->findByIdAndUser($id, $userId);

        if ($profile === null) {
            Session::flash('error', 'Profil introuvable.');
            return Response::redirect('/profiles');
        }

        $this->storage->deleteLogo($profile['logo_path'] ?? null);
        $this->storage->deleteLogo($profile['signature_path'] ?? null);
        $this->profiles->delete($id, $userId);

        Session::flash('success', 'Profil professionnel supprimé.');
        return Response::redirect('/profiles');
    }

    public function serveLogo(Request $request): Response
    {
        if (!Auth::check()) {
            return new Response('Non autorisé.', 403, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $filename = (string) ($request->param('filename') ?? '');
        $userId = (int) Auth::id();

        if ($filename === '' || !$this->profiles->ownsLogoFile($userId, $filename)) {
            return new Response('Fichier introuvable.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $resolved = $this->storage->resolveLogo($filename);
        if ($resolved === null) {
            return new Response('Fichier introuvable.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $content = file_get_contents($resolved['path']);
        if ($content === false) {
            return new Response('Erreur lecture fichier.', 500, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return new Response($content, 200, [
            'Content-Type' => $resolved['mime'],
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFormData(Request $request): array
    {
        $profileType = (string) $request->input('profile_type', 'professional');
        if (!in_array($profileType, ['professional', 'personal'], true)) {
            $profileType = 'professional';
        }
        $isPersonal = $profileType === 'personal';

        $color = trim((string) $request->input('primary_color', '#065F46'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#065F46';
        }

        $taxRate = (string) $request->input('default_tax_rate', '0');
        $taxValue = !$isPersonal && is_numeric($taxRate) ? max(0.0, min(100.0, (float) $taxRate)) : 0.0;

        $defaultCurrency = strtoupper(trim((string) $request->input('default_currency', (string) config('app.default_currency', 'XOF'))));
        if ($isPersonal || !in_array($defaultCurrency, self::CURRENCIES, true)) {
            $defaultCurrency = (string) config('app.default_currency', 'XOF');
        }

        return [
            'profile_type' => $profileType,
            'profile_name' => trim((string) $request->input('profile_name', '')),
            'company_name' => trim((string) $request->input('company_name', '')),
            'tagline' => $this->nullableString($request->input('tagline')),
            'email' => $this->nullableString($request->input('email')),
            'phone' => $this->nullableString($request->input('phone')),
            'website' => $isPersonal ? null : $this->nullableString($request->input('website')),
            'address' => $this->nullableString($request->input('address')),
            'city' => $this->nullableString($request->input('city')),
            'country' => $this->nullableString($request->input('country')),
            'tax_id' => $isPersonal ? null : $this->nullableString($request->input('tax_id')),
            'legal_notice' => $isPersonal ? null : $this->nullableString($request->input('legal_notice')),
            'default_currency' => $defaultCurrency,
            'default_tax_rate' => $taxValue,
            'primary_color' => strtoupper($color),
            'is_default' => $request->input('is_default') === '1' ? 1 : 0,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function rules(): array
    {
        return [
            'profile_type' => 'required|in:professional,personal',
            'profile_name' => 'required|min:2|max:120',
            'company_name' => 'required|min:2|max:180',
            'email' => 'email|max:190',
            'phone' => 'phone|max:25',
            'website' => 'max:190',
            'default_currency' => 'required|in:' . implode(',', self::CURRENCIES),
        ];
    }

    private function handleUpload(string $field): ?string
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
            return null;
        }

        if ((int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $this->storage->storeLogo($_FILES[$field]);
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));
        return $trimmed !== '' ? $trimmed : null;
    }
}

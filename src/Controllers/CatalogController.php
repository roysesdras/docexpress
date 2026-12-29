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
use App\Repositories\CatalogItemRepository;

final class CatalogController
{
    private const array UNITS = ['unité', 'heure', 'jour', 'forfait', 'mois', 'pièce', 'kg', 'lot'];

    public function __construct(
        private readonly CatalogItemRepository $catalog = new CatalogItemRepository(),
        private readonly BusinessProfileRepository $profiles = new BusinessProfileRepository()
    ) {
    }

    public function index(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $search = trim((string) $request->query('q', ''));
        $items = $this->catalog->findAllByUser((int) $user['id'], $search);

        return Response::html(View::render('catalog/index', [
            'title' => 'Catalogue | DocExpress',
            'pageTitle' => 'Catalogue produits et prestations',
            'authUser' => $user,
            'items' => $items,
            'search' => $search,
        ], 'app'));
    }

    public function create(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        return Response::html(View::render('catalog/form', [
            'title' => 'Nouvel article | DocExpress',
            'pageTitle' => 'Nouvel article du catalogue',
            'authUser' => $user,
            'item' => null,
            'units' => self::UNITS,
            'profiles' => $this->profiles->findAllByUser((int) $user['id']),
            'action' => '/catalog',
        ], 'app'));
    }

    public function store(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $data = $this->extractData($request, $userId);
        $validator = new Validator();
        if (!$validator->validate($data, $this->rules())) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/catalog/create');
        }

        $this->catalog->create($userId, $data);
        Session::flash('success', 'Article ajouté au catalogue.');
        return Response::redirect('/catalog');
    }

    public function edit(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $userId = (int) $user['id'];
        $id = (int) ($request->param('id') ?? 0);
        $item = $this->catalog->findByIdAndUser($id, $userId);

        if ($item === null) {
            Session::flash('error', 'Article introuvable.');
            return Response::redirect('/catalog');
        }

        return Response::html(View::render('catalog/form', [
            'title' => 'Modifier un article | DocExpress',
            'pageTitle' => 'Modifier un article',
            'authUser' => $user,
            'item' => $item,
            'units' => self::UNITS,
            'profiles' => $this->profiles->findAllByUser($userId),
            'action' => '/catalog/' . $id,
        ], 'app'));
    }

    public function update(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $id = (int) ($request->param('id') ?? 0);
        if ($this->catalog->findByIdAndUser($id, $userId) === null) {
            Session::flash('error', 'Article introuvable.');
            return Response::redirect('/catalog');
        }

        $data = $this->extractData($request, $userId);
        $validator = new Validator();
        if (!$validator->validate($data, $this->rules())) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/catalog/' . $id . '/edit');
        }

        $this->catalog->update($id, $userId, $data);
        Session::flash('success', 'Article mis à jour.');
        return Response::redirect('/catalog');
    }

    public function delete(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $id = (int) ($request->param('id') ?? 0);
        $this->catalog->delete($id, $userId);

        Session::flash('success', 'Article supprimé du catalogue.');
        return Response::redirect('/catalog');
    }

    /**
     * @return array<string, mixed>
     */
    private function extractData(Request $request, int $userId): array
    {
        $profileIdRaw = (string) $request->input('business_profile_id', '');
        $profileId = null;
        if (ctype_digit($profileIdRaw) && (int) $profileIdRaw > 0) {
            if ($this->profiles->findByIdAndUser((int) $profileIdRaw, $userId) !== null) {
                $profileId = (int) $profileIdRaw;
            }
        }

        $unitPrice = (string) $request->input('unit_price', '0');
        $taxRate = (string) $request->input('tax_rate', '0');

        return [
            'business_profile_id' => $profileId,
            'name' => trim((string) $request->input('name', '')),
            'description' => trim((string) $request->input('description', '')) ?: null,
            'unit' => trim((string) $request->input('unit', 'unité')) ?: 'unité',
            'unit_price' => is_numeric($unitPrice) ? max(0.0, (float) $unitPrice) : 0.0,
            'tax_rate' => is_numeric($taxRate) ? max(0.0, min(100.0, (float) $taxRate)) : 0.0,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function rules(): array
    {
        return [
            'name' => 'required|min:2|max:180',
            'unit' => 'required|max:40',
            'unit_price' => 'required|numeric',
            'tax_rate' => 'numeric',
        ];
    }
}

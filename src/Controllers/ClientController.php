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
use App\Repositories\ClientRepository;

final class ClientController
{
    public function __construct(
        private readonly ClientRepository $clients = new ClientRepository(),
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
        $list = $this->clients->findAllByUser((int) $user['id'], $search);

        return Response::html(View::render('clients/index', [
            'title' => 'Clients | DocExpress',
            'pageTitle' => 'Carnet clients',
            'authUser' => $user,
            'clients' => $list,
            'search' => $search,
        ], 'app'));
    }

    public function create(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        return Response::html(View::render('clients/form', [
            'title' => 'Nouveau client | DocExpress',
            'pageTitle' => 'Nouveau client',
            'authUser' => $user,
            'client' => null,
            'profiles' => $this->profiles->findAllByUser((int) $user['id']),
            'action' => '/clients',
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
            return Response::redirect('/clients/create');
        }

        $data['phone'] = Validator::normalizePhone($data['phone']);
        $this->clients->create($userId, $data);

        Session::flash('success', 'Client ajouté au carnet.');
        return Response::redirect('/clients');
    }

    public function edit(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $userId = (int) $user['id'];
        $id = (int) ($request->param('id') ?? 0);
        $client = $this->clients->findByIdAndUser($id, $userId);

        if ($client === null) {
            Session::flash('error', 'Client introuvable.');
            return Response::redirect('/clients');
        }

        return Response::html(View::render('clients/form', [
            'title' => 'Modifier le client | DocExpress',
            'pageTitle' => 'Modifier le client',
            'authUser' => $user,
            'client' => $client,
            'profiles' => $this->profiles->findAllByUser($userId),
            'action' => '/clients/' . $id,
        ], 'app'));
    }

    public function update(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $id = (int) ($request->param('id') ?? 0);
        if ($this->clients->findByIdAndUser($id, $userId) === null) {
            Session::flash('error', 'Client introuvable.');
            return Response::redirect('/clients');
        }

        $data = $this->extractData($request, $userId);
        $validator = new Validator();
        if (!$validator->validate($data, $this->rules())) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/clients/' . $id . '/edit');
        }

        $data['phone'] = Validator::normalizePhone($data['phone']);
        $this->clients->update($id, $userId, $data);

        Session::flash('success', 'Fiche client mise à jour.');
        return Response::redirect('/clients');
    }

    public function delete(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $id = (int) ($request->param('id') ?? 0);
        $this->clients->delete($id, $userId);

        Session::flash('success', 'Client supprimé du carnet.');
        return Response::redirect('/clients');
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

        return [
            'business_profile_id' => $profileId,
            'name' => trim((string) $request->input('name', '')),
            'contact_person' => $this->nullable($request->input('contact_person')),
            'email' => $this->nullable($request->input('email')),
            'phone' => $this->nullable($request->input('phone')),
            'address' => $this->nullable($request->input('address')),
            'city' => $this->nullable($request->input('city')),
            'country' => $this->nullable($request->input('country')),
            'tax_id' => $this->nullable($request->input('tax_id')),
            'registration_number' => $this->nullable($request->input('registration_number')),
            'notes' => $this->nullable($request->input('notes')),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function rules(): array
    {
        return [
            'name' => 'required|min:2|max:180',
            'email' => 'email|max:190',
            'phone' => 'phone|max:25',
        ];
    }

    private function nullable(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));
        return $trimmed !== '' ? $trimmed : null;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Organisation;
use App\Models\User;
use App\Models\UserRole;
use App\Services\OrganisationService;

class UserController extends Controller
{
    public function index(OrganisationService $organisationService)
    {
        $this->authorize('viewAny', User::class);
        $roles = [
            UserRole::User->value => __('auth.roles-' . UserRole::User->value),
            UserRole::Manager->value => __('auth.roles-' . UserRole::Manager->value),
            UserRole::Admin->value => __('auth.roles-' . UserRole::Admin->value),
        ];

        return view('users.index', [
            'users' => User::whereNotNull('id')
                ->with('organisation')
                ->filter(\Request::only(['name', 'email', 'phone', 'organisation', 'role', 'active']))
                ->get(),
            'roles' => $roles,
            'organisations' => $organisationService->selectArray(false),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        $this->authorize('update', $user);
        $data = $request->validated();

        $user->update($data);

        if ($request->has('organisation_id')) {
            $organisationId = (int) $data['organisation_id'];
            $user->organisation_id = Organisation::whereKey($organisationId)->exists() ? $organisationId : null;
            $user->save();
        }

        // check for attributes which should only be changed by an admin
        if (isset($data['role']) && auth()->user()->role >= UserRole::Admin->value) {
            $user->role = $data['role'];
            $user->email = $data['email'];

            // update active state
            if ($request->has('active')) {
                $user->active = $data['active'] === 'true';
            }

            $user->save();
        }

        return redirect(route('users.index'));
    }
}

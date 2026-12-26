<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrganisationRequest;
use App\Models\Organisation;

class OrganisationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web', 'verified']);
    }

    public function index()
    {
        $this->authorize('viewAny', Organisation::class);

        $organisations = Organisation::withCount(['users', 'reservations', 'bookings'])
            ->when(request('name'), fn ($query, $name) => $query->where('name', 'LIKE', '%' . $name . '%'))
            ->orderBy('name')
            ->get();

        return view('organisations.index', ['organisations' => $organisations]);
    }

    public function store(OrganisationRequest $request)
    {
        $this->authorize('create', Organisation::class);

        Organisation::create($request->validated());

        return redirect(route('organisations.index'))->with('success', [__('organisation.created')]);
    }

    public function update(OrganisationRequest $request, Organisation $organisation)
    {
        $this->authorize('update', $organisation);

        $organisation->update($request->validated());

        return redirect(route('organisations.index'))->with('success', [__('organisation.updated')]);
    }

    public function toggleLock(Organisation $organisation)
    {
        $this->authorize('update', $organisation);

        $organisation->is_locked = !$organisation->is_locked;
        $organisation->save();

        return back()->with('success', [__($organisation->is_locked ? 'organisation.locked-success' : 'organisation.unlocked-success', ['name' => $organisation->name])]);
    }

    public function destroy(Organisation $organisation)
    {
        $this->authorize('delete', $organisation);

        // keep the history of reservations and bookings intact
        if ($organisation->reservations()->exists() || $organisation->bookings()->exists()) {
            return back()->withErrors([__('organisation.delete-has-rentals')]);
        }

        $organisation->users()->update(['organisation_id' => null]);
        $organisation->delete();

        return redirect(route('organisations.index'))->with('success', [__('organisation.deleted')]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationStoreRequest;
use App\Http\Requests\LocationUpdateRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        // withCount dodaje tickets_count bez učitavanja samih tiketa (jedan COUNT upit).
        $locations = Location::withCount('tickets')->orderBy('name')->get();

        return view('location.index', [
            'locations' => $locations,
        ]);
    }

    public function create(Request $request): View
    {
        return view('location.create');
    }

    public function store(LocationStoreRequest $request): RedirectResponse
    {
        $location = Location::create($request->validated());

        $request->session()->flash('location.id', $location->id);

        return redirect()->route('locations.index')->with('success', "Lokacija „{$location->name}” je dodata.");
    }

    public function show(Request $request, Location $location): View
    {
        $location->loadCount('tickets')->load(['tickets' => fn ($query) => $query->latest()->latest('id')->limit(10)]);

        return view('location.show', [
            'location' => $location,
        ]);
    }

    public function edit(Request $request, Location $location): View
    {
        return view('location.edit', [
            'location' => $location,
        ]);
    }

    public function update(LocationUpdateRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated());

        $request->session()->flash('location.id', $location->id);

        return redirect()->route('locations.index')->with('success', "Lokacija „{$location->name}” je izmenjena.");
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        // Tiketi pokazuju na ovaj zapis (strani ključ); brisanje bi ih ostavilo bez lokacije.
        if ($location->tickets()->exists()) {
            return redirect()
                ->route('locations.index')
                ->with('error', 'Ne može se obrisati – postoje tiketi na ovoj lokaciji.');
        }

        $location->delete();

        return redirect()->route('locations.index')->with('success', "Lokacija „{$location->name}” je obrisana.");
    }
}

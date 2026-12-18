<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Upravljanje korisnicima (samo admin, ruta je zaštićena sa can:admin).
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::withCount(['tickets', 'assignedTickets'])->orderBy('name')->get();

        return view('user.index', ['users' => $users]);
    }

    public function create(Request $request): View
    {
        return view('user.create');
    }

    public function store(UserStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // role nije u $fillable (da se ne bi mogla podmetnuti kroz masovnu dodelu),
        // pa se postavlja eksplicitno. Lozinku hešuje cast 'hashed' u modelu.
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $user->role = $data['role'];
        // Nalog koji pravi admin smatra se potvrđenim (nema samostalne registracije).
        $user->email_verified_at = now();
        $user->save();

        return redirect()->route('users.index')
            ->with('success', "Korisnik „{$user->name}” je dodat.");
    }

    public function edit(Request $request, User $user): View
    {
        return view('user.edit', ['user' => $user]);
    }

    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);
        $user->role = $data['role'];

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }

        $user->save();

        return redirect()->route('users.index')
            ->with('success', "Korisnik „{$user->name}” je izmenjen.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('users.index')
                ->with('error', 'Ne možete obrisati sopstveni nalog.');
        }

        // Tiketi i komentari imaju strani ključ na korisnika; brisanje bi ih
        // ostavilo bez autora (ili bi baza odbila upit), pa ga ne dozvoljavamo.
        if ($user->tickets()->exists() || $user->assignedTickets()->exists() || $user->comments()->exists()) {
            return redirect()->route('users.index')
                ->with('error', 'Ne može se obrisati – korisnik ima tikete ili komentare.');
        }

        // API tokeni su polimorfna veza bez stranog ključa, pa ih brišemo ručno.
        $user->tokens()->delete();
        $user->delete();

        return redirect()->route('users.index')
            ->with('success', "Korisnik „{$user->name}” je obrisan.");
    }
}

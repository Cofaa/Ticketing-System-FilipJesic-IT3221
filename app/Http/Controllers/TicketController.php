<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketStoreRequest;
use App\Http\Requests\TicketUpdateRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketTabs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $tabs = TicketTabs::for($user);
        $view = TicketTabs::resolve($tabs, $request->query('view'));
        $tab = $tabs[$view];

        // Broj tiketa na svakoj kartici (bedž), bez pretrage i filtera.
        $tabCounts = collect($tabs)->map(
            fn (array $definition) => Ticket::visibleTo($user)->where($definition['scope'])->count()
        );

        $search = trim((string) $request->query('q', ''));
        // Filter statusa važi samo za statuse koji postoje na izabranoj kartici.
        $status = in_array($request->query('status'), $tab['statuses'], true) ? $request->query('status') : null;
        $priority = array_key_exists((string) $request->query('priority'), Ticket::PRIORITIES) ? $request->query('priority') : null;

        $tickets = Ticket::visibleTo($user)
            // where(closure) stavlja uslove kartice u zagrade, pa se ne mešaju sa pretragom.
            ->where($tab['scope'])
            ->with('category')
            ->when($search !== '', function ($query) use ($search) {
                // "HD-012" ili "12" traži po broju, ostalo po naslovu.
                $number = ltrim(preg_replace('/^HD-/i', '', $search), '0');

                $query->where(function ($query) use ($search, $number) {
                    $query->where('title', 'like', "%{$search}%");

                    if ($number !== '' && ctype_digit($number)) {
                        $query->orWhere('id', (int) $number);
                    }
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($priority, fn ($query) => $query->where('priority', $priority))
            ->latest()
            ->latest('id')
            ->get();

        return view('ticket.index', [
            'tickets' => $tickets,
            'tabs' => $tabs,
            'tabCounts' => $tabCounts,
            'view' => $view,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'priority' => $priority,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('ticket.create', [
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            // Lista korisnika treba samo agentu (otvara tiket u ime korisnika);
            // ostalima je ne šaljemo, da se imena i email adrese ne bi otkrivale.
            'reporters' => $request->user()->isAgent()
                ? User::where('role', User::ROLE_USER)->orderBy('name')->get(['id', 'name', 'email'])
                : collect(),
        ]);
    }

    public function store(TicketStoreRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('attachment');

        if ($request->hasFile('attachment')) {
            // Privatni disk: fajl nije javno dostupan, služi se kroz attachment().
            $data['attachment_path'] = $request->file('attachment')->store('attachments');
        }

        $user = $request->user();

        if ($user->isAgent()) {
            // Agent otvara tiket u ime korisnika: prijavilac je izabrani korisnik
            // (proveren u TicketStoreRequest), a agent ga odmah preuzima.
            $ticket = Ticket::create([
                ...$data,
                'agent_id' => $user->id,
                'status' => 'in_progress',
            ]);

            $request->session()->flash('ticket.id', $ticket->id);

            return redirect()
                ->route('tickets.show', $ticket)
                ->with('success', "Tiket je otvoren za korisnika {$ticket->user->name} i dodeljen vama.");
        }

        $ticket = Ticket::create([
            ...$data,
            'user_id' => $user->id,
            'status' => 'open',
        ]);

        $request->session()->flash('ticket.id', $ticket->id);
        $request->session()->flash('ticket.created', true);

        return redirect()->route('tickets.show', $ticket);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['category', 'location', 'user', 'agent', 'comments.user']);

        return view('ticket.show', [
            'ticket' => $ticket,
            // Lista agenata treba samo onome ko sme da dodeljuje (admin).
            'agents' => Gate::allows('assign', $ticket)
                ? User::where('role', User::ROLE_AGENT)->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function attachment(Request $request, Ticket $ticket): StreamedResponse
    {
        Gate::authorize('view', $ticket);

        abort_unless($ticket->attachment_path && Storage::exists($ticket->attachment_path), 404);

        return Storage::response($ticket->attachment_path);
    }

    /**
     * UC2: admin dodeljuje tiket agentu.
     */
    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('assign', $ticket);

        $validated = $request->validate([
            // Mora postojati korisnik sa tim id-jem i to baš sa ulogom agent.
            'agent_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_AGENT)],
        ], [], ['agent_id' => 'agent']);

        $ticket->update([
            'agent_id' => $validated['agent_id'],
            'status' => 'in_progress',
        ]);

        $agentName = User::whereKey($validated['agent_id'])->value('name');

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Tiket je dodeljen agentu {$agentName}.");
    }

    /**
     * UC2: agent sam preuzima nedodeljen otvoren tiket.
     */
    public function claim(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('claim', $ticket);

        // Atomično: uslov i izmena su jedan UPDATE upit, pa od dva agenta
        // koji kliknu u isto vreme samo jedan može da "pobedi".
        $updated = Ticket::whereKey($ticket->id)
            ->whereNull('agent_id')
            ->where('status', 'open')
            ->update([
                'agent_id' => $request->user()->id,
                'status' => 'in_progress',
            ]);

        if ($updated === 0) {
            return redirect()
                ->route('tickets.show', $ticket)
                ->with('error', 'Tiket je u međuvremenu preuzeo drugi agent.');
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Preuzeli ste tiket. Status je sada „U obradi”.');
    }

    /**
     * UC3: dodeljeni agent (ili admin) označava tiket kao rešen.
     */
    public function resolve(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('resolve', $ticket);

        return $this->changeStatus($ticket, 'resolved', 'Tiket je označen kao rešen. Čeka se potvrda korisnika.');
    }

    /**
     * UC3: vlasnik potvrđuje rešenje i zatvara tiket.
     */
    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('close', $ticket);

        return $this->changeStatus($ticket, 'closed', 'Hvala na potvrdi. Tiket je zatvoren.');
    }

    /**
     * UC3: vlasnik javlja da problem nije rešen; tiket se vraća istom agentu.
     */
    /**
     * Agent ne može da reši tiket i vraća ga među nedodeljene, da bi ga
     * preuzeo drugi agent. Razlog se upisuje kao komentar.
     */
    public function release(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('release', $ticket);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['reason' => 'razlog']);

        if (! $ticket->canTransitionTo('open')) {
            return $this->transitionNotAllowed($ticket);
        }

        $released = DB::transaction(function () use ($request, $ticket, $validated) {
            // Atomično, kao kod preuzimanja: menja se samo ako je tiket i dalje
            // u obradi kod istog agenta (admin ga nije u međuvremenu predao drugom).
            $updated = Ticket::whereKey($ticket->id)
                ->where('status', 'in_progress')
                ->where('agent_id', $ticket->agent_id)
                ->update(['agent_id' => null, 'status' => 'open']);

            if ($updated === 0) {
                return false;
            }

            $ticket->comments()->create([
                'user_id' => $request->user()->id,
                'body' => 'Tiket je vraćen među nedodeljene. Razlog: '.$validated['reason'],
            ]);

            return true;
        });

        if (! $released) {
            return redirect()
                ->route('tickets.show', $ticket)
                ->with('error', 'Tiket je u međuvremenu promenjen. Osvežite stranu i pokušajte ponovo.');
        }

        return redirect()
            ->route('tickets.index', ['view' => 'unassigned'])
            ->with('success', "Tiket {$ticket->number} je vraćen među nedodeljene. Drugi agent ga sada može preuzeti.");
    }

    public function reopen(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('reopen', $ticket);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['reason' => 'razlog']);

        if (! $ticket->canTransitionTo('in_progress')) {
            return $this->transitionNotAllowed($ticket);
        }

        // Status i komentar sa razlogom idu zajedno: ili se upišu oba, ili nijedno.
        DB::transaction(function () use ($request, $ticket, $validated) {
            $ticket->update(['status' => 'in_progress']);

            $ticket->comments()->create([
                'user_id' => $request->user()->id,
                'body' => 'Nije rešeno, tiket je vraćen u obradu. Razlog: '.$validated['reason'],
            ]);
        });

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Tiket je vraćen u obradu. Agent će videti vaš razlog u komentarima.');
    }

    /**
     * Promena statusa uz proveru dijagrama stanja (Ticket::TRANSITIONS).
     */
    private function changeStatus(Ticket $ticket, string $status, string $message): RedirectResponse
    {
        if (! $ticket->canTransitionTo($status)) {
            return $this->transitionNotAllowed($ticket);
        }

        $ticket->update(['status' => $status]);

        return redirect()->route('tickets.show', $ticket)->with('success', $message);
    }

    private function transitionNotAllowed(Ticket $ticket): RedirectResponse
    {
        return redirect()
            ->route('tickets.show', $ticket)
            ->with('error', "Tiket sa statusom „{$ticket->status_label}” ne može da pređe u traženi status.");
    }

    public function edit(Request $request, Ticket $ticket): View
    {
        Gate::authorize('update', $ticket);

        return view('ticket.edit', [
            'ticket' => $ticket,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function update(TicketUpdateRequest $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        $ticket->update($request->validated());

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Izmene su sačuvane.');
    }

    public function destroy(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('delete', $ticket);

        // Komentari i tiket se brišu zajedno: ili sve, ili ništa (vidi Ticket::booted).
        DB::transaction(fn () => $ticket->delete());

        return redirect()
            ->route('tickets.index')
            ->with('success', "Tiket {$ticket->number} je obrisan.");
    }
}

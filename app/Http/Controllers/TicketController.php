<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketStoreRequest;
use App\Http\Requests\TicketUpdateRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $seesAll = $user->isAdmin() || $user->isAgent();

        // Korisnik vidi samo svoje tikete, agent i admin sve.
        $visible = Ticket::query()->when(! $seesAll, fn ($query) => $query->where('user_id', $user->id));

        $counts = (clone $visible)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $priority = $request->query('priority');

        $tickets = (clone $visible)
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
            ->when(array_key_exists((string) $status, Ticket::STATUSES), fn ($query) => $query->where('status', $status))
            ->when(array_key_exists((string) $priority, Ticket::PRIORITIES), fn ($query) => $query->where('priority', $priority))
            ->latest()
            ->latest('id')
            ->get();

        return view('ticket.index', [
            'tickets' => $tickets,
            'counts' => $counts,
            'total' => $counts->sum(),
            'seesAll' => $seesAll,
            'filters' => ['q' => $search, 'status' => $status, 'priority' => $priority],
        ]);
    }

    public function create(Request $request): View
    {
        return view('ticket.create', [
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function store(TicketStoreRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('attachment');

        if ($request->hasFile('attachment')) {
            // Privatni disk: fajl nije javno dostupan, služi se kroz attachment().
            $data['attachment_path'] = $request->file('attachment')->store('attachments');
        }

        $ticket = Ticket::create([
            ...$data,
            'user_id' => $request->user()->id,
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
        ]);
    }

    public function attachment(Request $request, Ticket $ticket): StreamedResponse
    {
        Gate::authorize('view', $ticket);

        abort_unless($ticket->attachment_path && Storage::exists($ticket->attachment_path), 404);

        return Storage::response($ticket->attachment_path);
    }

    public function edit(Request $request, Ticket $ticket): View
    {
        Gate::authorize('update', $ticket);

        return view('ticket.edit', [
            'ticket' => $ticket,
        ]);
    }

    public function update(TicketUpdateRequest $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        $ticket->update($request->validated());

        $request->session()->flash('ticket.id', $ticket->id);

        return redirect()->route('tickets.index');
    }

    public function destroy(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('delete', $ticket);

        $ticket->delete();

        return redirect()->route('tickets.index');
    }
}

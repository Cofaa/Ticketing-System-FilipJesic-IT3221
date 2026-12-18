<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TicketStoreRequest;
use App\Http\Requests\Api\TicketUpdateRequest;
use App\Http\Resources\Api\TicketCollection;
use App\Http\Resources\Api\TicketResource;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    /**
     * Relacije koje TicketResource prikazuje (naziv kategorije, lokacije...).
     */
    private const RELATIONS = ['category', 'location', 'user', 'agent'];

    public function index(Request $request): TicketCollection
    {
        // Isto pravilo kao na webu (scope visibleTo): korisnik vidi samo svoje tikete, agent i admin sve.
        $tickets = Ticket::visibleTo($request->user())
            ->with(self::RELATIONS)
            ->latest()
            ->latest('id')
            ->get();

        return new TicketCollection($tickets);
    }

    public function store(TicketStoreRequest $request): JsonResponse
    {
        $ticket = Ticket::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'status' => 'open',
        ]);

        return (new TicketResource($ticket->load(self::RELATIONS)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Ticket $ticket): TicketResource
    {
        Gate::authorize('view', $ticket);

        return new TicketResource($ticket->load([...self::RELATIONS, 'comments']));
    }

    public function update(TicketUpdateRequest $request, Ticket $ticket): TicketResource
    {
        Gate::authorize('update', $ticket);

        $ticket->update($request->validated());

        return new TicketResource($ticket->load(self::RELATIONS));
    }

    public function destroy(Request $request, Ticket $ticket): Response
    {
        Gate::authorize('delete', $ticket);

        // Komentari i tiket se brišu zajedno: ili sve, ili ništa (vidi Ticket::booted).
        DB::transaction(fn () => $ticket->delete());

        return response()->noContent();
    }
}

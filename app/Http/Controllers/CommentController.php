<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentStoreRequest;
use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(CommentStoreRequest $request): RedirectResponse
    {
        $ticket = Ticket::findOrFail($request->validated('ticket_id'));

        // Komentarisati može samo onaj ko sme da vidi tiket.
        Gate::authorize('view', $ticket);

        $comment = Comment::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        $request->session()->flash('comment.id', $comment->id);

        return redirect()->route('tickets.show', $comment->ticket_id);
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return redirect()
            ->route('tickets.show', $comment->ticket_id)
            ->with('success', 'Komentar je obrisan.');
    }
}

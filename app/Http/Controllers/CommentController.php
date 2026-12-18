<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentStoreRequest;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(CommentStoreRequest $request): RedirectResponse
    {
        $comment = Comment::create($request->validated());

        $request->session()->flash('comment.id', $comment->id);

        return redirect()->route('tickets.show', $comment->ticket_id);
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $comment->delete();

        return redirect()->route('tickets.show', $comment->ticket_id);
    }
}

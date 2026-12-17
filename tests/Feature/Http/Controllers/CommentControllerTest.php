<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\CommentController;
use App\Http\Requests\CommentStoreRequest;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use JMac\Testing\Traits\AdditionalAssertions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * @see CommentController
 */
final class CommentControllerTest extends TestCase
{
    use AdditionalAssertions, RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    #[Test]
    public function store_uses_form_request_validation(): void
    {
        $this->assertActionUsesFormRequest(
            CommentController::class,
            'store',
            CommentStoreRequest::class
        );
    }

    #[Test]
    public function store_saves_and_redirects(): void
    {
        $body = fake()->text();
        $ticket = Ticket::factory()->create();
        $user = User::factory()->create();

        $response = $this->post(route('comments.store'), [
            'body' => $body,
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
        ]);

        $comments = Comment::query()
            ->where('body', $body)
            ->where('ticket_id', $ticket->id)
            ->where('user_id', $user->id)
            ->get();
        $this->assertCount(1, $comments);
        $comment = $comments->first();

        $response->assertRedirect(route('tickets.show', $comment->ticket_id));
        $response->assertSessionHas('comment.id', $comment->id);
    }

    #[Test]
    public function destroy_deletes_and_redirects(): void
    {
        $comment = Comment::factory()->create();

        $response = $this->delete(route('comments.destroy', $comment));

        $response->assertRedirect(route('tickets.show', $comment->ticket_id));

        $this->assertModelMissing($comment);
    }
}

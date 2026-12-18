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

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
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
        $ticket = Ticket::factory()->for($this->user)->create();

        $response = $this->post(route('comments.store'), [
            'body' => $body,
            'ticket_id' => $ticket->id,
        ]);

        // Autor komentara je uvek prijavljeni korisnik.
        $comments = Comment::query()
            ->where('body', $body)
            ->where('ticket_id', $ticket->id)
            ->where('user_id', $this->user->id)
            ->get();
        $this->assertCount(1, $comments);
        $comment = $comments->first();

        $response->assertRedirect(route('tickets.show', $comment->ticket_id));
        $response->assertSessionHas('comment.id', $comment->id);
    }

    #[Test]
    public function store_is_forbidden_on_other_users_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        $this->post(route('comments.store'), [
            'body' => 'Tuđi tiket',
            'ticket_id' => $ticket->id,
        ])->assertForbidden();

        $this->assertDatabaseCount('comments', 0);
    }

    #[Test]
    public function destroy_deletes_and_redirects(): void
    {
        $comment = Comment::factory()->for($this->user)->create();

        $response = $this->delete(route('comments.destroy', $comment));

        $response->assertRedirect(route('tickets.show', $comment->ticket_id));

        $this->assertModelMissing($comment);
    }

    #[Test]
    public function destroy_is_forbidden_for_other_users_comment(): void
    {
        $comment = Comment::factory()->create();

        $this->delete(route('comments.destroy', $comment))->assertForbidden();
        $this->assertModelExists($comment);
    }

    #[Test]
    public function admin_can_delete_any_comment(): void
    {
        $comment = Comment::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('tickets.show', $comment->ticket_id));
        $this->assertModelMissing($comment);
    }
}

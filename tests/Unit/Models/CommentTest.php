<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Tests\Unit\Models;

use Aristonis\LaravelSupportTickets\Models\Comment;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Aristonis\LaravelSupportTickets\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Tests for Comment model.
 */
class CommentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that a comment can be created.
     */
    public function test_comment_can_be_created(): void
    {
        $ticket = Ticket::factory()->create();
        $comment = Comment::factory()->create([
            'ticket_id' => $ticket->id,
            'content' => 'This is a test comment',
        ]);

        $this->assertEquals('This is a test comment', $comment->content);
        $this->assertEquals($ticket->id, $comment->ticket_id);
    }

    /**
     * Test comment internal/public helpers.
     */
    public function test_comment_internal_public_helpers(): void
    {
        $internalComment = Comment::factory()->internal()->create();
        $publicComment = Comment::factory()->public()->create();

        $this->assertTrue($internalComment->isInternal());
        $this->assertFalse($internalComment->isPublic());

        $this->assertFalse($publicComment->isInternal());
        $this->assertTrue($publicComment->isPublic());
    }

    /**
     * Test comment edited helper.
     */
    public function test_comment_edited_helper(): void
    {
        $comment = Comment::factory()->create(['is_edited' => false]);
        $editedComment = Comment::factory()->edited()->create();

        $this->assertFalse($comment->isEdited());
        $this->assertTrue($editedComment->isEdited());
    }

    /**
     * Test comment can be marked as edited.
     */
    public function test_comment_can_be_marked_as_edited(): void
    {
        $comment = Comment::factory()->create(['is_edited' => false]);

        $comment->markAsEdited();

        $this->assertTrue($comment->is_edited);
    }

    /**
     * Test comment ticket relationship.
     */
    public function test_comment_has_ticket_relationship(): void
    {
        $ticket = Ticket::factory()->create();
        $comment = Comment::factory()->create(['ticket_id' => $ticket->id]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $comment->ticket());
        $this->assertEquals($ticket->id, $comment->ticket->id);
    }

    /**
     * Test comment attachments relationship.
     */
    public function test_comment_has_attachments_relationship(): void
    {
        $comment = Comment::factory()->create();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\MorphMany::class, $comment->attachments());
    }

    /**
     * Test scope internal comments.
     */
    public function test_scope_internal(): void
    {
        Comment::factory()->internal()->count(3)->create();
        Comment::factory()->public()->count(2)->create();

        $internalComments = Comment::internal()->get();

        $this->assertCount(3, $internalComments);
        $internalComments->each(fn ($c) => $this->assertTrue($c->is_internal));
    }

    /**
     * Test scope public comments.
     */
    public function test_scope_public(): void
    {
        Comment::factory()->internal()->count(2)->create();
        Comment::factory()->public()->count(3)->create();

        $publicComments = Comment::public()->get();

        $this->assertCount(3, $publicComments);
        $publicComments->each(fn ($c) => $this->assertFalse($c->is_internal));
    }

    /**
     * Test scope for ticket.
     */
    public function test_scope_for_ticket(): void
    {
        $ticket1 = Ticket::factory()->create();
        $ticket2 = Ticket::factory()->create();

        Comment::factory()->count(3)->create(['ticket_id' => $ticket1->id]);
        Comment::factory()->count(2)->create(['ticket_id' => $ticket2->id]);

        $ticket1Comments = Comment::forTicket($ticket1->id)->get();

        $this->assertCount(3, $ticket1Comments);
        $ticket1Comments->each(fn ($c) => $this->assertEquals($ticket1->id, $c->ticket_id));
    }
}

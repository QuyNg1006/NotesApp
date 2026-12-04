<?php
namespace App\Events;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class NoteChanged implements ShouldBroadcastNow
{
    public function __construct(private array $recipients, private int $noteId, private string $kind) {}
    public function broadcastOn(): array { return array_map(fn ($id) => new PrivateChannel('notes.user.'.$id), $this->recipients); }
    public function broadcastAs(): string { return 'note.changed'; }
    public function broadcastWith(): array { return ['id'=>$this->noteId, 'kind'=>$this->kind]; }
}

<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Conversation;
use App\Models\Message;
use App\Events\MessageSent;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;

class FactoryChat extends Component
{
    public Conversation $conversation;
    public string $newMessage = '';

    public function mount(Conversation $conversation)
    {
        $this->authorizeConversation($conversation);
        $this->conversation = $conversation;
    }

    #[On('echo-private:conversation.{conversation.id},MessageSent')]
    public function refreshMessages()
    {
        // Livewire automatically re-renders the component when receiving this event.
    }

    public function sendMessage()
    {
        $this->authorizeConversation($this->conversation);

        $this->validate([
            'newMessage' => 'required|string|max:5000',
        ]);

        if (trim($this->newMessage) === '') {
            return;
        }

        $message = Message::create([
            'conversation_id' => $this->conversation->id,
            'sender_id' => Auth::id(), // Factory User
            'type' => 'user',
            'content_original' => $this->newMessage,
            'source_language' => 'EN',
        ]);

        broadcast(new MessageSent($message));

        if ($this->conversation->status !== 'resolved') {
            $this->conversation->update(['status' => 'resolved']);
        }
        
        $this->newMessage = '';
    }

    protected function authorizeConversation(Conversation $conversation): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $isAdmin = $user->hasRole(['super_admin', 'admin']);
        $isFactoryOwner = $user->factory && (int) $user->factory->id === (int) $conversation->factory_id;
        $isParticipant = $conversation->participants()->where('user_id', $user->id)->exists();

        if (!$isAdmin && !$isFactoryOwner && !$isParticipant) {
            abort(403);
        }
    }

    public function render()
    {
        return view('livewire.factory-chat', [
            'messages' => $this->conversation->messages()->oldest()->get(),
        ]);
    }
}

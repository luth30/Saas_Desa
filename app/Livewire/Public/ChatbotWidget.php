<?php

namespace App\Livewire\Public;

use App\Services\ChatbotService;
use Livewire\Component;

class ChatbotWidget extends Component
{
    public string $message = '';

    /** @var array<int, array{type: string, text: string, confidence: float|null}> */
    public array $messages = [];

    public function sendMessage(): void
    {
        $trimmed = trim($this->message);

        if ($trimmed === '' || mb_strlen($trimmed) > 500) {
            return;
        }

        // Add user message to history
        $this->messages[] = [
            'type' => 'user',
            'text' => $trimmed,
            'confidence' => null,
        ];

        // Process through ChatbotService
        $tenant = currentTenant();

        if ($tenant === null) {
            $this->messages[] = [
                'type' => 'bot',
                'text' => 'Maaf, terjadi kesalahan. Silakan coba lagi.',
                'confidence' => null,
            ];
            $this->message = '';

            return;
        }

        $chatbotService = app(ChatbotService::class);
        $response = $chatbotService->processMessage($tenant, $trimmed);

        $this->messages[] = [
            'type' => 'bot',
            'text' => $response->answer,
            'confidence' => $response->confidence,
        ];

        $this->message = '';

        $this->dispatch('chatbot-message-sent');
    }

    public function render()
    {
        return view('livewire.public.chatbot-widget');
    }
}

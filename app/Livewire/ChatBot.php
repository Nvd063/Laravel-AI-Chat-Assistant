<?php

namespace App\Livewire;


use App\Ai\Agents\ChatAgent;
use GuzzleHttp\Client;
use Livewire\Component;

class ChatBot extends Component
{
    public string $input = '';
    public bool $thinking = false;
    public array $messages = [];
    public ?string $conversationId = null;

    public function sendMessage()
    {
        $userMessage = trim($this->input);

        if (empty($userMessage)) {
            return;
        }

        // Add user message
        $this->messages[] = [
            'role' => 'user',
            'content' => $userMessage,
        ];

        $this->input = '';
        $this->thinking = true;

        // AI response ko trigger karo
        $this->dispatch('message-added');

        // IMPORTANT: direct call
        $this->getAiResponse();
    }

    public function getAiResponse()
    {
        $lastUserMessage = collect($this->messages)
            ->where('role', 'user')
            ->last();

        if (!$lastUserMessage) {
            $this->thinking = false;
            return;
        }

        try {
            if (!auth()->check()) {
                throw new \Exception("User not authenticated");
            }

            // ✅ SSL disabled client
            $httpClient = new Client([
                'verify' => false,
            ]);

            // ✅ IMPORTANT: client inject karo agent me
            $agent = new ChatAgent();

            if (is_null($this->conversationId)) {
                $response = $agent
                    ->forUser(auth()->user())
                    ->prompt($lastUserMessage['content']);

                $this->conversationId = $response->conversationId();
            } else {
                $response = $agent
                    ->continue($this->conversationId, as: auth()->user())
                    ->prompt($lastUserMessage['content']);
            }

            $this->messages[] = [
                'role' => 'assistant',
                'content' => $response->text() ?? 'No response from AI',
            ];

        } catch (\Throwable $e) {
            $this->messages[] = [
                'role' => 'assistant',
                'content' => "Error: " . $e->getMessage(),
            ];
        }

        $this->thinking = false;
        $this->dispatch('message-added');
    }

    public function render()
    {
        return view('livewire.chat-bot');
    }
}
<?php

namespace App\Livewire\Settings;

use App\Models\MessageLog;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class MessageLogs extends Component
{
    use WithPagination;

    #[Url]
    public string $channel = '';

    #[Url]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('settings.manage');
    }

    public function updating($name): void
    {
        if (in_array($name, ['channel', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $logs = MessageLog::query()
            ->when($this->channel, fn ($q) => $q->where('channel', $this->channel))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->latest()
            ->paginate(25);

        $stats = [
            'sms' => MessageLog::where('channel', 'sms')->count(),
            'email' => MessageLog::where('channel', 'email')->count(),
            'sent' => MessageLog::where('status', 'sent')->count(),
            'failed' => MessageLog::where('status', 'failed')->count(),
        ];

        return view('livewire.settings.message-logs', compact('logs', 'stats'))
            ->layout('components.layouts.app', ['title' => 'Message Log']);
    }
}

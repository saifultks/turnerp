<?php

namespace App\Livewire\B2b;

use App\Enums\FollowUpOutcome;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Followups extends Component
{
    use WithPagination;

    #[Url]
    public string $queue = 'today';

    #[Url(as: 'q')]
    public string $search = '';

    public int $perPage = 15;

    // Log modal
    public bool $showModal = false;

    public ?int $orderId = null;

    public string $outcome = '';

    public string $call_note = '';

    public string $customer_response = '';

    public ?string $next_follow_up_at = null;

    public function mount(): void
    {
        $this->authorize('b2b.view');
    }

    public function setQueue(string $queue): void
    {
        $this->queue = $queue;
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /** B2B orders only. */
    private function base(): Builder
    {
        return Order::query()->whereNotNull('b2b_client_id');
    }

    private function applyQueue(Builder $q, string $queue): Builder
    {
        return match ($queue) {
            'today' => $q->whereDate('next_follow_up_at', Carbon::today()),
            'upcoming' => $q->whereDate('next_follow_up_at', '>', Carbon::today()),
            'no_response' => $q->where('followup_state', FollowUpOutcome::NoResponse->value),
            'not_interested' => $q->where('followup_state', FollowUpOutcome::NotInterested->value),
            default => $q,
        };
    }

    public function counts(): array
    {
        return [
            'today' => $this->applyQueue($this->base(), 'today')->count(),
            'upcoming' => $this->applyQueue($this->base(), 'upcoming')->count(),
            'no_response' => $this->applyQueue($this->base(), 'no_response')->count(),
            'not_interested' => $this->applyQueue($this->base(), 'not_interested')->count(),
        ];
    }

    public function openModal(int $orderId): void
    {
        $this->authorize('b2b.manage');
        $this->reset(['outcome', 'call_note', 'customer_response', 'next_follow_up_at']);
        $this->orderId = $orderId;
        $this->showModal = true;
    }

    public function logFollowUp(): void
    {
        $this->authorize('b2b.manage');
        $this->validate([
            'outcome' => 'required|string',
            'call_note' => 'nullable|string',
            'customer_response' => 'nullable|string',
            'next_follow_up_at' => 'nullable|date',
        ]);

        $order = $this->base()->findOrFail($this->orderId);

        $order->followUps()->create([
            'user_id' => auth()->id(),
            'outcome' => $this->outcome,
            'call_note' => $this->call_note ?: null,
            'customer_response' => $this->customer_response ?: null,
            'next_follow_up_at' => $this->next_follow_up_at ?: null,
        ]);

        // Only "No Response" / "Not Interested" persist as a queue-driving disposition.
        $state = in_array($this->outcome, [FollowUpOutcome::NoResponse->value, FollowUpOutcome::NotInterested->value], true)
            ? $this->outcome : null;

        $order->update([
            'last_contacted_at' => now(),
            'next_follow_up_at' => $this->next_follow_up_at ?: null,
            'followup_state' => $state,
        ]);

        $this->showModal = false;
        session()->flash('saved', "Follow-up logged for {$order->order_number}.");
    }

    public function render()
    {
        $orders = $this->applyQueue($this->base(), $this->queue)
            ->with(['b2bClient', 'latestFollowUp'])
            ->when($this->search, fn ($q) => $q->where('order_number', 'like', "%{$this->search}%")
                ->orWhereHas('b2bClient', fn ($c) => $c->where('company_name', 'like', "%{$this->search}%")))
            ->orderByRaw('next_follow_up_at is null, next_follow_up_at asc')
            ->paginate($this->perPage);

        return view('livewire.b2b.followups', [
            'orders' => $orders,
            'counts' => $this->counts(),
            'outcomes' => FollowUpOutcome::options(),
        ])->layout('components.layouts.app', ['title' => 'B2B Follow-up']);
    }
}

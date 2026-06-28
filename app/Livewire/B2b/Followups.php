<?php

namespace App\Livewire\B2b;

use App\Enums\FollowUpOutcome;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Followups extends Component
{
    use WithPagination;

    #[Url]
    public string $queue = 'fu1';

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

    /**
     * Stages are driven by how many follow-ups have been logged, so logging one
     * automatically advances the order to the next stage (0 → FU1, 1 → FU2,
     * 2 → FU3, 3+ → Completed).
     */
    private function applyQueue(Builder $q, string $queue): Builder
    {
        return match ($queue) {
            'fu1' => $q->doesntHave('followUps'),
            'fu2' => $q->has('followUps', '=', 1),
            'fu3' => $q->has('followUps', '=', 2),
            'completed' => $q->has('followUps', '>=', 3),
            default => $q,
        };
    }

    public function counts(): array
    {
        return [
            'fu1' => $this->applyQueue($this->base(), 'fu1')->count(),
            'fu2' => $this->applyQueue($this->base(), 'fu2')->count(),
            'fu3' => $this->applyQueue($this->base(), 'fu3')->count(),
            'completed' => $this->applyQueue($this->base(), 'completed')->count(),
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
            ->withCount('followUps')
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

<?php

namespace App\Livewire\Marketing;

use App\Enums\CampaignChannel;
use App\Enums\MarketingSegment;
use App\Models\MarketingCampaign;
use App\Services\AudienceResolver;
use App\Services\Messaging\Messenger;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Campaigns extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $channelFilter = '';

    // Create modal
    public bool $showModal = false;

    public string $name = '';

    public string $channel = 'email';

    public string $segment = 'all_customers';

    public string $audienceType = 'b2c';

    public string $message = '';

    public ?string $scheduleAt = null;

    public function mount(): void
    {
        $this->authorize('marketing.view');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'channelFilter'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->authorize('marketing.manage');
        $this->reset(['name', 'message', 'scheduleAt']);
        $this->channel = 'email';
        $this->segment = 'all_customers';
        $this->audienceType = 'b2c';
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function save(AudienceResolver $resolver): void
    {
        $this->authorize('marketing.manage');
        $data = $this->validate([
            'name' => 'required|string|max:255',
            'channel' => 'required|string',
            'segment' => 'required|string',
            'audienceType' => 'required|in:b2c,b2b',
            'message' => 'required|string',
            'scheduleAt' => 'nullable|date|after:now',
        ]);

        MarketingCampaign::create([
            'name' => $data['name'], 'channel' => $data['channel'], 'segment' => $data['segment'],
            'audience_type' => $data['audienceType'], 'message' => $data['message'],
            'status' => $this->scheduleAt ? 'scheduled' : 'draft',
            'recipients' => $resolver->count(MarketingSegment::from($this->segment)),
            'scheduled_at' => $this->scheduleAt, 'user_id' => auth()->id(),
        ]);

        $this->showModal = false;
        session()->flash('saved', 'Campaign created.');
    }

    /** Safety cap for synchronous bulk sends in a web request. */
    private const SEND_CAP = 200;

    public function send(int $id, AudienceResolver $resolver, Messenger $messenger): void
    {
        $this->authorize('marketing.manage');
        $c = MarketingCampaign::findOrFail($id);

        $channel = $c->channel instanceof CampaignChannel ? $c->channel->value : (string) $c->channel;
        $recipients = $resolver->resolve($c->segment);
        $count = $recipients->count();

        $liveSms = $channel === 'sms' && $messenger->smsEnabled();
        $liveEmail = $channel === 'email' && $messenger->emailEnabled();

        // Real send when the matching gateway is connected; otherwise simulate.
        if ($liveSms || $liveEmail) {
            $delivered = 0;
            $sent = 0;
            foreach ($recipients as $r) {
                if ($sent >= self::SEND_CAP) {
                    break;
                }
                $log = null;
                if ($liveSms && ! empty($r['phone'])) {
                    $log = $messenger->sms($r['phone'], (string) $c->message, ['campaign_id' => $c->id]);
                } elseif ($liveEmail && ! empty($r['email'])) {
                    $log = $messenger->email($r['email'], $c->name, nl2br(e((string) $c->message)), ['campaign_id' => $c->id]);
                }
                if ($log) {
                    $sent++;
                    $delivered += $log->isSent() ? 1 : 0;
                }
            }
            $c->update([
                'status' => 'sent', 'recipients' => $count, 'delivered' => $delivered,
                'opened' => 0, 'clicked' => 0, 'conversions' => 0, 'sent_at' => now(),
            ]);
            $note = $count > self::SEND_CAP ? ' (first '.self::SEND_CAP.' this run — queue a worker for larger blasts)' : '';
            session()->flash('saved', "Campaign sent: {$delivered} delivered of {$sent} attempted{$note}.");

            return;
        }

        // No gateway connected → simulated metrics (connect Email/SMS under Settings → Integrations to send for real).
        $count = max($c->recipients, $count);
        $delivered = (int) round($count * 0.97);
        $opened = (int) round($delivered * (mt_rand(28, 45) / 100));
        $clicked = (int) round($opened * (mt_rand(20, 35) / 100));
        $c->update([
            'status' => 'sent', 'recipients' => $count, 'delivered' => $delivered,
            'opened' => $opened, 'clicked' => $clicked, 'conversions' => (int) round($clicked * 0.22), 'sent_at' => now(),
        ]);
        session()->flash('saved', "Campaign sent to {$count} recipients (simulated — connect a gateway under Settings → Integrations to send live).");
    }

    public function delete(int $id): void
    {
        $this->authorize('marketing.manage');
        MarketingCampaign::findOrFail($id)->delete();
        session()->flash('saved', 'Campaign deleted.');
    }

    public function render()
    {
        $campaigns = MarketingCampaign::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->channelFilter, fn ($q) => $q->where('channel', $this->channelFilter))
            ->latest('id')->paginate(15);

        return view('livewire.marketing.campaigns', [
            'campaigns' => $campaigns,
            'channels' => CampaignChannel::options(),
            'segments' => MarketingSegment::options(),
        ])->layout('components.layouts.app', ['title' => 'Campaigns']);
    }
}

<?php

namespace App\Livewire\Marketing;

use App\Enums\CampaignChannel;
use App\Enums\MarketingSegment;
use App\Models\B2bClient;
use App\Models\Customer;
use App\Models\MarketingCampaign;
use App\Models\MarketingContact;
use App\Services\AudienceResolver;
use Livewire\Component;
use Livewire\WithPagination;

class Overview extends Component
{
    use WithPagination;

    public int $rangeDays = 7;

    public string $tab = 'recent';

    // Create campaign modal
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
        if (in_array($name, ['tab'], true)) {
            $this->resetPage();
        }
    }

    private function delta(float $cur, float $prev): ?float
    {
        return $prev > 0 ? round(($cur - $prev) / $prev * 100, 1) : null;
    }

    public function kpis(): array
    {
        $now = now();
        $w1 = [$now->copy()->subDays(7), $now];
        $w0 = [$now->copy()->subDays(14), $now->copy()->subDays(7)];

        $contactsBy = fn ($type, $win) => MarketingContact::when($type, fn ($q) => $q->where('type', $type))->whereBetween('created_at', $win)->count();
        $campIn = fn ($col, $win) => (int) MarketingCampaign::where('status', 'sent')->whereBetween('sent_at', $win)->sum($col);
        $campCount = fn ($win) => MarketingCampaign::where('status', 'sent')->whereBetween('sent_at', $win)->count();

        return [
            'contacts' => MarketingContact::count(),
            'contacts_delta' => $this->delta($contactsBy(null, $w1), $contactsBy(null, $w0)),
            'b2c' => MarketingContact::where('type', 'b2c')->count(),
            'b2c_delta' => $this->delta($contactsBy('b2c', $w1), $contactsBy('b2c', $w0)),
            'b2b' => MarketingContact::where('type', 'b2b')->count(),
            'b2b_delta' => $this->delta($contactsBy('b2b', $w1), $contactsBy('b2b', $w0)),
            'sent' => MarketingCampaign::where('status', 'sent')->count(),
            'sent_delta' => $this->delta($campCount($w1), $campCount($w0)),
            'reach' => (int) MarketingCampaign::where('status', 'sent')->sum('recipients'),
            'reach_delta' => $this->delta($campIn('recipients', $w1), $campIn('recipients', $w0)),
            'conversions' => (int) MarketingCampaign::where('status', 'sent')->sum('conversions'),
            'conversions_delta' => $this->delta($campIn('conversions', $w1), $campIn('conversions', $w0)),
        ];
    }

    public function performanceChart(): array
    {
        $w = 700;
        $h = 260;
        $pad = 30;
        $days = $this->rangeDays;
        $start = now()->subDays($days - 1)->startOfDay();

        $rows = MarketingCampaign::where('status', 'sent')
            ->whereBetween('sent_at', [$start, now()])
            ->selectRaw('DATE(sent_at) d, SUM(recipients) sent, SUM(delivered) delivered, SUM(opened) opened, SUM(clicked) clicked')
            ->groupBy('d')->get()->keyBy('d');

        $series = ['sent' => [], 'delivered' => [], 'opened' => [], 'clicked' => []];
        $labels = [];
        for ($i = 0; $i < $days; $i++) {
            $date = (clone $start)->addDays($i);
            $key = $date->toDateString();
            $labels[] = $date->format('M j');
            foreach ($series as $k => $_) {
                $series[$k][] = (float) ($rows[$key]->$k ?? 0);
            }
        }

        $max = max(1, max(array_merge(...array_values($series))));
        $n = max(1, $days - 1);
        $pts = fn ($s) => collect($s)->map(fn ($v, $i) => round($pad + $i / $n * ($w - 2 * $pad), 1).','.round($h - 24 - $v / $max * ($h - 48), 1))->implode(' ');

        return [
            'w' => $w, 'h' => $h, 'labels' => $labels, 'max' => $max,
            'sent' => $pts($series['sent']), 'delivered' => $pts($series['delivered']),
            'opened' => $pts($series['opened']), 'clicked' => $pts($series['clicked']),
        ];
    }

    public function channelDonut(): array
    {
        $counts = MarketingCampaign::selectRaw('channel, count(*) c')->groupBy('channel')->pluck('c', 'channel');
        $total = max(1, (int) $counts->sum());
        $c = 2 * M_PI * 54;
        $prev = 0;
        $slices = [];
        foreach (CampaignChannel::cases() as $ch) {
            $val = (int) ($counts[$ch->value] ?? 0);
            if ($val === 0) {
                continue;
            }
            $seg = $val / $total * $c;
            $slices[] = [
                'label' => $ch->label(), 'value' => $val, 'color' => $ch->hex(),
                'pct' => round($val / $total * 100, 1),
                'dash' => round($seg, 2), 'gap' => round($c - $seg, 2), 'offset' => round(-$prev, 2),
            ];
            $prev += $seg;
        }

        return ['slices' => $slices, 'total' => (int) $counts->sum()];
    }

    public function audienceSummary(): array
    {
        $total = MarketingContact::count();
        $b2c = MarketingContact::where('type', 'b2c')->count();
        $b2b = MarketingContact::where('type', 'b2b')->count();

        return [
            'total' => $total,
            'b2c' => $b2c, 'b2c_pct' => $total ? round($b2c / $total * 100, 1) : 0,
            'b2b' => $b2b, 'b2b_pct' => $total ? round($b2b / $total * 100, 1) : 0,
            'new_week' => MarketingContact::where('created_at', '>=', now()->subDays(7))->count(),
            'unsubscribed' => MarketingContact::where('subscribed', false)->count(),
        ];
    }

    // ---- Actions ----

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

    public function createWith(string $channel): void
    {
        $this->create();
        $this->channel = $channel;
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

        $recipients = $resolver->count(MarketingSegment::from($this->segment));

        MarketingCampaign::create([
            'name' => $data['name'],
            'channel' => $data['channel'],
            'segment' => $data['segment'],
            'audience_type' => $data['audienceType'],
            'message' => $data['message'],
            'status' => $this->scheduleAt ? 'scheduled' : 'draft',
            'recipients' => $recipients,
            'scheduled_at' => $this->scheduleAt,
            'user_id' => auth()->id(),
        ]);

        $this->showModal = false;
        session()->flash('saved', $this->scheduleAt ? 'Campaign scheduled.' : 'Campaign saved as draft.');
    }

    public function send(int $id, AudienceResolver $resolver): void
    {
        $this->authorize('marketing.manage');
        $campaign = MarketingCampaign::findOrFail($id);
        $count = max($campaign->recipients, $resolver->count($campaign->segment));

        // Simulated delivery metrics until a real SMS/Email provider is connected.
        $delivered = (int) round($count * 0.97);
        $opened = (int) round($delivered * (mt_rand(28, 45) / 100));
        $clicked = (int) round($opened * (mt_rand(20, 35) / 100));
        $conversions = (int) round($clicked * (mt_rand(15, 30) / 100));

        $campaign->update([
            'status' => 'sent', 'recipients' => $count, 'delivered' => $delivered,
            'opened' => $opened, 'clicked' => $clicked, 'conversions' => $conversions, 'sent_at' => now(),
        ]);

        session()->flash('saved', "Campaign sent to {$count} recipients. (Connect a provider in Settings → Integrations for real delivery.)");
    }

    public function delete(int $id): void
    {
        $this->authorize('marketing.manage');
        MarketingCampaign::findOrFail($id)->delete();
        session()->flash('saved', 'Campaign deleted.');
    }

    public function importFromCustomers(): void
    {
        $this->authorize('marketing.manage');
        $existing = MarketingContact::pluck('phone')->filter()->flip();
        $added = 0;

        foreach (Customer::get(['name', 'phone', 'email']) as $c) {
            if ($c->phone && $existing->has($c->phone)) {
                continue;
            }
            MarketingContact::create(['name' => $c->name, 'phone' => $c->phone, 'email' => $c->email, 'type' => 'b2c', 'source' => 'customers']);
            $added++;
        }
        foreach (B2bClient::get(['company_name', 'phone', 'email']) as $c) {
            if ($c->phone && $existing->has($c->phone)) {
                continue;
            }
            MarketingContact::create(['name' => $c->company_name, 'phone' => $c->phone, 'email' => $c->email, 'type' => 'b2b', 'source' => 'b2b_clients']);
            $added++;
        }

        session()->flash('saved', "{$added} contacts imported from customers & B2B clients.");
    }

    public function render()
    {
        $query = MarketingCampaign::query()->latest('id');
        $campaigns = match ($this->tab) {
            'scheduled' => (clone $query)->where('status', 'scheduled')->paginate(10),
            'drafts' => (clone $query)->where('status', 'draft')->paginate(10),
            default => (clone $query)->where('status', 'sent')->paginate(10),
        };

        $top = MarketingCampaign::where('status', 'sent')->orderByDesc('opened')->first();

        return view('livewire.marketing.overview', [
            'kpis' => $this->kpis(),
            'chart' => $this->performanceChart(),
            'donut' => $this->channelDonut(),
            'audience' => $this->audienceSummary(),
            'top' => $top,
            'campaigns' => $campaigns,
            'channels' => CampaignChannel::options(),
            'segments' => MarketingSegment::options(),
        ])->layout('components.layouts.app', ['title' => 'Marketing']);
    }
}

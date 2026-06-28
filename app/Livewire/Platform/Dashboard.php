<?php

namespace App\Livewire\Platform;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\User;
use Livewire\Component;

class Dashboard extends Component
{
    /** Latest, in-period subscription per company. */
    private function activeSubscriptions()
    {
        $latestIds = Subscription::selectRaw('MAX(id) as id')->groupBy('company_id')->pluck('id');

        return Subscription::with('plan')->whereIn('id', $latestIds)->get()->filter->isActive();
    }

    /** Build SVG donut slices (r=54, circumference ≈ 339.29). */
    private function donut(array $data): array
    {
        $c = 2 * M_PI * 54;
        $total = max(1, array_sum(array_column($data, 'value')));
        $prev = 0;
        $slices = [];
        foreach ($data as $d) {
            $pct = $d['value'] / $total * 100;
            $seg = $pct / 100 * $c;
            $slices[] = [
                'label' => $d['label'], 'value' => $d['value'], 'color' => $d['color'],
                'pct' => round($pct, 1), 'dash' => round($seg, 2), 'gap' => round($c - $seg, 2), 'offset' => round(-$prev, 2),
            ];
            $prev += $seg;
        }

        return ['slices' => $slices, 'total' => array_sum(array_column($data, 'value'))];
    }

    /** Series → polyline points scaled to the given viewbox. */
    private function polyline(array $values, int $w, int $h): string
    {
        $max = max(1, max($values ?: [0]));
        $n = count($values);

        return collect($values)->map(fn ($v, $i) => round(8 + $i / max(1, $n - 1) * ($w - 16), 1).','.round($h - 24 - $v / $max * ($h - 44), 1))->implode(' ');
    }

    public function render()
    {
        $active = $this->activeSubscriptions();
        $mrr = $active->sum(fn ($s) => $s->plan?->monthlyPrice() ?? 0);

        // 12-month window
        $months = collect(range(11, 0))->map(fn ($m) => now()->startOfMonth()->subMonths($m));
        $labels = $months->map(fn ($d) => $d->format('M'))->all();

        $signups = $months->map(fn ($d) => Company::whereBetween('created_at', [$d->copy()->startOfMonth(), $d->copy()->endOfMonth()])->count())->all();

        // cumulative tenant count across the window
        $running = Company::where('created_at', '<', $months->first()->copy()->startOfMonth())->count();
        $cum = [];
        foreach ($signups as $s) {
            $running += $s;
            $cum[] = $running;
        }

        // estimated MRR at each month end (subs started by then, still in period)
        $mrrSeries = $months->map(function ($d) {
            $end = $d->copy()->endOfMonth();

            return Subscription::with('plan')->where('status', 'active')
                ->whereDate('started_at', '<=', $end)
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $end))
                ->get()->sum(fn ($s) => $s->plan?->monthlyPrice() ?? 0);
        })->all();

        $maxSignup = max(1, max($signups ?: [0]));
        $bars = collect($signups)->map(fn ($v, $i) => [
            'label' => $labels[$i], 'value' => $v, 'height' => round($v / $maxSignup * 100),
        ])->all();

        // plan distribution donut
        $palette = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'];
        $planData = [];
        $idx = 0;
        foreach ($active->groupBy(fn ($s) => $s->plan?->name ?? 'No plan') as $name => $subs) {
            $planData[] = ['label' => $name, 'value' => $subs->count(), 'color' => $palette[$idx % count($palette)]];
            $idx++;
        }

        return view('livewire.platform.dashboard', [
            'kpis' => [
                'tenants' => Company::count(),
                'active' => Company::where('is_active', true)->count(),
                'suspended' => Company::where('is_active', false)->count(),
                'users' => User::where('is_platform_admin', false)->count(),
                'new_month' => $signups[count($signups) - 1] ?? 0,
                'active_subs' => $active->count(),
                'mrr' => $mrr,
                'arr' => $mrr * 12,
            ],
            'labels' => $labels,
            'bars' => $bars,
            'tenantLine' => $this->polyline($cum, 700, 220),
            'mrrLine' => $this->polyline($mrrSeries, 700, 220),
            'mrrSeries' => $mrrSeries,
            'planDonut' => $this->donut($planData),
            'recent' => Company::withCount('users')->latest()->limit(8)->get(),
        ])->layout('components.layouts.platform', ['title' => 'Dashboard']);
    }
}

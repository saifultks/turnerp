<?php

namespace App\Livewire\Marketing;

use App\Enums\MarketingSegment;
use App\Services\AudienceResolver;
use Livewire\Component;

class Segments extends Component
{
    public function mount(): void
    {
        $this->authorize('marketing.view');
    }

    public function render(AudienceResolver $resolver)
    {
        $segments = collect(MarketingSegment::cases())->map(fn ($s) => [
            'value' => $s->value,
            'label' => $s->label(),
            'count' => $resolver->count($s),
            'b2b' => in_array($s, [MarketingSegment::B2bClients, MarketingSegment::ReorderClients], true),
        ])->all();

        return view('livewire.marketing.segments', [
            'segments' => $segments,
        ])->layout('components.layouts.app', ['title' => 'Segments']);
    }
}

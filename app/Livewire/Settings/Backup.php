<?php

namespace App\Livewire\Settings;

use App\Services\BackupService;
use Livewire\Component;

class Backup extends Component
{
    public function mount(): void
    {
        $this->authorize('settings.manage');
    }

    public function createBackup(BackupService $backup): void
    {
        $this->authorize('settings.manage');
        $name = $backup->create();
        session()->flash('saved', "Backup created: {$name}");
    }

    public function download(string $name, BackupService $backup)
    {
        $this->authorize('settings.manage');

        return response()->download($backup->path($name));
    }

    public function restore(string $name, BackupService $backup): void
    {
        $this->authorize('settings.manage');
        $backup->restore($name);
        session()->flash('saved', "Database restored from {$name}.");
    }

    public function delete(string $name, BackupService $backup): void
    {
        $this->authorize('settings.manage');
        $backup->delete($name);
        session()->flash('saved', 'Backup deleted.');
    }

    public function render(BackupService $backup)
    {
        return view('livewire.settings.backup', ['backups' => $backup->list()])
            ->layout('components.layouts.app', ['title' => 'Backup & Restore']);
    }
}

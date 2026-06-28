<?php

namespace App\Livewire\Platform;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class Email extends Component
{
    public string $host = '';

    public string $port = '587';

    public string $username = '';

    public string $password = '';

    public string $encryption = 'tls';

    public string $from_address = '';

    public string $from_name = '';

    public string $testTo = '';

    /** field => storage key */
    private const KEYS = [
        'host' => 'mail.host',
        'port' => 'mail.port',
        'username' => 'mail.username',
        'password' => 'mail.password',
        'encryption' => 'mail.encryption',
        'from_address' => 'mail.from_address',
        'from_name' => 'mail.from_name',
    ];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
        foreach (self::KEYS as $prop => $key) {
            $val = PlatformSetting::get($key);
            if ($val !== null) {
                $this->{$prop} = (string) $val;
            }
        }
        $this->testTo = auth()->user()->email ?? '';
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
        $this->validate([
            'host' => 'nullable|string|max:160',
            'port' => 'nullable|numeric',
            'username' => 'nullable|string|max:160',
            'encryption' => 'nullable|in:tls,ssl,none',
            'from_address' => 'nullable|email|max:160',
            'from_name' => 'nullable|string|max:120',
        ]);

        foreach (self::KEYS as $prop => $key) {
            PlatformSetting::put($key, (string) $this->{$prop});
        }

        session()->flash('platform', 'Email settings saved.');
    }

    public function sendTest()
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
        $this->save();
        $this->validate(['testTo' => 'required|email']);

        try {
            Mail::raw('This is a test email from your platform. SMTP is working ✅', function ($m) {
                $m->to($this->testTo)->subject('Test email');
            });
            session()->flash('platform', 'Test email sent to '.$this->testTo.'.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Send failed: '.$e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.platform.email')
            ->layout('components.layouts.platform', ['title' => 'Email Settings']);
    }
}

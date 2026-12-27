<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\LeadSource;
use App\Services\LeadRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

final class ContactInquiry extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $message = '';

    public string $website = '';

    public bool $sent = false;

    public function submit(LeadRecorder $leads): void
    {
        if ($this->website !== '') {
            $this->sent = true;
            $this->reset(['name', 'phone', 'email', 'message', 'website']);

            return;
        }

        $key = 'contact-inquiry:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('form', 'Trop de demandes. Réessayez dans quelques minutes.');

            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        RateLimiter::hit($key, 600);

        $leads->record([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?: null,
            'message' => $validated['message'],
        ], LeadSource::ContactPage);

        $this->sent = true;
        $this->reset(['name', 'phone', 'email', 'message', 'website']);
    }

    public function render(): View
    {
        return view('livewire.contact-inquiry');
    }
}

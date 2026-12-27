<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\VehicleStatus;
use App\Models\Lead;
use App\Models\Vehicle;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class VehicleInquiry extends Component
{
    #[Locked]
    public int $vehicleId;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $message = '';

    public string $website = '';

    public bool $sent = false;

    public function mount(int $vehicleId): void
    {
        $this->vehicleId = $vehicleId;
    }

    public function submit(): void
    {
        if ($this->website !== '') {
            $this->sent = true;
            $this->reset(['name', 'phone', 'email', 'message', 'website']);

            return;
        }

        $key = 'vehicle-inquiry:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('form', 'Trop de demandes. Réessayez dans quelques minutes.');

            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $vehicle = Vehicle::query()
            ->whereKey($this->vehicleId)
            ->where('status', '!=', VehicleStatus::Draft)
            ->whereNotNull('published_at')
            ->firstOrFail();

        RateLimiter::hit($key, 600);

        Lead::query()->create([
            'vehicle_id' => $vehicle->id,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?: null,
            'message' => $validated['message'] ?: null,
            'source' => LeadSource::VehicleForm,
            'status' => LeadStatus::New,
        ]);

        $this->sent = true;
        $this->reset(['name', 'phone', 'email', 'message', 'website']);
    }

    public function render(): View
    {
        return view('livewire.vehicle-inquiry');
    }
}

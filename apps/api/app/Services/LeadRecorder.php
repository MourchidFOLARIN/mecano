<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Mail;

final class LeadRecorder
{
    /**
     * @param  array{name: string, phone: string, email?: string|null, message?: string|null, vehicle_id?: int|null}  $data
     */
    public function record(array $data, LeadSource $source): Lead
    {
        $lead = Lead::query()->create([
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?: null,
            'message' => $data['message'] ?: null,
            'source' => $source,
            'status' => LeadStatus::New,
        ]);

        $notify = SiteSetting::getValue('lead_notify_email');
        if (is_string($notify) && filter_var($notify, FILTER_VALIDATE_EMAIL)) {
            Mail::raw(
                "Nouvelle demande de {$lead->name} ({$lead->phone}).",
                function ($message) use ($notify): void {
                    $message->to($notify)->subject('Nouvelle demande');
                },
            );
        }

        return $lead;
    }
}

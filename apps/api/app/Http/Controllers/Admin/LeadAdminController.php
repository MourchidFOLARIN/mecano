<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Vehicle;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LeadAdminController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Lead::class);

        $leads = $this->filtered($request)->paginate(20)->withQueryString();

        return view('admin.leads.index', [
            'leads' => $leads,
            'vehicles' => Vehicle::query()->orderBy('model')->get(['id', 'model', 'reference']),
            'statuses' => LeadStatus::workflow(),
            'filters' => $request->only(['status', 'vehicle_id', 'from', 'to']),
        ]);
    }

    public function show(Lead $lead): View
    {
        $this->authorize('view', $lead);
        $lead->load('vehicle');

        return view('admin.leads.show', [
            'lead' => $lead,
            'statuses' => LeadStatus::workflow(),
        ]);
    }

    public function update(Request $request, Lead $lead, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('update', $lead);

        $data = $request->validate([
            'status' => ['required', 'in:new,in_progress,contacted,closed'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $lead->forceFill($data)->save();
        $activity->log('lead.status_changed', $request->user(), $lead, ['status' => $data['status']]);

        return back()->with('status', 'Demande mise à jour.');
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('export', Lead::class);

        $query = $this->filtered($request);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['id', 'date', 'nom', 'telephone', 'email', 'vehicule', 'statut', 'source']);
            foreach ($query->lazy(200) as $lead) {
                fputcsv($out, [
                    $lead->id,
                    $lead->created_at?->toDateTimeString(),
                    $this->safeCsvCell($lead->name),
                    $this->safeCsvCell($lead->phone),
                    $this->safeCsvCell($lead->email),
                    $this->safeCsvCell($lead->vehicle?->reference),
                    $this->safeCsvCell($lead->status->label()),
                    $this->safeCsvCell($lead->source->label()),
                ]);
            }
            fclose($out);
        }, 'demandes.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function safeCsvCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    private function filtered(Request $request)
    {
        return Lead::query()
            ->with('vehicle')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('vehicle_id'), fn ($query) => $query->where('vehicle_id', $request->integer('vehicle_id')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date('to')))
            ->latest();
    }
}

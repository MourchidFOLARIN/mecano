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
        $lead->load('vehicle');

        return view('admin.leads.show', [
            'lead' => $lead,
            'statuses' => LeadStatus::workflow(),
        ]);
    }

    public function update(Request $request, Lead $lead, ActivityLogger $activity): RedirectResponse
    {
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
        $leads = $this->filtered($request)->get();

        return response()->streamDownload(function () use ($leads): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'date', 'nom', 'telephone', 'email', 'vehicule', 'statut', 'source']);
            foreach ($leads as $lead) {
                fputcsv($out, [
                    $lead->id,
                    $lead->created_at?->toDateTimeString(),
                    $lead->name,
                    $lead->phone,
                    $lead->email,
                    $lead->vehicle?->reference,
                    $lead->status->label(),
                    $lead->source->label(),
                ]);
            }
            fclose($out);
        }, 'demandes.csv', ['Content-Type' => 'text/csv']);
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

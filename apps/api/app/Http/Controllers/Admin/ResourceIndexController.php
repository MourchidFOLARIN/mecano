<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Lead;
use App\Models\SiteSetting;
use App\Models\Vehicle;
use App\Models\WhatsappClick;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ResourceIndexController extends Controller
{
    public function vehicles(): View
    {
        return view('admin.vehicles.index', [
            'vehicles' => Vehicle::query()->with('brand')->latest()->paginate(20),
        ]);
    }

    public function leads(): View
    {
        return view('admin.leads.index', [
            'leads' => Lead::query()->with('vehicle')->latest()->paginate(20),
        ]);
    }

    public function clicks(): View
    {
        return view('admin.clicks.index', [
            'clicks' => WhatsappClick::query()->with('vehicle')->latest('created_at')->paginate(20),
        ]);
    }

    public function activity(): View
    {
        return view('admin.activity.index', [
            'logs' => ActivityLog::query()->with('user')->latest('created_at')->paginate(30),
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings.edit', [
            'settings' => [
                'company_name' => SiteSetting::getValue('company_name', ''),
                'whatsapp_number' => SiteSetting::getValue('whatsapp_number', ''),
                'phone' => SiteSetting::getValue('phone', ''),
                'email' => SiteSetting::getValue('email', ''),
                'address' => SiteSetting::getValue('address', ''),
                'city' => SiteSetting::getValue('city', ''),
                'hero_title' => SiteSetting::getValue('hero_title', ''),
                'hero_subtitle' => SiteSetting::getValue('hero_subtitle', ''),
                'hero_cta_label' => SiteSetting::getValue('hero_cta_label', ''),
                'show_sold_vehicles' => SiteSetting::getValue('show_sold_vehicles') === true,
            ],
        ]);
    }

    public function updateSettings(Request $request, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:120'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:190'],
            'city' => ['nullable', 'string', 'max:120'],
            'hero_title' => ['nullable', 'string', 'max:180'],
            'hero_subtitle' => ['nullable', 'string', 'max:255'],
            'hero_cta_label' => ['nullable', 'string', 'max:80'],
            'show_sold_vehicles' => ['sometimes', 'boolean'],
        ]);

        foreach ($data as $key => $value) {
            if ($key === 'show_sold_vehicles') {
                continue;
            }
            SiteSetting::setValue($key, is_string($value) ? trim($value) : $value);
        }
        SiteSetting::setValue('show_sold_vehicles', $request->boolean('show_sold_vehicles'));

        $activity->log('settings.updated', $request->user(), properties: ['keys' => array_keys($data)]);

        return back()->with('status', 'Paramètres enregistrés.');
    }
}

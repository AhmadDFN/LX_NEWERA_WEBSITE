<?php

namespace App\Http\Controllers\Admin;

use App\Models\SiteSetting;
use App\Services\ActivityLogger;
use App\Services\Recruitment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SettingsController
{
    public function index()
    {
        return Inertia::render('admin/Settings', ['settings' => SiteSetting::find(1)?->only('recruitment_open', 'recruitment_url') ?? ['recruitment_open' => false, 'recruitment_url' => null]]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'recruitment_open' => ['required', 'boolean'],
            'recruitment_url' => [Rule::requiredIf($request->boolean('recruitment_open')), 'nullable', ...Recruitment::urlRules()],
        ]);
        DB::transaction(function () use ($request, $data) {
            $settings = SiteSetting::query()->lockForUpdate()->find(1) ?? (new SiteSetting)->forceFill(['id' => 1]);
            $before = $settings->only('recruitment_open', 'recruitment_url');
            $settings->fill($data)->save();
            ActivityLogger::record($request, 'settings', 'recruitment.update', 'Pengaturan rekrutmen diperbarui', 'site_settings', 1, $before, $settings->only('recruitment_open', 'recruitment_url'));
        });

        return back();
    }
}

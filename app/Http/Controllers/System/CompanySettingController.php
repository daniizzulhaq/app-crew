<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\System\CompanySettingRequest;
use App\Models\CompanySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanySettingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:settings.view', only: ['edit']),
            new Middleware('permission:settings.edit', only: ['update']),
        ];
    }

    public function edit(): View
    {
        $setting = CompanySetting::query()->first() ?? CompanySetting::current();

        return view('system.settings.edit', ['setting' => $setting]);
    }

    public function update(CompanySettingRequest $request): RedirectResponse
    {
        $setting = CompanySetting::query()->firstOrNew();
        $data = $request->safe()->except(['logo', 'remove_logo']);

        if ($request->remove_logo && $setting->logo) {
            Storage::disk('public')->delete($setting->logo);
            $data['logo'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($setting->logo) {
                Storage::disk('public')->delete($setting->logo);
            }
            $data['logo'] = $request->file('logo')->store('company', 'public');
        }

        $setting->fill($data)->save();

        return redirect()->route('system.settings.edit')->with('success', __('Pengaturan perusahaan berhasil disimpan.'));
    }
}

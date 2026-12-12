<?php

namespace App\Http\Controllers\Staff;

use App\Enums\ThemePreset;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBrandSettingRequest;
use App\Services\BrandConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BrandSettingController extends Controller
{
    public function __construct(
        private readonly BrandConfigService $brandConfig,
    ) {}

    public function edit(): View
    {
        return view('staff.settings.brand', [
            'setting' => $this->brandConfig->get(),
            'presets' => ThemePreset::cases(),
        ]);
    }

    public function update(UpdateBrandSettingRequest $request): RedirectResponse
    {
        $setting = $this->brandConfig->get();
        $data = $request->safe()->except(['logo', 'remove_logo']);

        if ($request->boolean('remove_logo') && $setting->logo_path) {
            Storage::disk('public')->delete($setting->logo_path);
            $data['logo_path'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($setting->logo_path) {
                Storage::disk('public')->delete($setting->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('brand', 'public');
        }

        $this->brandConfig->update($data);

        return back()->with('status', 'Identitas brand & tema berhasil diperbarui.');
    }
}

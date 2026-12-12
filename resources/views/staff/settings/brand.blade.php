<x-layouts.staff title="Identitas Brand &amp; Tema" skeleton-variant="staff">
    <div class="max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-[#1C1917]">Identitas Brand &amp; Pengaturan Global</h1>
            <p class="text-xs text-[#57534E]">
                Ubah nama kafe/restoran, slogan, logo, tema warna kalem, serta pajak &amp; biaya layanan untuk seluruh cabang.
            </p>
        </div>

        <x-ui.card>
            <form method="POST" action="{{ route('staff.settings.brand.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <x-ui.input
                    name="name"
                    label="Nama Kafe / Restoran"
                    :value="$setting->name"
                    required
                />

                <x-ui.input
                    name="tagline"
                    label="Slogan / Tagline"
                    :value="$setting->tagline"
                />

                <div class="space-y-2">
                    <span class="block text-xs font-bold uppercase tracking-wider text-[#1C1917]">
                        Palet Warna Kalem (Neo-Brutalism)
                    </span>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach ($presets as $preset)
                            <label class="nb-card-sm flex cursor-pointer items-center gap-3 p-3 bg-[#FFFDF8]">
                                <input
                                    type="radio"
                                    name="theme_preset"
                                    value="{{ $preset->value }}"
                                    @checked($setting->theme_preset === $preset)
                                    class="h-4 w-4"
                                >
                                <span class="h-6 w-6 shrink-0 border-2 border-[#1C1917]" style="background-color: {{ $preset->hexPreview() }};"></span>
                                <span class="text-xs font-bold text-[#1C1917]">{{ $preset->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.input name="currency_symbol" label="Simbol Mata Uang" :value="$setting->currency_symbol" required />
                    <x-ui.input name="tax_rate" type="number" step="0.5" label="Pajak (%)" :value="$setting->tax_rate" required />
                    <x-ui.input name="service_charge_rate" type="number" step="0.5" label="Layanan (%)" :value="$setting->service_charge_rate" required />
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-[#1C1917]">Logo Brand (Opsional)</label>
                    @if ($brand['logo_url'])
                        <div class="flex items-center gap-3">
                            <img src="{{ $brand['logo_url'] }}" alt="{{ $setting->name }}" class="h-14 w-14 border-2 border-[#1C1917] object-cover">
                            <label class="flex items-center gap-1.5 text-xs font-bold text-[#C85A3F]">
                                <input type="checkbox" name="remove_logo" value="1" class="h-4 w-4">
                                Hapus logo saat ini
                            </label>
                        </div>
                    @endif
                    <input type="file" name="logo" accept="image/*" class="nb-input text-xs">
                </div>

                <x-ui.textarea
                    name="footer_note"
                    label="Catatan Kaki Halaman Pelanggan"
                    :value="$setting->footer_note"
                />

                <x-ui.button type="submit" size="lg">
                    Simpan Pengaturan Brand
                </x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.staff>

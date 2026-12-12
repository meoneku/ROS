@if (session('status'))
    <div class="nb-card-sm mb-4 flex items-center justify-between gap-3 px-4 py-3 bg-[#DCE6DC]">
        <p class="text-sm font-bold text-[#1C1917]">{{ session('status') }}</p>
        <button type="button" onclick="this.parentElement.remove()" class="font-mono text-xs font-bold underline">OK</button>
    </div>
@endif

@if ($errors->any())
    <div class="nb-card-sm mb-4 px-4 py-3 bg-[#F5DDD6]">
        <p class="text-sm font-bold text-[#1C1917]">Terjadi kendala:</p>
        <ul class="mt-1 list-disc list-inside text-xs font-medium text-[#1C1917]">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

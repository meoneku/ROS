<x-layouts.staff title="Layar Dapur" skeleton-variant="kitchen">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#1C1917]">Layar Dapur - {{ $activeBranch->name }}</h1>
                <p class="text-xs text-[#57534E]">Hanya menampilkan pesanan yang sudah lolos verifikasi staf atau dari perangkat terverifikasi (sinkronisasi otomatis).</p>
            </div>
            <x-ui.badge tone="accent">Live Auto-Sync</x-ui.badge>
        </div>

        <div
            data-live-url="{{ route('staff.kitchen.live') }}"
            data-live-digest="{{ $digest }}"
            data-live-interval="4000"
        >
            @include('staff.kitchen._live-board')
        </div>
    </div>
</x-layouts.staff>

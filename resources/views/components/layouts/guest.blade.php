@props([
    'title' => null,
    'brand',
    'branch',
    'table',
    'ordersCount' => 0,
])

<x-layouts.app :title="$title" :brand="$brand" skeleton-variant="guest">
    <div class="min-h-screen flex flex-col">
        <header class="sticky top-0 z-30 border-b-2 border-[#1C1917] bg-[#FFFDF8]">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-4 py-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if ($brand['logo_url'])
                        <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['name'] }}" class="h-10 w-10 border-2 border-[#1C1917] object-cover shrink-0">
                    @else
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center border-2 border-[#1C1917] font-mono text-sm font-bold" style="background-color: var(--ros-accent); color: var(--ros-accent-ink);">
                            {{ strtoupper(substr($brand['name'], 0, 2)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <h1 class="truncate text-base font-bold leading-tight text-[#1C1917]">{{ $brand['name'] }}</h1>
                        <p class="truncate text-xs font-medium text-[#57534E]">{{ $branch->name }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-ui.badge tone="solid">Meja {{ $table->number }}</x-ui.badge>
                </div>
            </div>

            <nav class="border-t-2 border-[#1C1917] bg-[#EAE4D7]">
                <div class="mx-auto grid max-w-4xl grid-cols-2 divide-x-2 divide-[#1C1917]">
                    <a
                        href="{{ route('guest.table.menu', ['branch' => $branch->slug, 'qrToken' => $table->qr_token]) }}"
                        class="px-3 py-2 text-center text-xs font-bold uppercase tracking-wider {{ request()->routeIs('guest.table.menu') ? 'bg-[#FFFDF8] text-[#1C1917]' : 'text-[#57534E] hover:bg-[#FFFDF8]/60' }}"
                    >
                        Daftar Menu
                    </a>
                    <a
                        href="{{ route('guest.table.orders', ['branch' => $branch->slug, 'qrToken' => $table->qr_token]) }}"
                        class="px-3 py-2 text-center text-xs font-bold uppercase tracking-wider {{ request()->routeIs('guest.table.orders') ? 'bg-[#FFFDF8] text-[#1C1917]' : 'text-[#57534E] hover:bg-[#FFFDF8]/60' }}"
                    >
                        Pesanan Saya @if ($ordersCount > 0)<span class="ml-1 border border-[#1C1917] bg-[#DCE6DC] px-1.5 py-0.5 font-mono text-[10px]">{{ $ordersCount }}</span>@endif
                    </a>
                </div>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-5 pb-28">
            <x-ui.toast />
            {{ $slot }}
        </main>

        @if ($brand['footer_note'])
            <footer class="border-t-2 border-[#1C1917] bg-[#FFFDF8] px-4 py-4 text-center text-xs text-[#57534E]">
                <p class="mx-auto max-w-2xl font-medium">{{ $brand['footer_note'] }}</p>
            </footer>
        @endif
    </div>
</x-layouts.app>

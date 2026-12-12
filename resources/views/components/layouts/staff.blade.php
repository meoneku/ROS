@props([
    'title' => 'Operasional Staf',
    'skeletonVariant' => 'staff',
])

@php
    $user = auth()->user();
    $resolvedBrand = $brand ?? app(\App\Services\BrandConfigService::class)->resolveForBranch($activeBranch ?? null);
    $homeRoute = match (true) {
        $user->hasPermission('orders.view') => route('staff.dashboard'),
        $user->hasPermission('orders.kitchen') => route('staff.kitchen.index'),
        $user->hasPermission('tables.view') => route('staff.tables.index'),
        default => route('home'),
    };
@endphp

<x-layouts.app :title="$title" :brand="$resolvedBrand" :skeleton-variant="$skeletonVariant">
    <div class="min-h-screen flex flex-col">
        <header class="border-b-2 border-[#1C1917] bg-[#FFFDF8] no-print">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3">
                    <a href="{{ $homeRoute }}" class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center border-2 border-[#1C1917] font-mono text-xs font-bold" style="background-color: var(--ros-accent); color: var(--ros-accent-ink);">
                            ROS
                        </div>
                        <div>
                            <p class="text-sm font-bold leading-none text-[#1C1917]">{{ $resolvedBrand['global_name'] }}</p>
                            <p class="mt-0.5 text-[11px] font-medium text-[#57534E]">
                                {{ $user->name }} | {{ $user->role?->name ?? 'Staf' }}
                            </p>
                        </div>
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($user->hasGlobalBranchAccess() && isset($accessibleBranches) && $accessibleBranches->isNotEmpty())
                        <form method="POST" action="{{ route('staff.switch-branch') }}" class="flex items-center gap-1.5">
                            @csrf
                            <select name="branch_id" onchange="window.rosShowSkeleton(); this.form.submit();" class="nb-input py-1 text-xs font-bold w-auto">
                                @foreach ($accessibleBranches as $branchOption)
                                    <option value="{{ $branchOption->id }}" @selected($activeBranch?->id === $branchOption->id)>
                                        {{ $branchOption->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @elseif ($activeBranch)
                        <x-ui.badge tone="accent">{{ $activeBranch->name }}</x-ui.badge>
                    @endif

                    <form method="POST" action="{{ route('staff.logout') }}">
                        @csrf
                        <x-ui.button type="submit" variant="secondary" size="sm">Keluar</x-ui.button>
                    </form>
                </div>
            </div>

            <nav class="border-t-2 border-[#1C1917] bg-[#EAE4D7] overflow-x-auto">
                <div class="mx-auto flex max-w-7xl items-center gap-1 px-4 py-2 sm:px-6 whitespace-nowrap">
                    @php
                        $navItems = [];
                        if ($user->hasPermission('orders.view')) {
                            $navItems[] = ['route' => 'staff.dashboard', 'match' => 'staff.dashboard*', 'label' => 'Kasir'];
                        }
                        if ($user->hasPermission('orders.kitchen')) {
                            $navItems[] = ['route' => 'staff.kitchen.index', 'match' => 'staff.kitchen.*', 'label' => 'Layar Dapur'];
                        }
                        if ($user->hasAnyPermission('tables.view', 'tables.manage', 'tables.print_qr')) {
                            $navItems[] = ['route' => 'staff.tables.index', 'match' => 'staff.tables.*', 'label' => 'Meja & Stiker QR'];
                        }
                        if ($user->hasAnyPermission('menu.view', 'menu.manage_branch', 'menu.manage_global')) {
                            $navItems[] = ['route' => 'staff.menu.index', 'match' => 'staff.menu.*', 'label' => 'Menu & Stok'];
                        }
                        if ($user->hasAnyPermission('branches.view', 'branches.manage')) {
                            $navItems[] = ['route' => 'staff.branches.index', 'match' => 'staff.branches.*', 'label' => 'Cabang'];
                        }
                        if ($user->hasPermission('brand.manage')) {
                            $navItems[] = ['route' => 'staff.settings.brand.edit', 'match' => 'staff.settings.*', 'label' => 'Identitas Brand'];
                        }
                        if ($user->hasPermission('roles.manage')) {
                            $navItems[] = ['route' => 'staff.roles.index', 'match' => 'staff.roles.*', 'label' => 'Jabatan & Akses'];
                        }
                        if ($user->hasPermission('users.manage')) {
                            $navItems[] = ['route' => 'staff.users.index', 'match' => 'staff.users.*', 'label' => 'Staf'];
                        }
                        if ($user->hasPermission('reports.view')) {
                            $navItems[] = ['route' => 'staff.reports.index', 'match' => 'staff.reports.*', 'label' => 'Laporan'];
                        }
                    @endphp

                    @foreach ($navItems as $item)
                        @php $active = request()->routeIs($item['match']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="border-2 px-3 py-1.5 text-xs font-bold transition-colors {{ $active ? 'border-[#1C1917] bg-[#FFFDF8] text-[#1C1917] shadow-[2px_2px_0_0_#1C1917]' : 'border-transparent text-[#57534E] hover:border-[#1C1917] hover:bg-[#FFFDF8]/60 hover:text-[#1C1917]' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
            <x-ui.toast />
            {{ $slot }}
        </main>
    </div>
</x-layouts.app>

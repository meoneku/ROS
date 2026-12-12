@props([
    'variant' => 'guest',
])

<div
    id="ros-page-skeleton-overlay"
    class="hidden fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-6 no-print"
    style="background-color: var(--ros-canvas);"
    aria-hidden="true"
    role="status"
    aria-label="Memuat halaman"
>
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="nb-card p-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="ros-skel-plate flex h-10 w-10 items-center justify-center border-2 border-[#1C1917] bg-[#FFFDF8]">
                    <svg class="h-5 w-5 text-[#1C1917]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <circle cx="12" cy="12" r="8" />
                        <path d="M12 4v4M12 16v4M4 12h4M16 12h4" />
                    </svg>
                </div>
                <div>
                    <p class="font-mono text-xs font-bold uppercase tracking-wider text-[#57534E]">
                        ROS // THERMAL FEED
                    </p>
                    <p class="text-sm font-bold text-[#1C1917]">
                        Menyiapkan halaman meja &amp; dapur...
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1.5" aria-hidden="true">
                @for ($seg = 1; $seg <= 6; $seg++)
                    <span class="ros-skel-seg ros-skel-seg-{{ $seg }} h-4 w-5"></span>
                @endfor
            </div>
        </div>

        <div class="flex items-center gap-2 overflow-hidden" aria-hidden="true">
            @for ($d = 0; $d < 28; $d++)
                <span class="h-1.5 w-4 shrink-0 border border-[#1C1917] bg-[#EAE4D7]"></span>
            @endfor
        </div>

        @if ($variant === 'kitchen')
            <div class="grid gap-4 md:grid-cols-3">
                @for ($col = 0; $col < 3; $col++)
                    <div class="nb-card p-4 space-y-3">
                        <div class="flex items-center justify-between border-b-2 border-[#1C1917] pb-2.5">
                            <div class="ros-skel-block h-5 w-28"></div>
                            <div class="ros-skel-block h-6 w-8"></div>
                        </div>
                        @for ($t = 0; $t < 2; $t++)
                            <div class="ros-skel-ticket nb-card-sm p-3 space-y-2.5">
                                <div class="flex justify-between gap-2">
                                    <div class="ros-skel-block h-5 w-20"></div>
                                    <div class="ros-skel-block h-5 w-16"></div>
                                </div>
                                <div class="ros-skel-block h-3.5 w-full"></div>
                                <div class="ros-skel-block h-3.5 w-4/5"></div>
                                <div class="ros-skel-block h-9 w-full"></div>
                            </div>
                        @endfor
                    </div>
                @endfor
            </div>
        @elseif ($variant === 'staff')
            <div class="grid gap-4 sm:grid-cols-3">
                @for ($stat = 0; $stat < 3; $stat++)
                    <div class="nb-card p-4 space-y-2">
                        <div class="ros-skel-block h-3.5 w-24"></div>
                        <div class="ros-skel-block h-7 w-32"></div>
                    </div>
                @endfor
            </div>

            <div class="grid gap-4 lg:grid-cols-12">
                <div class="lg:col-span-5 nb-card p-4 space-y-3">
                    <div class="ros-skel-block h-6 w-48"></div>
                    @for ($q = 0; $q < 2; $q++)
                        <div class="ros-skel-ticket nb-card-sm p-3 space-y-2">
                            <div class="flex justify-between">
                                <div class="ros-skel-block h-5 w-24"></div>
                                <div class="ros-skel-block h-5 w-20"></div>
                            </div>
                            <div class="ros-skel-block h-4 w-3/4"></div>
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <div class="ros-skel-block h-9"></div>
                                <div class="ros-skel-block h-9"></div>
                            </div>
                        </div>
                    @endfor
                </div>
                <div class="lg:col-span-7 nb-card p-4 space-y-3">
                    <div class="ros-skel-block h-6 w-40"></div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @for ($m = 0; $m < 6; $m++)
                            <div class="nb-card-sm p-3 space-y-2">
                                <div class="ros-skel-block h-5 w-16"></div>
                                <div class="ros-skel-block h-4 w-24"></div>
                                <div class="ros-skel-block h-3.5 w-20"></div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        @else
            <div class="nb-card p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="ros-skel-block h-6 w-44"></div>
                    <div class="ros-skel-block h-6 w-24"></div>
                </div>
                <div class="flex gap-2 overflow-hidden">
                    @for ($pill = 0; $pill < 4; $pill++)
                        <div class="ros-skel-block h-8 w-24 shrink-0"></div>
                    @endfor
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @for ($card = 0; $card < 4; $card++)
                    <div class="ros-skel-ticket nb-card p-4 space-y-3">
                        <div class="ros-skel-block aspect-[4/3] w-full"></div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-2 flex-1">
                                <div class="ros-skel-block h-5 w-3/4"></div>
                                <div class="ros-skel-block h-3.5 w-full"></div>
                                <div class="ros-skel-block h-3.5 w-2/3"></div>
                            </div>
                            <div class="ros-skel-block h-8 w-20 shrink-0"></div>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t-2 border-[#1C1917]">
                            <div class="ros-skel-block h-5 w-24"></div>
                            <div class="ros-skel-block h-9 w-28"></div>
                        </div>
                    </div>
                @endfor
            </div>
        @endif
    </div>
</div>

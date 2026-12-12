<x-layouts.staff title="Kasir" skeleton-variant="staff">
    <div
        data-live-url="{{ route('staff.dashboard.live') }}"
        data-live-digest="{{ $digest }}"
        data-live-interval="4000"
    >
        @include('staff.dashboard._live-content')
    </div>
</x-layouts.staff>

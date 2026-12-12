<x-layouts.guest
    title="Pesanan Meja {{ $table->number }}"
    :brand="$brand"
    :branch="$branch"
    :table="$table"
    :orders-count="$orders->count()"
>
    <div
        data-live-url="{{ route('guest.table.orders-live', ['branch' => $branch->slug, 'qrToken' => $table->qr_token]) }}"
        data-live-digest="{{ $digest }}"
        data-live-interval="5000"
    >
        @include('guest._orders-live')
    </div>
</x-layouts.guest>

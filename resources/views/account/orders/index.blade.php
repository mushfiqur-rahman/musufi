<x-layouts.account :title="__('My orders')">
    @include('account.partials.order-list')
    {{ $orders->links() }}
</x-layouts.account>

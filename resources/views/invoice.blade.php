<x-layouts.base :title="__('Invoice')" script="resources/js/store.js" noindex>
    <body class="bg-white">
        <div class="no-print bg-green-50 p-4 text-center"><button type="button" class="btn btn-primary" data-print><i class="fa-solid fa-print" aria-hidden="true"></i>{{ __('Print or save as PDF') }}</button></div>
        @foreach ($orders as $order)
            <article class="invoice-sheet mx-auto max-w-3xl p-8">
                <header class="mb-8 flex justify-between gap-6">
                    <div><x-logo /><p class="mt-2 text-sm">{{ $settings->get('contact.address') }}@if ($settings->phone())<br>{{ num($settings->phone()) }}@endif</p></div>
                    <div class="text-right"><h1 class="text-2xl">{{ __('Invoice') }}</h1><p class="font-semibold">{{ $order->number }}</p><p class="text-sm">{{ num($order->created_at->translatedFormat('j F Y')) }}</p></div>
                </header>
                <div class="mb-6"><p class="text-sm text-muted">{{ __('Deliver to') }}</p><p class="font-semibold">{{ $order->name }}, {{ num($order->phone) }}</p><p>{{ $order->address }}</p></div>
                <x-order-items :$order />
                <p class="mt-6 rounded-lg border-2 border-ink p-4 text-center text-lg font-semibold">
                    {{ $order->amountDue() ? __('To collect: :amount', ['amount' => taka($order->amountDue())]) : $order->payment_status->label() }}
                </p>
            </article>
        @endforeach
    </body>
</x-layouts.base>

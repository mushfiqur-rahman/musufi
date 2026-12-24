<x-layouts.account :title="__('Addresses')">
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($addresses as $a)
            <div class="panel">
                <p class="mb-2 flex items-center justify-between font-semibold">{{ $a->label }}@if ($a->is_default)<x-badge tone="green">{{ __('Main address') }}</x-badge>@endif</p>
                <p>{{ $a->name }}, {{ num($a->phone) }}</p><p class="text-muted">{{ $a->full() }}</p>
                <div class="mt-4 flex gap-2">
                    <a class="btn btn-outline btn-small" href="{{ route('account.addresses.edit', $a) }}">{{ __('Edit') }}</a>
                    <form method="post" action="{{ route('account.addresses.destroy', $a) }}" data-confirm="{{ __('Delete this address?') }}">@csrf @method('delete')<button class="btn btn-danger btn-small">{{ __('Delete') }}</button></form>
                </div>
            </div>
        @endforeach
        <a href="{{ route('account.addresses.create') }}" class="grid min-h-40 place-items-center rounded-xl border-2 border-dashed border-line font-medium text-green-800 hover:border-green-700"><span><i class="fa-solid fa-plus" aria-hidden="true"></i> {{ __('Add an address') }}</span></a>
    </div>
</x-layouts.account>

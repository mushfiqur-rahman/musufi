<x-layouts.account :title="$address ? __('Edit address') : __('Add an address')">
    <form method="post" action="{{ $address ? route('account.addresses.update', $address) : route('account.addresses.store') }}" class="panel grid gap-4 sm:grid-cols-2">
        @csrf @if ($address) @method('put') @endif
        <x-input name="label" wide="sm:col-span-2" :label="__('Name for this address')" :value="$address?->label ?? __('Home')" required maxlength="40" />
        <x-address-fields :$geo :from="$address" />
        <div class="sm:col-span-2"><x-toggle name="is_default" :label="__('Use this address first')" :checked="$address?->is_default ?? true" /></div>
        <div><button class="btn btn-primary">{{ __('Save address') }}</button></div>
    </form>
</x-layouts.account>

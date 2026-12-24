<x-layouts.admin :title="$account->exists ? 'Edit payment method' : 'New payment method'">
    <form method="post" action="{{ $account->exists ? route('admin.payment-accounts.update', $account) : route('admin.payment-accounts.store') }}" class="panel max-w-3xl space-y-4">
        @csrf @if ($account->exists) @method('put') @endif
        <x-input name="name" label="Name" hint="What customers choose, such as Rocket, Upay or Bank transfer" :value="$account->name" required maxlength="40" />
        <x-input name="number" label="Account number" hint="Where customers send the money" :value="$account->number" required maxlength="60" />
        <x-textarea name="details" rows="3" label="More to tell the customer" hint="Such as the bank, branch and account name" :value="$account->details" maxlength="300" />
        <x-input name="sort" type="number" label="Order in the list" hint="Smaller numbers come first" :value="$account->sort" required />
        <x-toggle name="is_active" label="Show at checkout" :checked="$account->is_active" />
        <button class="btn btn-primary">Save payment method</button>
    </form>
</x-layouts.admin>

<x-layouts.admin title="Payment methods">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.payment-accounts.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New payment method</a></x-slot:actions>
    <section class="mb-8">
        <h2 class="text-lg font-semibold">Your own methods</h2>
        <p class="mb-4 mt-1 max-w-4xl text-muted">For Rocket, Upay, a bank account or anything else. Customers send the money, type the transaction ID at checkout, and you check that it came.</p>
        <x-admin.table :heads="['Name', 'Account', 'Order', 'Status', '']" :rows="$accounts" empty="None yet. Add one with the button above.">
            @foreach ($accounts as $a)<tr><td><b class="font-medium">{{ $a->name }}</b></td><td>{{ $a->number }}<br><span class="text-muted">{{ Str::limit($a->details, 80) }}</span></td><td>{{ $a->sort }}</td><td><x-badge :tone="$a->is_active ? 'green' : 'gray'">{{ $a->is_active ? 'On' : 'Off' }}</x-badge></td><td><div class="flex gap-2"><a class="btn btn-outline btn-small" href="{{ route('admin.payment-accounts.edit', $a) }}">Edit</a><x-admin.delete :action="route('admin.payment-accounts.destroy', $a)" question="Delete this payment method? Old orders keep its name." /></div></td></tr>@endforeach
        </x-admin.table>
        @error('is_active')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
    </section>
    <div class="grid items-start gap-6 lg:grid-cols-2">
        <section class="panel">
            <h2 class="font-semibold">Payment companies</h2>
            <p class="my-2 text-sm text-muted">Customers pay online and the order is marked as paid by itself.</p>
            <ul class="divide-y divide-line">@foreach ($companies as $c)
                <li class="flex items-center justify-between gap-3 py-3"><a class="link" href="{{ route('admin.connections.index') }}#{{ $c->value }}">{{ $c->label() }}</a>
                    @if (! $connections->isReady($c))<x-badge tone="gray">Off</x-badge>@elseif ($options->isTest($c))<x-badge tone="amber">Test, staff only</x-badge>@else<x-badge tone="green">On</x-badge>@endif</li>
            @endforeach</ul>
        </section>
        <section class="panel">
            <h2 class="font-semibold">Simple methods</h2>
            <p class="my-2 text-sm text-muted">Change these in <a class="link" href="{{ route('admin.settings.edit') }}">Settings</a>.</p>
            <ul class="divide-y divide-line">@foreach (['Cash on delivery' => $settings->get('payment.cod'), 'bKash number' => $settings->get('payment.bkash_number'), 'Nagad number' => $settings->get('payment.nagad_number')] as $name => $value)
                <li class="flex items-center justify-between gap-3 py-3"><span>{{ $name }}</span><x-badge :tone="$value ? 'green' : 'gray'">{{ $value ? 'On' : 'Off' }}</x-badge></li>
            @endforeach</ul>
        </section>
    </div>
</x-layouts.admin>

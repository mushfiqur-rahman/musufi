@php
    $isToday = $day->isToday();
    $link = fn ($date) => route('admin.expenses.index', ['day' => $date->toDateString()]);
    $categories = $types->pluck('name')->push($editing?->category)->filter()->unique()->mapWithKeys(fn ($name) => [$name => $name]);
@endphp
<x-layouts.admin title="Expenses">
    <form class="mb-4 flex flex-wrap items-end gap-2" aria-label="Choose a day">
        <a class="btn btn-outline" href="{{ $link($day->subDay()) }}"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i>Day before</a>
        <label class="text-sm">Day<input type="date" name="day" value="{{ $day->toDateString() }}" max="{{ now()->toDateString() }}" class="control mt-1" required></label>
        <button class="btn btn-outline">Show</button>
        @unless ($isToday)
            <a class="btn btn-outline" href="{{ $link($day->addDay()) }}">Day after<i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            <a class="btn btn-outline" href="{{ route('admin.expenses.index') }}">Today</a>
        @endunless
    </form>

    <dl class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="panel"><dt class="text-sm text-muted">Total for {{ $isToday ? 'today' : $day->format('l, j F Y') }}</dt><dd class="mt-1 text-3xl font-semibold">{{ taka($expenses->sum('amount')) }}</dd><dd class="text-sm text-muted">{{ $expenses->count() }} {{ Str::plural('entry', $expenses->count()) }}</dd></div>
        <div class="panel"><dt class="text-sm text-muted">Total for {{ $day->format('F Y') }}</dt><dd class="mt-1 text-3xl font-semibold">{{ taka((int) $month->sum('total')) }}</dd><dd class="text-sm text-muted">{{ $month->count() }} {{ Str::plural('day', $month->count()) }} with expenses</dd></div>
    </dl>

    <form method="post" action="{{ $editing ? route('admin.expenses.update', $editing) : route('admin.expenses.store') }}" class="panel mb-6 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @csrf @if ($editing) @method('put') @endif
        <h2 class="font-semibold sm:col-span-2 xl:col-span-5">{{ $editing ? 'Change expense' : 'Add expense' }}</h2>
        <x-input name="spent_on" type="date" label="Date" :value="$day->toDateString()" :max="now()->toDateString()" required />
        <x-select name="category" label="For" :options="$categories" :value="$editing?->category" empty="Choose" required />
        <x-input name="amount" type="number" min="1" label="Taka" :value="$editing?->amount" required />
        <x-input name="note" label="Note" maxlength="200" :value="$editing?->note" />
        <div class="flex gap-2"><button class="btn btn-primary">{{ $editing ? 'Save' : 'Add' }}</button>@if ($editing) <a class="btn btn-outline" href="{{ $link($day) }}">Cancel</a>@endif</div>
    </form>

    <details class="panel mb-6" @if (session('types_open') || $errors->has('type_name')) open @endif>
        <summary class="link">Change the "For" list</summary>
        <div class="mt-4 grid gap-x-8 gap-y-3 lg:grid-cols-2">
            @foreach ($types as $type)
                <div class="flex items-center gap-2">
                    <form method="post" action="{{ route('admin.expense-types.update', $type) }}" class="flex grow gap-2">@csrf @method('put')<input name="type_name" value="{{ $type->name }}" class="control" aria-label="Name of {{ $type->name }}" maxlength="40" required><button class="btn btn-outline btn-small">Rename</button></form>
                    <x-admin.delete :action="route('admin.expense-types.destroy', $type)" question="Remove this from the list? Old expenses keep it." text="Remove" />
                </div>
            @endforeach
        </div>
        <form method="post" action="{{ route('admin.expense-types.store') }}" class="mt-5 flex max-w-md gap-2 border-t border-line pt-5">@csrf<input name="type_name" class="control" placeholder="New type, like Fuel" aria-label="New type" maxlength="40" required><button class="btn btn-primary btn-small">Add type</button></form>
    </details>

    <div class="grid items-start gap-6 xl:grid-cols-[1fr_20rem]">
        <x-admin.table :heads="['For', 'Note', 'Added by', 'Amount', '']" :rows="$expenses" empty="No expenses on this day.">
            @foreach ($expenses as $e)
                <tr>
                    <td class="font-medium">{{ $e->category }}</td><td>{{ $e->note }}</td><td>{{ $e->user?->name ?? 'Removed account' }}</td><td>{{ taka($e->amount) }}</td>
                    <td><div class="flex gap-2"><a class="btn btn-outline btn-small" href="{{ route('admin.expenses.index', ['edit' => $e->id]) }}">Edit</a><x-admin.delete :action="route('admin.expenses.destroy', $e)" question="Delete this expense?" /></div></td>
                </tr>
            @endforeach
            @if ($expenses->isNotEmpty())
                <tr class="font-semibold"><td colspan="3">Total</td><td colspan="2">{{ taka($expenses->sum('amount')) }}</td></tr>
            @endif
        </x-admin.table>
        <div class="space-y-6">
            @if ($byCategory->isNotEmpty())
                <section class="panel"><h2 class="mb-2 font-semibold">This day by type</h2>@foreach ($byCategory as $category => $total)<p class="flex justify-between border-b border-line py-2 text-sm last:border-0"><span>{{ $category }}</span><b>{{ taka($total) }}</b></p>@endforeach</section>
            @endif
            <section class="panel">
                <h2 class="mb-2 font-semibold">Each day in {{ $day->format('F') }}</h2>
                @forelse ($month as $date => $row)
                    <a href="{{ route('admin.expenses.index', ['day' => $date]) }}" @if ($date === $day->toDateString()) aria-current="date" @endif class="flex justify-between rounded-lg px-2 py-2 text-sm hover:bg-green-50 aria-[current=date]:bg-green-100"><span>{{ Carbon\Carbon::parse($date)->format('D, j M') }}</span><b>{{ taka((int) $row->total) }}</b></a>
                @empty
                    <p class="text-sm text-muted">No expenses this month.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.admin>

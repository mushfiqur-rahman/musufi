<x-layouts.admin title="Activity log">
    <form class="panel mb-4 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[1fr_12rem_12rem_auto]">
        <x-input name="q" type="search" label="Name, action, order number or IP address" :value="request('q')" />
        <x-select name="actor" label="Who" :options="App\Models\ActivityLog::ACTORS" :value="request('actor')" empty="Everyone" />
        <x-input name="day" type="date" label="Day" :value="request('day')" :max="now()->toDateString()" />
        <button class="btn btn-outline">Show</button>
    </form>
    <x-admin.table :heads="['When', 'Who', 'What', 'From', 'Details']" :rows="$logs" empty="Nothing matches.">
        @foreach ($logs as $l)
            <tr>
                <td class="whitespace-nowrap">{{ $l->created_at->format('j M Y, g:i A') }}</td>
                <td>@if ($l->actor === 'customer' && $l->user && ! $l->user->isStaff() && auth()->user()->can('customers.view'))<a class="link" href="{{ route('admin.customers.show', $l->user) }}">{{ $l->who() }}</a>@else{{ $l->who() }}@endif<br><span class="text-muted">{{ ucfirst($l->actor) }}</span></td>
                <td><b class="font-medium">{{ $l->title() }}</b><br>{{ $l->subject }}</td>
                <td>{{ $l->ip }}<br><span class="text-muted">{{ App\Support\Visitor::device($l->user_agent) }}</span></td>
                <td class="max-w-md text-xs break-words text-muted">{{ $l->details ? json_encode($l->details, JSON_UNESCAPED_UNICODE) : '' }}</td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>

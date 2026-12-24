<x-layouts.admin title="Messages">
    <x-admin.table :heads="['From', 'Message', 'Status', '']" :rows="$messages" empty="No messages yet. They come from the form on the contact page.">
        @foreach ($messages as $m)
            <tr>
                <td class="font-medium whitespace-nowrap">{{ $m->name }}<br><a class="link" href="tel:{{ $m->phone }}">{{ $m->phone }}</a><br><span class="font-normal text-muted">{{ $m->created_at->format('j M Y, g:i a') }}</span></td>
                <td class="min-w-72 whitespace-pre-line">{{ $m->body }}</td>
                <td><x-badge :tone="$m->answered_at ? 'gray' : 'amber'">{{ $m->answered_at ? 'Answered' : 'Waiting' }}</x-badge></td>
                <td><div class="flex gap-2"><form method="post" action="{{ route('admin.messages.update', $m) }}">@csrf @method('put')<button class="btn btn-outline btn-small whitespace-nowrap">{{ $m->answered_at ? 'Mark as waiting' : 'Mark as answered' }}</button></form><x-admin.delete :action="route('admin.messages.destroy', $m)" question="Delete this message?" /></div></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-layouts.admin>

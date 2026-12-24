<x-layouts.admin title="Pages">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.pages.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New page</a></x-slot:actions>
    <x-admin.table :heads="['Page', 'Web address', 'Status', '']" :rows="$pages">
        @foreach ($pages as $p)<tr><td class="font-medium">{{ $p->title }}</td><td>/page/{{ $p->slug }}</td><td><x-badge :tone="$p->is_published ? 'green' : 'gray'">{{ $p->is_published ? 'Published' : 'Draft' }}</x-badge></td><td><div class="flex gap-2"><a class="btn btn-outline btn-small" href="{{ route('admin.pages.edit', $p) }}">Edit</a><x-admin.delete :action="route('admin.pages.destroy', $p)" question="Delete this page?" /></div></td></tr>@endforeach
    </x-admin.table>
</x-layouts.admin>

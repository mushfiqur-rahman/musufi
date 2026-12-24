<x-layouts.admin title="Categories">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.categories.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New category</a></x-slot:actions>
    <x-admin.table :heads="['Category', 'Products', 'Status', '']" :rows="$categories">
        @foreach ($categories as $c)<tr><td><b class="font-medium">{{ $c->name }}</b><br><span class="text-muted">{{ $c->name_bn }}</span></td><td>{{ $c->products_count }}</td><td><x-badge :tone="$c->is_active ? 'green' : 'gray'">{{ $c->is_active ? 'Shown' : 'Hidden' }}</x-badge></td><td class="flex gap-2"><a class="btn btn-outline btn-small" href="{{ route('admin.categories.edit', $c) }}">Edit</a><x-admin.delete :action="route('admin.categories.destroy', $c)" question="Delete this category?" /></td></tr>@endforeach
    </x-admin.table>
</x-layouts.admin>

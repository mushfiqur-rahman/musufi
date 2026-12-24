<x-layouts.admin title="Banners">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.banners.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New banner</a></x-slot:actions>
    <x-admin.table :heads="['Banner', 'Place', 'Link', 'Status', '']" :rows="$banners" empty="No banners yet.">
        @foreach ($banners as $b)<tr><td>@if ($b->imageUrl())<img src="{{ $b->imageUrl() }}" alt="" class="mb-1 h-16 rounded">@endif{{ $b->title }}</td><td>{{ App\Models\Banner::PLACEMENTS[$b->placement] }}</td><td>{{ $b->url }}</td><td><x-badge :tone="$b->is_active ? 'green' : 'gray'">{{ $b->is_active ? 'Shown' : 'Hidden' }}</x-badge></td><td><div class="flex gap-2"><a class="btn btn-outline btn-small" href="{{ route('admin.banners.edit', $b) }}">Edit</a><x-admin.delete :action="route('admin.banners.destroy', $b)" question="Delete this banner?" /></div></td></tr>@endforeach
    </x-admin.table>
</x-layouts.admin>

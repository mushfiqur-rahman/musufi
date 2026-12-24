<x-layouts.admin title="Blog">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.posts.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New post</a></x-slot:actions>
    <x-admin.table :heads="['Post', 'Category', 'Date', 'Status', '']" :rows="$posts" empty="No posts yet.">
        @foreach ($posts as $p)<tr><td class="font-medium">{{ $p->title }}<br><span class="font-normal text-muted">/blog/{{ $p->slug }}</span></td><td>{{ $p->category?->getOriginal('name') }}</td><td class="whitespace-nowrap">{{ $p->published_at?->format('j M Y') }}</td><td><x-badge :tone="$p->isVisible() ? 'green' : 'gray'">{{ $p->isVisible() ? 'Published' : ($p->is_published ? 'Waiting for its date' : 'Draft') }}</x-badge></td><td><div class="flex gap-2"><a class="btn btn-outline btn-small" href="{{ route('admin.posts.edit', $p) }}">Edit</a>@if ($p->isVisible())<a class="btn btn-outline btn-small" target="_blank" href="{{ route('blog.show', $p) }}">View</a>@endif<x-admin.delete :action="route('admin.posts.destroy', $p)" question="Delete this post?" /></div></td></tr>@endforeach
    </x-admin.table>
</x-layouts.admin>

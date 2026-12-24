<x-layouts.admin title="FAQ">
    <x-slot:actions><a class="btn btn-outline" href="{{ route('faq') }}" target="_blank">See the page</a><a class="btn btn-primary" href="{{ route('admin.faqs.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>New question</a></x-slot:actions>
    <x-admin.table :heads="['Question', 'Topic', 'Order', 'Status', '']" :rows="$faqs" empty="No questions yet.">
        @foreach ($faqs as $f)<tr><td><b class="font-medium">{{ $f->question }}</b><br><span class="text-muted">{{ Str::limit($f->answer, 110) }}</span></td><td>{{ $f->topic->label() }}</td><td>{{ $f->sort }}</td><td><x-badge :tone="$f->is_published ? 'green' : 'gray'">{{ $f->is_published ? 'Published' : 'Draft' }}</x-badge></td><td><div class="flex gap-2"><a class="btn btn-outline btn-small" href="{{ route('admin.faqs.edit', $f) }}">Edit</a><x-admin.delete :action="route('admin.faqs.destroy', $f)" question="Delete this question?" /></div></td></tr>@endforeach
    </x-admin.table>
    <section class="panel mt-6 max-w-4xl text-sm">
        <h2 class="text-base font-semibold">Answered automatically</h2>
        <p class="my-2 text-muted">These are also on the page. The answers follow your delivery charges and payment methods in Settings, so you never need to change them here.</p>
        <ul class="list-disc space-y-1 pl-5">@foreach ($automatic as $item)<li>{{ $item['q'] }}</li>@endforeach</ul>
    </section>
</x-layouts.admin>

<x-layouts.admin :title="$faq->exists ? 'Edit question' : 'New question'">
    <form method="post" action="{{ $faq->exists ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" class="panel max-w-3xl space-y-4">
        @csrf @if ($faq->exists) @method('put') @endif
        <x-input name="question" label="Question" :value="$faq->question" required maxlength="200" />
        <x-textarea name="answer" rows="5" label="Answer" hint="Plain text. Answer in the first sentence, then explain." :value="$faq->answer" required maxlength="2000" />
        <x-select name="topic" label="Topic" :options="App\Enums\FaqTopic::options()" :value="$faq->topic" required />
        <x-input name="sort" type="number" label="Order in the list" hint="Smaller numbers come first" :value="$faq->sort" required />
        <x-toggle name="is_published" label="Published" :checked="$faq->is_published" />
        <button class="btn btn-primary">Save question</button>
    </form>
</x-layouts.admin>

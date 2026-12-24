@if ($categories->isNotEmpty())
    <section class="wrap mt-16" aria-labelledby="cats">
        <x-section-heading id="cats" :title="$heading" />
        <ul class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach ($categories as $c)
                <li><a href="{{ route('category', $c) }}" @class(['group flex h-full flex-col justify-between overflow-hidden rounded-2xl p-4 sm:p-6', ['bg-honey-100', 'bg-gur-100', 'bg-green-100', 'bg-honey-200'][$loop->index % 4]])>
                    <span><span class="block text-xl font-bold group-hover:underline sm:text-2xl">{{ $c->localName() }}</span>@if ($c->blurb)<span class="mt-1 block text-sm sm:text-base">{{ $c->blurb }}</span>@endif</span>
                    <x-art :name="$c->art ?? 'jar'" class="-mr-3 -mb-6 ml-auto w-3/4 max-w-52" />
                </a></li>
            @endforeach
        </ul>
    </section>
@endif

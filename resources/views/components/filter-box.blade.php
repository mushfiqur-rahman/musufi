@props(['title'])
<details class="group rounded-xl border border-line bg-white p-4" open>
    <summary class="flex min-h-9 list-none items-center justify-between border-b border-line [&::-webkit-details-marker]:hidden">
        <span class="-mb-px border-b-2 border-green-700 pb-2 font-semibold">{{ $title }}</span>
        <span class="pb-2 text-muted" aria-hidden="true"><span class="hidden group-open:inline"><i class="fa-solid fa-minus"></i></span><span class="group-open:hidden"><i class="fa-solid fa-plus"></i></span></span>
    </summary>
    <div class="pt-3">{{ $slot }}</div>
</details>

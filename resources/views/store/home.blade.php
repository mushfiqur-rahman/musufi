<x-layouts.store :description="$settings->description()">
    <x-slot:head>
        <x-json-ld :data="$data->shop()" />
        <x-json-ld :data="$data->questions($answers)" />
        @if ($forYou->isNotEmpty())<x-json-ld :data="$data->productList(__('Just for you'), $forYou->getCollection())" />@endif
    </x-slot:head>
    @include('store.home.counter')
    {{-- The owner chooses which parts show, and in what order, in Admin > Look and home page. --}}
    @foreach ($home->visible() as $part)@include("store.home.{$part}", ['heading' => $home->heading($part)])@endforeach
</x-layouts.store>

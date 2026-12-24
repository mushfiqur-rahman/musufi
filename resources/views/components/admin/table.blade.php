@props(['heads', 'rows' => null, 'empty' => 'Nothing here yet.'])
<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <table class="data">
        <thead><tr>@foreach ($heads as $head)<th scope="col">{{ $head }}</th>@endforeach</tr></thead>
        <tbody>{{ $slot }}</tbody>
    </table>
    @if ($rows !== null && count($rows) === 0)<p class="p-10 text-center text-muted">{{ $empty }}</p>@endif
</div>
@if ($rows instanceof Illuminate\Contracts\Pagination\Paginator)<div class="mt-4">{{ $rows->links() }}</div>@endif

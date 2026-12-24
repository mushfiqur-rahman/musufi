@foreach (['success' => 'border-green-700 bg-green-50 text-green-800', 'error' => 'border-danger bg-red-50 text-danger'] as $kind => $look)
    @if (session($kind))
        <p role="status" class="mb-4 rounded-lg border px-4 py-3 {{ $look }}">{{ session($kind) }}</p>
    @endif
@endforeach

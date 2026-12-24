<div class="rounded-lg border border-line p-3" data-row>
    @if ($row['id'] ?? null)<input type="hidden" name="variants[{{ $i }}][id]" value="{{ $row['id'] }}">@endif
    <div class="grid gap-3 sm:grid-cols-4">
        @foreach ([['label', 'Size', 'text', true], ['price', 'Price', 'number', true], ['compare_at', 'Old price', 'number', false], ['cost', 'Your cost', 'number', false], ['sku', 'SKU', 'text', false]] as [$f, $text, $type, $must])
            <label class="block text-sm">{{ $text }}<input name="variants[{{ $i }}][{{ $f }}]" type="{{ $type }}" value="{{ $row[$f] ?? '' }}" class="control mt-1" @required($must)>@error("variants.$i.$f")<span class="text-danger">{{ $message }}</span>@enderror</label>
        @endforeach
        @if ($row['id'] ?? null)
            <p class="text-sm">Stock<br><a class="link inline-block py-2" href="{{ route('admin.inventory.index') }}">{{ $row['stock'] ?? 'Not counted' }}, change on Stock page</a></p>
        @else
            <label class="block text-sm">Opening stock<input name="variants[{{ $i }}][stock]" type="number" min="0" value="{{ $row['stock'] ?? '' }}" class="control mt-1" placeholder="Empty: not counted"></label>
        @endif
        <label class="block text-sm">Warn when stock is<input name="variants[{{ $i }}][low_stock]" type="number" min="0" value="{{ $row['low_stock'] ?? 5 }}" class="control mt-1"></label>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-6 text-sm">
        <label class="flex items-center gap-2"><input type="radio" name="default_variant" value="{{ $i }}" class="size-5 accent-green-700" @checked((string) $main === (string) $i)> Selected first</label>
        <label class="flex items-center gap-2"><input type="hidden" name="variants[{{ $i }}][is_active]" value="0"><input type="checkbox" name="variants[{{ $i }}][is_active]" value="1" class="size-5 accent-green-700" @checked($row['is_active'] ?? true)> For sale</label>
        <button type="button" class="ml-auto min-h-9 text-danger" data-remove-row><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Remove size</button>
    </div>
</div>

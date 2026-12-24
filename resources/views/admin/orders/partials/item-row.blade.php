<div class="flex gap-2" data-row>
    <select name="items[{{ $i }}][variant_id]" class="control" aria-label="Product and size" required><option value="">Choose a product</option>@foreach ($sizes as $id => $text)<option value="{{ $id }}" @selected((string) ($row['variant_id'] ?? '') === (string) $id)>{{ $text }}</option>@endforeach</select>
    <input name="items[{{ $i }}][qty]" type="number" min="1" max="20" value="{{ $row['qty'] ?? 1 }}" class="control w-20 shrink-0" aria-label="Quantity" required>
    <button type="button" class="size-11 shrink-0 text-danger" data-remove-row aria-label="Remove this line"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
</div>

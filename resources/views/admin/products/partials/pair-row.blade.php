<div class="flex gap-2" data-row>
    <div class="grid grow gap-2 sm:grid-cols-[1fr_2fr]">
        <input name="{{ $list }}[{{ $i }}][{{ $first }}]" value="{{ $row[$first] ?? '' }}" class="control" aria-label="{{ $firstLabel }}" placeholder="{{ $firstLabel }}">
        <textarea name="{{ $list }}[{{ $i }}][{{ $second }}]" rows="1" class="control" aria-label="{{ $secondLabel }}" placeholder="{{ $secondLabel }}">{{ $row[$second] ?? '' }}</textarea>
    </div>
    <button type="button" class="size-11 shrink-0 text-danger" data-remove-row aria-label="Remove this line"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
</div>

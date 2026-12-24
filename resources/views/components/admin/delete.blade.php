@props(['action', 'question', 'text' => 'Delete'])
<form method="post" action="{{ $action }}" data-confirm="{{ $question }}">@csrf @method('delete')<button class="btn btn-danger btn-small">{{ $text }}</button></form>

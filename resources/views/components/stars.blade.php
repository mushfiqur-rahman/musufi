@props(['rating'])
<span {{ $attributes->class('text-sm text-honey-400') }} role="img" aria-label="{{ __(':n out of 5', ['n' => num($rating)]) }}">@for ($i = 1; $i <= 5; $i++)<i class="{{ $i <= $rating ? 'fa-solid' : 'fa-regular' }} fa-star" aria-hidden="true"></i>@endfor</span>

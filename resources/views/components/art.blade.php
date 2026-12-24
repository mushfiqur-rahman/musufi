{{-- The shop's own drawings, shown until a product has photos. All stand on the same line, 172 from the top. Add a new one to config/shop.php too. --}}
@props(['name' => 'jar'])
<svg viewBox="0 0 200 200" aria-hidden="true" {{ $attributes }}>
    <ellipse cx="100" cy="174" rx="70" ry="6" fill="#07370A" opacity=".12" />
    @switch($name)
        @case('rosogolla')
            <circle cx="70" cy="112" r="27" fill="#FFFDF6" /><circle cx="128" cy="110" r="28" fill="#FFFDF6" /><circle cx="99" cy="92" r="28" fill="#FFFFFF" />
            <path d="M80 82a24 24 0 0 1 16-10M52 104a22 22 0 0 1 12-10M112 100a22 22 0 0 1 12-10" fill="none" stroke="#E6DFC4" stroke-width="4" stroke-linecap="round" />
            <circle cx="99" cy="122" r="26" fill="#FFFDF6" /><path d="M82 114a22 22 0 0 1 13-10" fill="none" stroke="#E6DFC4" stroke-width="4" stroke-linecap="round" />
            <path d="M28 122h144c0 28-22 50-52 50H80c-30 0-52-22-52-50Z" fill="#097F00" /><path d="M28 122h144c0 5-.6 9-2 13H30c-1.400-4-2-8-2-13Z" fill="#F5B82E" />
            @break
        @case('doi')
            <path d="M46 76h108l-10 82c-1 8-7 14-15 14H71c-8 0-14-6-15-14Z" fill="#B5602A" /><path d="M54 134h92l-2 14H56Z" fill="#8A4B12" />
            <rect x="38" y="60" width="124" height="20" rx="10" fill="#C9713A" /><ellipse cx="100" cy="62" rx="52" ry="11" fill="#F6E3C0" /><path d="M66 60c14-6 30-7 44-5" fill="none" stroke="#E2BF87" stroke-width="4" stroke-linecap="round" />
            <path d="M64 94l4 34" stroke="#fff" stroke-opacity=".3" stroke-width="6" stroke-linecap="round" />
            @break
        @case('sandesh')
            <path d="M36 134h58v32a6 6 0 0 1-6 6H42a6 6 0 0 1-6-6Z" fill="#D9A566" /><path d="M106 134h58v32a6 6 0 0 1-6 6h-46a6 6 0 0 1-6-6Z" fill="#D9A566" /><path d="M70 92h60v36a6 6 0 0 1-6 6H76a6 6 0 0 1-6-6Z" fill="#E3B57C" />
            <rect x="34" y="124" width="62" height="16" rx="8" fill="#EBC894" /><rect x="104" y="124" width="62" height="16" rx="8" fill="#EBC894" /><rect x="68" y="82" width="64" height="16" rx="8" fill="#F1D6AC" />
            <path d="M92 82c0-9 6-14 16-15 0 10-6 15-16 15Z" fill="#6FA84F" /><path d="M52 124c0-7 5-11 13-12 0 8-5 12-13 12ZM122 124c0-7 5-11 13-12 0 8-5 12-13 12Z" fill="#6FA84F" />
            @break
        @case('chomchom')
            <path d="M22 158h156l-8 10a10 10 0 0 1-8 4H38a10 10 0 0 1-8-4Z" fill="#097F00" />
            <rect x="34" y="122" width="62" height="36" rx="18" fill="#C98A3C" /><rect x="104" y="122" width="62" height="36" rx="18" fill="#C98A3C" /><rect x="68" y="86" width="64" height="36" rx="18" fill="#D79B4D" />
            <g fill="#FFF6E0"><circle cx="82" cy="98" r="3" /><circle cx="94" cy="93" r="3" /><circle cx="104" cy="100" r="3" /><circle cx="117" cy="95" r="3" /><circle cx="50" cy="134" r="3" /><circle cx="62" cy="130" r="3" /><circle cx="76" cy="135" r="3" /><circle cx="120" cy="134" r="3" /><circle cx="133" cy="130" r="3" /><circle cx="148" cy="136" r="3" /></g>
            @break
        @case('cake')
            <path d="M34 104 128 76c22 2 38 14 38 28v58a10 10 0 0 1-10 10H44a10 10 0 0 1-10-10Z" fill="#F2CF7E" /><path d="M34 104 128 76c22 2 38 14 38 28Z" fill="#B87333" />
            <path d="M34 104h132v10H34Z" fill="#9A5A22" /><g fill="#E2B458"><circle cx="58" cy="134" r="4" /><circle cx="84" cy="150" r="3" /><circle cx="108" cy="130" r="4" /><circle cx="136" cy="148" r="4" /><circle cx="150" cy="128" r="3" /></g>
            @break
        @case('bread')
            <path d="M40 104c-14-8-10-38 22-40h76c32 2 36 32 22 40v58a10 10 0 0 1-10 10H50a10 10 0 0 1-10-10Z" fill="#B87333" /><path d="M52 104c-12-8-8-28 14-30h68c22 2 26 22 14 30v50a8 8 0 0 1-8 8H60a8 8 0 0 1-8-8Z" fill="#FBE9C6" />
            <g fill="#EBCB95"><circle cx="78" cy="100" r="4" /><circle cx="112" cy="92" r="3" /><circle cx="124" cy="118" r="4" /><circle cx="88" cy="132" r="3" /><circle cx="110" cy="144" r="4" /></g>
            @break
        @case('toast')
            <path d="M36 158h128v6a8 8 0 0 1-8 8H44a8 8 0 0 1-8-8Z" fill="#097F00" /><g fill="#D79B4D" stroke="#9A5A22" stroke-width="5"><rect x="48" y="76" width="26" height="82" rx="10" transform="rotate(-8 61 158)" /><rect x="84" y="72" width="26" height="86" rx="10" /><rect x="122" y="76" width="26" height="82" rx="10" transform="rotate(8 135 158)" /></g>
            @break
        @case('biscuit')
            <rect x="52" y="152" width="96" height="20" rx="10" fill="#C98A3C" /><rect x="58" y="132" width="96" height="20" rx="10" fill="#DDA557" /><rect x="48" y="112" width="96" height="20" rx="10" fill="#C98A3C" />
            <circle cx="104" cy="70" r="40" fill="#E6B566" /><circle cx="104" cy="70" r="32" fill="none" stroke="#C98A3C" stroke-width="3" stroke-dasharray="3 7" stroke-linecap="round" /><g fill="#9A5A22"><circle cx="92" cy="62" r="3" /><circle cx="116" cy="62" r="3" /><circle cx="92" cy="80" r="3" /><circle cx="116" cy="80" r="3" /></g>
            @break
        @case('pitha')
            <path d="M22 160h156l-6 8a10 10 0 0 1-8 4H36a10 10 0 0 1-8-4Z" fill="#097F00" /><circle cx="100" cy="102" r="58" fill="#C67A2E" /><g fill="#E0A052">
            @foreach ([0, 45, 90, 135, 180, 225, 270, 315] as $turn)<ellipse cx="100" cy="68" rx="10" ry="20" transform="rotate({{ $turn }} 100 102)" />@endforeach</g>
            <circle cx="100" cy="102" r="13" fill="#8A4B12" /><circle cx="100" cy="102" r="6" fill="#F0C27C" /><circle cx="100" cy="102" r="53" fill="none" stroke="#8A4B12" stroke-width="3" stroke-dasharray="6 6" />
            @break
        @case('naru')
            <path d="M24 146h152c-4 16-16 26-34 26H58c-18 0-30-10-34-26Z" fill="#F5B82E" /><circle cx="62" cy="126" r="24" fill="#A8642A" /><circle cx="138" cy="126" r="24" fill="#A8642A" /><circle cx="100" cy="124" r="25" fill="#B87333" /><circle cx="81" cy="88" r="24" fill="#B87333" /><circle cx="120" cy="88" r="24" fill="#A8642A" />
            <g stroke="#FFF3DC" stroke-width="3.500" stroke-linecap="round"><path d="M72 80l7 3M86 92l6-4M76 98l5 3M112 80l6 3M126 92l6-4M54 120l6 3M66 132l6-4M92 116l7 3M106 130l6-4M130 120l6 3M142 132l6-4" /></g>
            <path d="M24 146h152c-1 4-2 7-4 10H28c-2-3-3-6-4-10Z" fill="#FFF1C9" />
            @break
        @case('muri')
            <circle cx="66" cy="134" r="38" fill="#E9CF9C" /><circle cx="136" cy="134" r="38" fill="#E9CF9C" /><circle cx="101" cy="80" r="38" fill="#F2DDB2" />
            <g fill="#FFFBF0"><ellipse cx="88" cy="66" rx="9" ry="5" transform="rotate(-25 88 66)" /><ellipse cx="112" cy="64" rx="9" ry="5" transform="rotate(30 112 64)" /><ellipse cx="101" cy="84" rx="9" ry="5" /><ellipse cx="82" cy="92" rx="9" ry="5" transform="rotate(40 82 92)" /><ellipse cx="122" cy="92" rx="9" ry="5" transform="rotate(-35 122 92)" /><ellipse cx="52" cy="122" rx="9" ry="5" transform="rotate(-25 52 122)" /><ellipse cx="76" cy="126" rx="9" ry="5" transform="rotate(35 76 126)" /><ellipse cx="58" cy="146" rx="9" ry="5" transform="rotate(15 58 146)" /><ellipse cx="82" cy="150" rx="9" ry="5" transform="rotate(-30 82 150)" /><ellipse cx="122" cy="124" rx="9" ry="5" transform="rotate(30 122 124)" /><ellipse cx="148" cy="122" rx="9" ry="5" transform="rotate(-20 148 122)" /><ellipse cx="134" cy="146" rx="9" ry="5" /><ellipse cx="158" cy="144" rx="8" ry="5" transform="rotate(40 158 144)" /></g>
            @break
        @case('pickle')
            <rect x="66" y="36" width="68" height="18" rx="6" fill="#086300" /><path d="M64 56h72l8 12v94a10 10 0 0 1-10 10H66a10 10 0 0 1-10-10V68Z" fill="#B4451C" />
            <g fill="#F5B82E"><path d="M72 82c10-5 22-2 22 7s-10 11-18 8-10-12-4-15ZM106 94c9-6 24-2 24 7s-12 11-21 8-8-12-3-15ZM80 118c10-5 22 0 22 9s-12 9-19 6-9-12-3-15ZM112 132c8-5 20-1 20 7s-10 9-17 7-8-11-3-14Z" /></g>
            <path d="M68 76v78" stroke="#fff" stroke-opacity=".28" stroke-width="6" stroke-linecap="round" />
            @break
        @case('gur')
            <path d="M30 128c0-9 32-16 70-16s70 7 70 16v26c0 10-32 18-70 18s-70-8-70-18Z" fill="#7A3E0E" /><ellipse cx="100" cy="128" rx="70" ry="16" fill="#A15F22" />
            <path d="M52 88c0-7 22-13 50-13s50 6 50 13v26c0 8-22 14-50 14s-50-6-50-14Z" fill="#8A4B12" /><ellipse cx="102" cy="88" rx="50" ry="13" fill="#B87333" /><path d="M76 86c12-4 28-5 42-2" fill="none" stroke="#E0A052" stroke-width="4" stroke-linecap="round" />
            @break
        @case('bottle')
            <rect x="84" y="26" width="32" height="16" rx="4" fill="#086300" /><path d="M87 42h26v16l17 20v84a10 10 0 0 1-10 10H80a10 10 0 0 1-10-10V78l17-20Z" fill="#E5A41F" />
            <rect x="70" y="100" width="60" height="42" fill="#FFFDF6" /><path d="M100 134v-22m0 6c-8 0-11-4-11-9 7 0 11 3 11 9Zm0 6c8 0 11-4 11-9-7 0-11 3-11 9Z" fill="#6FA84F" stroke="#097F00" stroke-width="2" /><path d="M80 82v10M80 150v10" stroke="#fff" stroke-opacity=".5" stroke-width="6" stroke-linecap="round" />
            @break
        @case('ghee')
            <rect x="54" y="60" width="92" height="18" rx="6" fill="#8A4B12" /><path d="M52 80h96v80a12 12 0 0 1-12 12H64a12 12 0 0 1-12-12Z" fill="#F7D774" />
            <rect x="52" y="104" width="96" height="40" fill="#FFFDF6" /><path d="M100 112c8 9 11 13 11 18a11 11 0 0 1-22 0c0-5 3-9 11-18Z" fill="#F5B82E" /><path d="M62 88v8M62 152v8" stroke="#fff" stroke-opacity=".7" stroke-width="6" stroke-linecap="round" />
            @break
        @default
            <rect x="58" y="42" width="84" height="20" rx="6" fill="#086300" /><path d="M54 66h92a6 6 0 0 1 6 6v88a12 12 0 0 1-12 12H60a12 12 0 0 1-12-12V72a6 6 0 0 1 6-6Z" fill="#D08A14" />
            <rect x="48" y="96" width="104" height="44" fill="#FFFDF6" /><path d="m100 102 13 7.500v15L100 132l-13-7.500v-15Z" fill="#F5B82E" /><path d="M60 78v10M60 150v8" stroke="#fff" stroke-opacity=".5" stroke-width="6" stroke-linecap="round" />
    @endswitch
</svg>

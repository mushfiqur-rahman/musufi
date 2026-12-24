{{-- Structured data for search engines. The flags stop text from closing the script tag. --}}
@props(['data'])
<script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_THROW_ON_ERROR) !!}</script>

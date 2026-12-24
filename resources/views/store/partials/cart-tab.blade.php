{{-- Only on screens with enough space beside the products, so it never covers a button. --}}
<button type="button" data-open="cart-drawer" class="fixed top-1/3 right-0 z-20 hidden w-18 overflow-hidden rounded-l-lg bg-white text-center text-xs font-medium shadow-lg 2xl:block" aria-label="{{ __('Your cart') }}">
    <span class="block bg-green-700 py-2 text-white"><span class="block text-lg"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span><span data-cart-count>{{ num($cart->count()) }}</span> {{ __('Items') }}</span>
    <span class="block py-2 text-sm font-semibold text-green-800" data-cart-subtotal>{{ taka($cart->subtotal()) }}</span>
</button>

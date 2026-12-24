import { send } from '../lib/http';
import { toast } from '../lib/toast';
import { trackAd } from './pixel';

function show(state) {
    document.querySelectorAll('[data-cart-count]').forEach((el) => (el.textContent = state.count));
    document.querySelectorAll('[data-cart-subtotal]').forEach((el) => (el.textContent = state.subtotal));
    // The HTML comes from our own server, where Blade has escaped it.
    document.querySelectorAll('[data-cart-lines]').forEach((el) => (el.innerHTML = state.html));
}

/** Shows the new cart, what happened, and the drawer after something was added. */
function report({ ok, body }, added) {
    if (body.html !== undefined) show(body);
    toast(body.message);
    trackAd(body.ad);
    const drawer = document.getElementById('cart-drawer');
    if (ok && added && drawer && !drawer.open) drawer.showModal();
}

/** For a script. The answer says if it worked and what is in the cart now. */
export async function addToCart(data) {
    const result = await send(document.body.dataset.cartAdd, { method: 'POST', data });
    report(result, true);

    return result;
}

/** Adding, changing and removing without a page load. The same forms work without scripts too. */
export function setUpCart() {
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-cart-form]');
        if (!form || event.submitter?.name === 'buy_now') return;
        event.preventDefault();

        const fields = new FormData(form, event.submitter);
        const method = fields.get('_method') ?? 'POST';
        const data = Object.fromEntries([...fields].filter(([key]) => !key.startsWith('_')));
        if (event.submitter) event.submitter.disabled = true;
        const result = await send(form.action, { method, data });
        if (event.submitter) event.submitter.disabled = false;

        report(result, method === 'POST');
    });

    // After the Back button the browser shows an old copy of the page with an old cart.
    window.addEventListener('pageshow', async (event) => {
        if (!event.persisted) return;
        const { ok, body } = await send(document.body.dataset.cartUrl);
        if (ok) show(body);
    });
}

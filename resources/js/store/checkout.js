import { send } from '../lib/http';

/** Checkout: live totals, coupon check, saved addresses and the payment number. */
export function setUpCheckout() {
    const form = document.querySelector('[data-checkout]');
    if (!form) return;
    const find = (name) => form.querySelector(`[data-${name}]`);
    let latest = 0;

    const refresh = async () => {
        const turn = ++latest;
        const { ok, body } = await send(form.dataset.checkout, {
            method: 'POST',
            data: { district_id: form.district_id.value || null, coupon: form.coupon.value || null },
        });
        if (!ok || turn !== latest) return; // A newer answer is on its way.
        find('subtotal').textContent = body.subtotal;
        find('delivery').textContent = body.delivery ?? find('delivery').dataset.empty;
        find('discount').textContent = body.discount ?? '';
        find('discount-row').classList.toggle('hidden', !body.discount);
        find('total').textContent = body.total;
        find('coupon-error').textContent = body.coupon_error ?? '';
        find('area-error').textContent = body.area_error ?? '';
        find('area-error').classList.toggle('hidden', !body.area_error);
    };

    form.district_id.addEventListener('change', refresh);
    find('apply').addEventListener('click', refresh);
    form.coupon.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        refresh();
    });

    const showPayment = () => {
        const chosen = form.querySelector('[name="payment_method"]:checked');
        form.querySelectorAll('[data-pay]').forEach((box) => box.classList.toggle('hidden', box.dataset.pay !== chosen?.value));
        const needsRef = Boolean(chosen && 'needsRef' in chosen.dataset);
        find('ref').classList.toggle('hidden', !needsRef);
        form.payment_ref.required = needsRef;
    };
    form.querySelectorAll('[name="payment_method"]').forEach((radio) => radio.addEventListener('change', showPayment));

    form.querySelectorAll('[data-address]').forEach((button) =>
        button.addEventListener('click', async () => {
            const address = JSON.parse(button.dataset.address);
            ['name', 'phone', 'line', 'district_id'].forEach((key) => (form[key].value = address[key]));
            const { ok, body } = await send(`${form.district_id.dataset.district}/${address.district_id}`);
            if (ok) {
                form.upazila_id.length = 1;
                body.forEach(([id, name]) => form.upazila_id.add(new Option(name, id)));
                form.upazila_id.value = address.upazila_id;
            }
            refresh();
        }),
    );

    // Stops a double click from sending two orders.
    form.addEventListener('submit', () => setTimeout(() => (find('place').disabled = true)));
    window.addEventListener('pageshow', () => (find('place').disabled = false));

    showPayment();
    refresh();
}

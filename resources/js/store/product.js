/** Product page: size choice, quantity buttons and photos. */
export function setUpProduct() {
    const root = document.querySelector('[data-product]');
    if (!root) return;
    const find = (name) => root.querySelector(`[data-${name}]`);
    const qty = find('qty');

    const clamp = () => {
        const max = Number(qty.max) || 1;
        qty.value = Math.min(max, Math.max(1, Number(qty.value) || 1));
    };

    const choose = (radio) => {
        const { price, old, saving, max } = radio.dataset;
        find('price').textContent = price;
        find('old').textContent = old;
        find('saving').textContent = saving;
        find('saving').classList.toggle('hidden', !saving);
        qty.max = max;
        clamp();
        const soldOut = Number(max) === 0;
        root.querySelectorAll('[data-buy]').forEach((button) => (button.disabled = soldOut));
        find('sold-out').classList.toggle('hidden', !soldOut);
    };

    root.querySelectorAll('[name="variant_id"]').forEach((radio) => radio.addEventListener('change', () => choose(radio)));
    root.querySelectorAll('[data-step]').forEach((button) =>
        button.addEventListener('click', () => {
            qty.value = Number(qty.value) + Number(button.dataset.step);
            clamp();
        }),
    );
    qty.addEventListener('change', clamp);

    root.querySelectorAll('[data-photo]').forEach((button) =>
        button.addEventListener('click', () => {
            find('main-photo').src = button.dataset.photo;
            root.querySelectorAll('[data-photo]').forEach((b) => b.setAttribute('aria-current', b === button));
        }),
    );
}

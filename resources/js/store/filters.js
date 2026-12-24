/** The price slider, and a short address: choices that change nothing are left out of it. */
export function setUpFilters() {
    const form = document.querySelector('[data-filters]');
    if (!form) return;

    form.addEventListener('formdata', ({ formData }) => {
        for (const [name, value] of [...formData]) {
            const box = form.elements[name];
            const wholeRange = box?.type === 'range' && value === (name === 'min' ? box.min : box.max);
            if (value === '' || wholeRange) formData.delete(name);
        }
    });

    const range = form.querySelector('[data-price-range]');
    if (!range) return;
    const [from, to] = range.querySelectorAll('input');
    const line = from.parentElement;
    const taka = (n) => `৳${Number(n).toLocaleString(document.documentElement.lang === 'bn' ? 'bn-BD' : 'en-IN')}`;

    const show = () => {
        range.querySelector('[data-from]').textContent = taka(from.value);
        range.querySelector('[data-to]').textContent = taka(to.value);
        line.style.setProperty('--from', `${(from.value / from.max) * 100}%`);
        line.style.setProperty('--to', `${(to.value / to.max) * 100}%`);
        // With both at the right end, the left handle has to be on top or it could never be moved back.
        from.style.zIndex = Number(from.value) > from.max / 2 ? 2 : 0;
    };
    from.addEventListener('input', () => {
        if (Number(from.value) > Number(to.value)) from.value = to.value;
        show();
    });
    to.addEventListener('input', () => {
        if (Number(to.value) < Number(from.value)) to.value = from.value;
        show();
    });
    [from, to].forEach((box) => box.addEventListener('change', () => form.requestSubmit()));
    show();
}

/** A short message at the bottom of the screen, read out by screen readers. */
export function toast(message) {
    const box = document.querySelector('[data-toast]');
    if (!box || !message) return;
    box.textContent = message;
    box.classList.remove('hidden');
    clearTimeout(box.timer);
    box.timer = setTimeout(() => box.classList.add('hidden'), 3500);
}

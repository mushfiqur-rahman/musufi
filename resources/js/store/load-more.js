/** "Load more" adds the next products under the ones on the page. Without scripts it is a link to all products. */
export function setUpLoadMore() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-load-more]');
        if (!button) return;
        event.preventDefault();
        if (button.ariaBusy === 'true') return;
        button.ariaBusy = 'true';

        const response = await fetch(button.dataset.loadMore).catch(() => null);
        if (!response?.ok) {
            window.location.href = button.href;
            return;
        }
        const place = button.parentElement;
        const last = place.previousElementSibling;
        // The HTML comes from our own server, where Blade has escaped it.
        place.insertAdjacentHTML('afterend', await response.text());
        place.remove();
        last.nextElementSibling?.querySelector('h3 a')?.focus({ preventScroll: true });
    });
}

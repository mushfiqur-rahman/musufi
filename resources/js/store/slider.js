/**
 * Arrows and dots for the scrolling rows. Touch screens simply swipe.
 * Arrows in data-slider-buttons and the dots hide while everything already fits.
 */
export function setUpSliders() {
    document.querySelectorAll('[data-slider]').forEach((box) => {
        const row = box.querySelector('.slider');
        const fits = () => row.scrollWidth <= row.clientWidth + 4;
        const move = (direction) => {
            const end = row.scrollLeft + row.clientWidth >= row.scrollWidth - 4;
            const left = direction > 0 && end ? 0 : row.scrollLeft + direction * row.clientWidth;
            row.scrollTo({ left: direction < 0 && row.scrollLeft < 4 ? row.scrollWidth : left });
        };
        box.querySelectorAll('[data-move]').forEach((button) =>
            button.addEventListener('click', () => move(Number(button.dataset.move))),
        );

        const buttons = box.querySelectorAll('[data-slider-buttons]');
        const drawDots = setUpDots(row, box.querySelector('[data-slider-dots]'), fits);
        new ResizeObserver(() => {
            buttons.forEach((el) => el.classList.toggle('invisible', fits()));
            drawDots();
        }).observe(row);
    });
}

/** One dot for each screenful. Returns a function that draws them again after a change of size. */
function setUpDots(row, holder, fits) {
    if (!holder) return () => {};

    const mark = () => {
        const way = row.scrollWidth - row.clientWidth;
        const now = way > 0 ? Math.round((row.scrollLeft / way) * (holder.children.length - 1)) : 0;
        [...holder.children].forEach((dot, i) => dot.setAttribute('aria-current', String(i === now)));
    };
    row.addEventListener('scroll', mark, { passive: true });

    return () => {
        const count = fits() ? 0 : Math.ceil(row.scrollWidth / row.clientWidth - 0.05);
        if (count !== holder.children.length) {
            holder.replaceChildren(
                ...Array.from({ length: count }, (_, i) => {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'slider-dot';
                    dot.setAttribute('aria-label', `${holder.dataset.sliderDots} ${i + 1}`);
                    dot.addEventListener('click', () => {
                        const way = row.scrollWidth - row.clientWidth;
                        row.scrollTo({ left: (way * i) / (count - 1) });
                    });
                    return dot;
                }),
            );
        }
        mark();
    };
}

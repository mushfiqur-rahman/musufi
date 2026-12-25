import { setUpAreas } from './lib/areas';
import { setUpConfirms, setUpDialogs } from './lib/dialogs';
import { setUpPasswordButtons } from './lib/passwords';

setUpDialogs();
setUpConfirms();
setUpAreas();
setUpPasswordButtons();

// Lists that grow: sizes, facts, questions, order lines. The blank row is in a <template>.
document.querySelectorAll('[data-rows]').forEach((box) => {
    const list = box.querySelector('[data-row-list]');
    const template = box.querySelector('template');
    let next = list.children.length;
    box.addEventListener('click', (event) => {
        if (event.target.closest('[data-add-row]')) {
            list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', next++));
            list.lastElementChild.querySelector('input, select, textarea')?.focus();
        }
        event.target.closest('[data-remove-row]')?.closest('[data-row]').remove();
    });
});

document.querySelector('[data-tick-all]')?.addEventListener('change', (event) => {
    document.querySelectorAll('[data-tick]').forEach((box) => (box.checked = event.target.checked));
});

document.querySelectorAll('[data-copy]').forEach((button) =>
    button.addEventListener('click', async () => {
        await navigator.clipboard.writeText(document.getElementById(button.dataset.copy).value);
        button.textContent = 'Copied';
    }),
);

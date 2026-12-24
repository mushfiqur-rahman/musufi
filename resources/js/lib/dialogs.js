/** Opens and closes <dialog> elements: data-open="id" and data-close. */
export function setUpDialogs() {
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open]');
        if (opener) {
            event.preventDefault();
            document.getElementById(opener.dataset.open)?.showModal();
            return;
        }
        const dialog = event.target.closest('dialog');
        // A click on the dialog itself, not on its content, is a click on the backdrop.
        if (dialog && (event.target === dialog || event.target.closest('[data-close]'))) dialog.close();
    });
}

/** Asks before a form with data-confirm="question" is sent. */
export function setUpConfirms() {
    document.addEventListener('submit', (event) => {
        const question = event.target.dataset.confirm;
        if (question && !window.confirm(question)) event.preventDefault();
    });
}

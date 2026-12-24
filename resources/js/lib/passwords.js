/** The eye button in a password box: data-show-password="id of the box". */
export function setUpPasswordButtons() {
    document.querySelectorAll('[data-show-password]').forEach((button) => {
        const box = document.getElementById(button.dataset.showPassword);
        button.addEventListener('click', () => {
            const show = box.type === 'password';
            box.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', show);
            button.querySelector('i').className = `fa-regular ${show ? 'fa-eye-slash' : 'fa-eye'}`;
        });
        // Hidden again before sending, so the browser does not keep it as ordinary text.
        box.form.addEventListener('submit', () => (box.type = 'password'));
    });
}

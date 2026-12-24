import { send } from './http';

/** Fills the upazila list when the district changes. */
export function setUpAreas() {
    document.querySelectorAll('[data-district]').forEach((district) => {
        const upazila = district.form.querySelector('[data-upazila]');
        district.addEventListener('change', async () => {
            upazila.length = 1; // Keeps the "choose" line.
            upazila.disabled = true;
            if (!district.value) return;
            const { ok, body } = await send(`${district.dataset.district}/${district.value}`);
            if (ok) body.forEach(([id, name]) => upazila.add(new Option(name, id)));
            upazila.disabled = false;
        });
    });
}

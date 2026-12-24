const token = () => document.querySelector('meta[name="csrf-token"]').content;

/** Sends a form-style request and returns the JSON answer with an `ok` flag. */
export async function send(url, { method = 'GET', data = null } = {}) {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': token(),
            ...(data ? { 'Content-Type': 'application/json' } : {}),
        },
        body: data ? JSON.stringify(data) : null,
    });
    // The page is older than the login session, so its security token is out of date.
    if (response.status === 419) window.location.reload();

    return { ok: response.ok, body: await response.json().catch(() => ({})) };
}

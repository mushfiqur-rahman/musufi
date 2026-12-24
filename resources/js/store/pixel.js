/**
 * Facebook's pixel. The page only has the "fb-pixel" tag when the owner switched
 * it on and the visitor agreed. The server sends the same events with the same
 * id, so Facebook counts each one once. See App\Services\AdTracking.
 */
export function setUpPixel() {
    const pixel = document.querySelector('meta[name="fb-pixel"]')?.content;
    if (!pixel) return;

    // Calls wait in a queue until Facebook's script has loaded.
    const fbq = function (...args) {
        if (fbq.callMethod) fbq.callMethod(...args);
        else fbq.queue.push(args);
    };
    Object.assign(fbq, { push: fbq, loaded: true, version: '2.0', queue: [], disablePushState: true });
    window.fbq = fbq;
    window._fbq = fbq;
    const script = document.createElement('script');
    script.async = true;
    script.src = 'https://connect.facebook.net/en_US/fbevents.js';
    document.head.append(script);

    // Without this it also reads buttons and forms by itself.
    fbq('set', 'autoConfig', false, pixel);
    fbq('init', pixel);
    fbq('track', 'PageView');
    const event = document.querySelector('meta[name="ad-event"]')?.content;
    if (event) trackAd(JSON.parse(event));
}

/** @param {{name: string, id: string, data: object} | null | undefined} event Made by the server. */
export function trackAd(event) {
    if (event && window.fbq) window.fbq('track', event.name, event.data, { eventID: event.id });
}

/* ICARS.http: fetch wrapper for calling the PHP API (JSON in/out, CSRF header, uniform errors). */
(function (ICARS) {
    'use strict';

    async function request(path, { method = 'GET', body = null } = {}) {
        const headers = { 'Accept': 'application/json', 'X-CSRF-Token': ICARS.csrfToken() };
        const options = { method, headers, credentials: 'same-origin' };

        if (body instanceof FormData) {
            options.body = body;                       // browser sets multipart boundary
        } else if (body !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        let response;
        try {
            response = await fetch(ICARS.url(path), options);
        } catch (networkError) {
            throw Object.assign(new Error('Network error. Is the server running?'), { status: 0 });
        }

        let payload = null;
        try { payload = await response.json(); } catch (_) { /* non-JSON response */ }

        if (!response.ok || !payload || payload.success === false) {
            const message = payload?.message || 'Request failed (' + response.status + ').';
            throw Object.assign(new Error(message), { status: response.status, payload });
        }
        return payload;
    }

    ICARS.http = {
        request,
        get:  (path) => request(path),
        post: (path, body) => request(path, { method: 'POST', body }),
    };
})(window.ICARS);

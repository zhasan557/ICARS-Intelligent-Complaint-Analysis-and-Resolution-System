/* ICARS core namespace: shared config read from <meta> tags (no inline JS, CSP-safe). */
window.ICARS = window.ICARS || {};

(function (ICARS) {
    'use strict';

    const meta = (name) => document.querySelector('meta[name="' + name + '"]')?.getAttribute('content') || '';

    ICARS.baseUrl = meta('base-url');
    ICARS.csrfToken = () => meta('csrf-token');
    ICARS.url = (path) => ICARS.baseUrl + '/' + String(path).replace(/^\/+/, '');

    ICARS.escapeHtml = (value) =>
        String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    /** Safe DOM builder: text is always inserted as text nodes (never innerHTML). */
    ICARS.el = (tag, props = {}, ...kids) => {
        const node = document.createElement(tag);
        for (const [k, v] of Object.entries(props)) {
            if (v === null || v === undefined || v === false) continue;
            if (k === 'class') node.className = v;
            else if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
            else node.setAttribute(k, v === true ? '' : v);
        }
        kids.flat().forEach((c) => node.append(c instanceof Node ? c : document.createTextNode(c ?? '')));
        return node;
    };
})(window.ICARS);

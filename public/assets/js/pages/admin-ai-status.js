/* Admin > AI Status: runs the connection test and a sample analysis through the PHP API. The browser never sees the API key. */
document.addEventListener('DOMContentLoaded', () => {
    const { http, validate } = ICARS;
    const panel = document.getElementById('ai-test-panel');
    if (!panel) return;

    const $ = (id) => document.getElementById(id);
    const statusBox = $('ai-test-status');
    const resultBox = $('ai-test-result');
    const buttons = [$('btn-ping'), $('btn-analyze')];

    function show(kind, message) {
        statusBox.className = 'alert alert-' + kind + ' mt-3 mb-2 small';
        statusBox.textContent = message;                          // textContent: server text is never parsed as HTML
    }

    async function run(payload, label) {
        buttons.forEach((b) => { b.disabled = true; });
        resultBox.classList.add('d-none');
        show('info', label + '…');
        try {
            const res = await http.post('api/admin/ai/test.php', payload);
            show('success', 'Success. ' + res.meta.provider + ' / ' + res.meta.model + ' answered in ' + res.meta.latency_ms + ' ms (attempts: ' + res.meta.attempts + ').');
            resultBox.textContent = JSON.stringify(res.data, null, 2);
            resultBox.classList.remove('d-none');
        } catch (err) {
            const e = err.payload?.error;
            if (err.payload?.errors) {
                validate.showServerErrors($('analyze-form'), err.payload.errors);
                show('danger', err.message);
            } else if (e) {
                const detail = e.detail ? ' Detail: ' + (Array.isArray(e.detail) ? e.detail.join(' ') : e.detail) : '';
                show('danger', e.message + ' [' + e.code + (e.retryable ? ', can be retried later' : '') + ']' + detail);
            } else {
                show('danger', err.message);
            }
        } finally {
            buttons.forEach((b) => { b.disabled = false; });
        }
    }

    $('btn-ping').addEventListener('click', () => run({ action: 'ping' }, 'Contacting the AI provider'));
    $('btn-refresh').addEventListener('click', () => window.location.reload());
    $('analyze-form').addEventListener('submit', (e) => {
        e.preventDefault();
        const form = e.target;
        if (!validate.form(form)) return;
        const f = form.elements;                      // NOT form.title: that is the element's built-in title attribute
        run({ action: 'analyze', title: f.title.value, description: f.description.value, location: f.location.value }, 'Analysing the sample complaint');
    });
});

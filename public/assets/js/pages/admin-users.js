/* Admin > User Management (Milestone 2). All server data is rendered via textContent (XSS-safe). */
document.addEventListener('DOMContentLoaded', () => {
    const { el, http, validate, ui } = ICARS;
    const app = document.getElementById('users-app');
    if (!app) return;

    const selfId = Number(app.dataset.selfId);
    const $ = (id) => document.getElementById(id);
    const state = { page: 1, q: '', role: '', status: '', pages: 1 };
    let meta = null;

    const modal = $('userModal');
    const form = $('user-form');
    const formAlert = $('user-form-alert');
    let editing = null;

    /* ---------- List ---------- */
    async function load() {
        const body = $('users-body');
        try {
            const qs = new URLSearchParams({ page: state.page, q: state.q, role: state.role, status: state.status });
            const { data } = await http.get('api/admin/users/list.php?' + qs);
            if (!meta) initMeta(data.meta);
            state.pages = Math.max(1, Math.ceil(data.total / data.per_page));
            render(data);
        } catch (err) {
            body.replaceChildren(el('tr', {}, el('td', { colspan: 6, class: 'text-center text-danger py-4' }, err.message)));
        }
    }

    function initMeta(m) {
        meta = m;
        m.roles.forEach((r) => {
            $('filter-role').append(el('option', { value: r }, cap(r)));
            $('f-role').append(el('option', { value: r }, cap(r)));
        });
        $('f-department_id').append(el('option', { value: '' }, 'Select department…'));
        m.departments.forEach((d) => $('f-department_id').append(el('option', { value: d.id }, d.name)));
    }

    const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
    const roleBadge = { admin: 'text-bg-danger', staff: 'text-bg-info', user: 'text-bg-secondary' };

    function render(data) {
        const rows = data.users.map((u) => el('tr', {},
            el('td', {}, el('div', { class: 'fw-semibold' }, u.full_name), el('div', { class: 'small text-muted' }, u.email)),
            el('td', {}, el('span', { class: 'badge ' + (roleBadge[u.role] || 'text-bg-secondary') }, cap(u.role))),
            el('td', {}, u.department_name || '—'),
            el('td', {}, el('span', { class: 'badge ' + (u.is_active ? 'text-bg-success' : 'text-bg-warning') }, u.is_active ? 'Active' : 'Inactive')),
            el('td', { class: 'small text-muted' }, u.last_login_at || 'Never'),
            el('td', { class: 'text-end text-nowrap' },
                el('button', { class: 'btn btn-sm btn-outline-primary me-1', onclick: () => openEdit(u) }, 'Edit'),
                el('button', {
                    class: 'btn btn-sm ' + (u.is_active ? 'btn-outline-danger' : 'btn-outline-success'),
                    disabled: u.id === selfId,
                    title: u.id === selfId ? 'You cannot change your own status' : null,
                    onclick: () => toggle(u),
                }, u.is_active ? 'Deactivate' : 'Activate'))));

        $('users-body').replaceChildren(...(rows.length ? rows :
            [el('tr', {}, el('td', { colspan: 6, class: 'text-center text-muted py-4' }, 'No users found.'))]));
        $('users-summary').textContent = data.total + ' user(s) · page ' + data.page + ' of ' + state.pages;
        $('btn-prev').disabled = data.page <= 1;
        $('btn-next').disabled = data.page >= state.pages;
    }

    /* ---------- Filters ---------- */
    let timer;
    $('filter-q').addEventListener('input', (e) => {
        clearTimeout(timer);
        timer = setTimeout(() => { state.q = e.target.value.trim(); state.page = 1; load(); }, 300);
    });
    $('filter-role').addEventListener('change', (e) => { state.role = e.target.value; state.page = 1; load(); });
    $('filter-status').addEventListener('change', (e) => { state.status = e.target.value; state.page = 1; load(); });
    $('filter-form').addEventListener('submit', (e) => e.preventDefault());
    $('btn-prev').addEventListener('click', () => { if (state.page > 1) { state.page--; load(); } });
    $('btn-next').addEventListener('click', () => { if (state.page < state.pages) { state.page++; load(); } });

    /* ---------- Modal ---------- */
    function syncStaffFields() {
        const isStaff = $('f-role').value === 'staff';
        $('staff-fields').classList.toggle('d-none', !isStaff);
        $('f-department_id').dataset.rules = isStaff ? 'required' : '';
    }
    $('f-role').addEventListener('change', syncStaffFields);

    function prepare(title) {
        validate.reset(form);
        form.reset();
        formAlert.classList.add('d-none');
        $('userModalTitle').textContent = title;
    }

    function openCreate() {
        editing = null;
        prepare('Add user');
        form.elements.id.value = '';
        form.elements.email.disabled = false;
        form.elements.password.dataset.rules = 'required|password|max_bytes:72';
        form.elements.password.closest('.mb-3').querySelector('.form-text')?.remove();
        form.elements.role.value = 'user';
        form.elements.is_active.checked = true;
        syncStaffFields();
        openModal();
    }

    function openEdit(u) {
        editing = u;
        prepare('Edit user');
        form.elements.id.value = u.id;
        form.elements.full_name.value = u.full_name;
        form.elements.email.value = u.email;
        form.elements.email.disabled = true;              // email is not changeable here
        form.elements.phone.value = u.phone || '';
        form.elements.role.value = u.role;
        form.elements.department_id.value = u.department_id || '';
        form.elements.job_title.value = u.job_title || '';
        form.elements.is_active.checked = u.is_active;
        form.elements.is_active.disabled = u.id === selfId;
        form.elements.role.disabled = u.id === selfId;     // server enforces this too
        form.elements.password.dataset.rules = 'password|max_bytes:72';
        const pw = form.elements.password.closest('.mb-3');
        if (!pw.querySelector('.form-text')) pw.append(el('div', { class: 'form-text' }, 'Leave blank to keep the current password. Setting one signs the user out everywhere.'));
        syncStaffFields();
        openModal();
    }

    function openModal() {
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        $('modal-backdrop').hidden = false;
        form.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
    }

    function closeModal() {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
        $('modal-backdrop').hidden = true;
        form.elements.role.disabled = false;
        form.elements.is_active.disabled = false;
    }

    modal.querySelectorAll('[data-modal-close]').forEach((button) => button.addEventListener('click', closeModal));
    modal.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && modal.classList.contains('show')) closeModal(); });

    $('btn-add-user').addEventListener('click', openCreate);
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        formAlert.classList.add('d-none');
        if (!validate.form(form)) return;

        const f = form.elements;
        const payload = {
            id: Number(f.id.value) || 0,
            full_name: f.full_name.value, email: f.email.value, phone: f.phone.value,
            role: f.role.value, department_id: f.department_id.value ? Number(f.department_id.value) : null,
            job_title: f.job_title.value, password: f.password.value, is_active: f.is_active.checked,
        };
        if (editing && editing.id === selfId) { payload.role = editing.role; payload.is_active = true; }

        const btn = $('btn-save-user');
        btn.disabled = true;
        try {
            const res = await http.post(editing ? 'api/admin/users/update.php' : 'api/admin/users/create.php', payload);
            closeModal();
            ui.showAlert('success', res.message);
            load();
        } catch (err) {
            if (err.payload?.errors) validate.showServerErrors(form, err.payload.errors, formAlert);
            else { formAlert.textContent = err.message; formAlert.classList.remove('d-none'); }
        } finally {
            btn.disabled = false;
        }
    });

    async function toggle(u) {
        const verb = u.is_active ? 'deactivate' : 'activate';
        if (!window.confirm('Are you sure you want to ' + verb + ' ' + u.full_name + '?')) return;
        try {
            const res = await http.post('api/admin/users/set-status.php', { id: u.id, is_active: !u.is_active });
            ui.showAlert('success', res.message);
            load();
        } catch (err) {
            ui.showAlert('danger', err.message);
        }
    }

    load();
});

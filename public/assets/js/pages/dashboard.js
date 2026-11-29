/* Dashboard (all roles, Milestone 1): proves JavaScript -> PHP -> MySQL works. */
document.addEventListener('DOMContentLoaded', async () => {
    const status = document.getElementById('health-status');
    const detail = document.getElementById('health-detail');
    if (!status) return;

    try {
        const res = await ICARS.http.get('api/health.php');
        status.textContent = 'Online';
        status.className = 'fw-semibold text-success';
        detail.textContent = 'Database: ' + res.data.database;
    } catch (err) {
        status.textContent = 'Problem detected';
        status.className = 'fw-semibold text-danger';
        detail.textContent = err.message;
    }
});

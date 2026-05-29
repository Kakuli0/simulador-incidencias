//Lee los datos del dashboard desde el JSON embebido en la vista
window.datosDashboard = (function () {
    const el = document.getElementById('dashboard-data');
    if (!el) {
        return {};
    }
    try {
        return JSON.parse(el.textContent);
    } catch (e) {
        console.error('Error al parsear datos del dashboard:', e);
        return {};
    }
})();

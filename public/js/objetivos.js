/**
 * @author Alonso Coronado Alcalde
 * Lógica JS para la vista de gestión de objetivos
 */

//Meses en español para mostrar en el modal
const meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
               'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

/**
 * Abre el modal de edición y rellena los campos con los datos del objetivo
 * @param {Object} objetivo - Datos del objetivo a editar
 */
function abrirModalEditar(objetivo) {
    //Construye la URL del formulario con el ID del objetivo
    const baseUrl = window.location.origin + '/gestion/objetivos/';
    document.getElementById('form-editar').action = baseUrl + objetivo.id;

    //Rellena los campos del formulario
    document.getElementById('edit-nombre').value   = objetivo.nombre;
    document.getElementById('edit-objetivo').value = objetivo.objetivo;
    document.getElementById('edit-valor').value    = objetivo.valor;
    document.getElementById('edit-mes').value      = objetivo.mes;
    document.getElementById('edit-anio').value     = objetivo.anio;

    //Muestra el modal
    document.getElementById('modal-editar').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

/**
 * Cierra el modal de edición
 */
function cerrarModal() {
    document.getElementById('modal-editar').style.display = 'none';
    document.body.style.overflow = '';
}

//Cierra el modal al hacer click en el overlay (fuera del modal)
document.addEventListener('DOMContentLoaded', function () {
    const overlay = document.getElementById('modal-editar');
    if (overlay) {
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                cerrarModal();
            }
        });
    }

    //Cierra el modal con la tecla Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            cerrarModal();
        }
    });
});

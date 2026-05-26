//Cierra el mensaje flash despues de 4 segundos
setTimeout(() => {
    const msg = document.getElementById('flash-message');
    if (msg) msg.style.display = 'none';
}, 4000);

// Carga la paginación de modos via AJAX
async function loadModosPage(page, dificultad) {
    const container = document.getElementById('modos-container');
    const paginationContainer = document.getElementById('pagination-container');
    
    // Si no se proporciona dificultad, usamos la del filtro actual
    if (dificultad === undefined) {
        dificultad = new URLSearchParams(window.location.search).get('dificultad') || '';
    }
    
    try {
        const response = await fetch(`/gestion/configurar_simulacros?page=${page}&dificultad=${dificultad}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        
        if (!response.ok) throw new Error('Error al cargar los modos');
        const data = await response.json();
        
        // Actualizar container de modos
        container.innerHTML = data.html;
        
        // Actualizar paginación
        if (typeof data.pagination === 'string') {
            paginationContainer.innerHTML = data.pagination;
        } else {
            console.error('Pagination data is not a string:', data.pagination);
        }
        
        // Actualizar URL del navegador sin recargar
        const newUrl = `/gestion/configurar_simulacros?page=${page}${dificultad ? '&dificultad=' + encodeURIComponent(dificultad) : ''}`;
        window.history.pushState({ page, dificultad }, '', newUrl);
        
        // Re-adjuntar event listeners a los links de paginación
        attachPaginationListeners();
    } catch (error) {
        console.error('Error:', error);
        alert('Error al cargar los simulacros');
    }
}

// Adjunta event listeners a los links de paginación
function attachPaginationListeners() {
    document.querySelectorAll('#pagination-container a[href*="?page="]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const url = new URL(link.href);
            const page = url.searchParams.get('page');
            const dificultad = new URLSearchParams(window.location.search).get('dificultad') || '';
            if (page) loadModosPage(page, dificultad);
        });
    });
}

// Elimina un modo de simulacro via AJAX
async function deleteModo(event, modoId) {
    event.stopPropagation(); // Prevenir que se abra el modal
    
    if (!confirm('¿Estás seguro de que quieres eliminar este modo de simulacro?')) {
        return;
    }
    
    try {
        const response = await fetch(`/gestion/configurar_simulacros/${modoId}`, {
            method: 'DELETE',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Content-Type': 'application/json'
            }
        });
        
        if (!response.ok) throw new Error('Error al eliminar');
        
        // Recargar la lista de modos
        const dificultad = document.getElementById('dificultad')?.value || '';
        await loadModosPage(1, dificultad);
        
        // Mostrar notificación de éxito
        showFlashMessage('Modo eliminado correctamente.', 'success');
    } catch (error) {
        console.error('Error:', error);
        alert('Error al eliminar el modo');
    }
}

// Guarda un nuevo modo de simulacro via AJAX
async function saveNewModo() {
    const form = document.getElementById('configModoForm');
    const loadingModal = document.getElementById('loadingModal');
    const title = loadingModal.querySelector('h3');
    const desc = loadingModal.querySelector('p');
    
    // Validar campos requeridos
    if (!form.checkValidity()) {
        alert('Por favor, rellena todos los campos requeridos.');
        return;
    }
    
    // Mostrar modal de carga
    if (loadingModal) {
        if (title) title.innerText = 'Guardando Simulacro';
        if (desc) desc.innerText = 'Se está guardando tu simulacro, por favor espera...';
        loadingModal.classList.remove('hidden');
        loadingModal.classList.add('flex');
    }
    
    try {
        const formData = new FormData(form);
        
        const response = await fetch('/gestion/configurar_simulacros', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: formData
        });
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Error al guardar el modo');
        }
        
        // Limpiar formulario
        form.reset();
        toggleFormType('voz');
        
        // Recargar la lista de modos
        const dificultad = document.getElementById('dificultad')?.value || '';
        await loadModosPage(1, dificultad);
        
        // Mostrar notificación de éxito
        showFlashMessage('Modo de simulacro creado correctamente.', 'success');
    } catch (error) {
        console.error('Error:', error);
        showFlashMessage(error.message || 'Error al guardar el modo', 'error');
    } finally {
        if (loadingModal) {
            loadingModal.classList.add('hidden');
            loadingModal.classList.remove('flex');
        }
    }
}

// Muestra un mensaje flash temporal
function showFlashMessage(message, type) {
    const container = document.querySelector('.max-w-7xl.mx-auto');
    const flashDiv = document.createElement('div');
    flashDiv.id = 'flash-message';
    flashDiv.className = type === 'success' 
        ? 'mb-6 p-4 bg-emerald-100 border border-emerald-400 text-emerald-800 rounded-lg text-center shadow-sm'
        : 'mb-6 p-4 bg-red-100 border border-red-400 text-red-800 rounded-lg text-center shadow-sm';
    flashDiv.innerText = message;
    
    const existingFlash = document.getElementById('flash-message');
    if (existingFlash) existingFlash.remove();
    
    container.insertBefore(flashDiv, container.firstChild);
    
    setTimeout(() => {
        flashDiv.style.display = 'none';
    }, 4000);
}

// Filtra los modos por dificultad via AJAX
async function filterByDificultad() {
    const dificultad = document.getElementById('dificultad').value;
    await loadModosPage(1, dificultad);
}

// Limpia el filtro y carga todos los modos
async function clearFilter() {
    document.getElementById('dificultad').value = '';
    await loadModosPage(1, '');
}

//Cierra el mensaje flash despues de 4 segundos
setTimeout(() => {
    const msg = document.getElementById('flash-message');
    if (msg) msg.style.display = 'none';
}, 4000);

//Cambia la visibilidad de los campos segun sea un simulacro de voz o texto
function toggleFormType(tipo) {
    const promptSection = document.getElementById('prompt_section');
    const textoOptions = document.getElementById('texto_options_container');
    const generateBtn = document.getElementById('generate_prompt_btn');
    const promptTextarea = document.getElementById('prompt_textarea');
    const infoText = document.getElementById('info_text');
    const datosExtras = document.getElementById('datos_extras');
    const tematicaSection = document.getElementById('tematica_section');

    //Si el tipo es voz, muestra el prompt y el boton de generar
    if (tipo === 'voz') {
        promptSection.classList.remove('hidden');
        generateBtn.classList.remove('hidden');
        textoOptions.classList.add('hidden');
        textoOptions.classList.remove('flex', 'flex-col');
        infoText.classList.add('hidden');
        datosExtras.classList.add('hidden');
        if (tematicaSection) tematicaSection.classList.remove('hidden');
        promptTextarea.required = true;
    } else { //Si el tipo es texto, muestra las opciones de texto y los datos extras
        promptSection.classList.add('hidden');
        generateBtn.classList.add('hidden'); // Ocultamos el botón de generar para texto
        textoOptions.classList.remove('hidden');
        textoOptions.classList.add('flex', 'flex-col');
        infoText.classList.remove('hidden');
        datosExtras.classList.remove('hidden');
        if (tematicaSection) tematicaSection.classList.add('hidden');
        promptTextarea.required = false;
        
        // Al cambiar a texto, nos aseguramos de que se vea la fuente seleccionada por defecto
        const fuenteSeleccionada = document.querySelector('input[name="fuente_contenido"]:checked');
        if (fuenteSeleccionada) toggleContentSource(fuenteSeleccionada.value);
    }
}

// Cambia la visibilidad de las secciones de origen de contenido para el simulacro de texto
function toggleContentSource(fuente) {
    const pdfDbSection = document.getElementById('pdf_database_section');
    const pdfPropioSection = document.getElementById('pdf_propio_section');
    const textSection = document.getElementById('text_section');

    // Ocultamos todas
    pdfDbSection.classList.add('hidden');
    pdfPropioSection.classList.add('hidden');
    textSection.classList.add('hidden');

    // Mostramos la seleccionada
    if (fuente === 'sistema') {
        pdfDbSection.classList.remove('hidden');
    } else if (fuente === 'propio') {
        pdfPropioSection.classList.remove('hidden');
    } else if (fuente === 'manual') {
        textSection.classList.remove('hidden');
    }
}

//Envia los datos recibidos a la IA para generar el prompt del simulacro
async function generatePrompt() {
    const btn = document.getElementById('generate_prompt_btn');
    const btnText = document.getElementById('btn_text');
    const textarea = document.getElementById('prompt_textarea');
    const textInput = document.getElementById('text_input');
    const promptSection = document.getElementById('prompt_section');
    const datosExtrasInput = document.getElementById('datos_extras_input');
    const loadingModal = document.getElementById('loadingModal');
    
    const nombre = document.getElementById('nombre_input').value;
    const descripcion = document.getElementById('descripcion_input').value;
    const dificultad = document.querySelector('input[name="dificultad"]:checked').value;
    const tipo = document.querySelector('input[name="tipo"]:checked').value;
    const pdfDbId = document.getElementById('pdf_db_id').value;
    
    //Si no se ha introducido un nombre o una descripcion, muestra un mensaje de error
    if (!nombre || !descripcion) {
        alert('Por favor, rellena el nombre y la descripción para generar un prompt.');
        return;
    }

    //Si el tipo es texto, se toma el contenido del textInput, si no, del textarea
    let promptContent = textarea.value;
    if (tipo === 'texto') {
        promptContent = textInput.value;
    }

    //Deshabilita el boton y cambia el texto a "Generando..."
    btn.disabled = true;
    btnText.innerText = 'Generando...';
    
    //Mostrar modal de carga con texto de generación
    if (loadingModal) {
        const title = loadingModal.querySelector('h3');
        const desc = loadingModal.querySelector('p');
        if (title) title.innerText = 'Generando Prompt';
        if (desc) desc.innerText = 'Se está diseñando tu simulacro, por favor espera...';
        
        loadingModal.classList.remove('hidden');
        loadingModal.classList.add('flex');
    }
    
    try {
        //Envia los datos al controlador para generar el prompt
        const response = await fetch("/gestion/generar_prompt?" + new URLSearchParams({
            nombre: nombre,
            descripcion: descripcion,
            dificultad: dificultad,
            tipo: tipo,
            prompt: promptContent,
            pdf_db_id: pdfDbId,
            datos_extras: datosExtrasInput.value
        }), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json(); //Convierte la respuesta a JSON

        //Si se genera el prompt, se muestra en el textarea
        if (data.prompt) {
            textarea.value = data.prompt;
            if (tipo === 'texto') {
                promptSection.classList.remove('hidden');
                alert('JSON del examen generado correctamente.');
            }
        } else {
            alert(data.error || 'Error al generar el prompt.');
        }
    } catch (error) { //En caso de error, muestra un mensaje de error
        console.error('Error:', error);
        alert('Error al contactar con el servidor.');
    } finally { //Finalmente, habilita el boton y cambia el texto a "Generar Prompt"
        btn.disabled = false;
        btnText.innerText = 'Generar Prompt';
        
        //Ocultar modal de carga
        if (loadingModal) {
            loadingModal.classList.add('hidden');
            loadingModal.classList.remove('flex');
        }
    }
}

//Abre el modal con los detalles de un modo de simulacro cargados via AJAX
async function openModoModal(modoId) {
    const modal = document.getElementById('modoModal');
    const titulo = document.getElementById('modal-titulo');
    const descripcion = document.getElementById('modal-descripcion');
    const promptDisplay = document.getElementById('modal-prompt');
    const diffBadge = document.getElementById('modal-dificultad-badge');
    const tipoBadge = document.getElementById('modal-tipo-badge');

    titulo.innerText = 'Cargando...';
    descripcion.innerText = '';
    promptDisplay.innerHTML = '';
    diffBadge.innerText = '...';
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    //Obtiene los datos del modo desde el servidor
    try {
        const response = await fetch(`/gestion/modos/${modoId}`);
        const modo = await response.json();

        titulo.innerText = modo.nombre;
        descripcion.innerText = modo.descripcion;
        tipoBadge.innerText = modo.tipo;
        diffBadge.innerText = modo.dificultad;

        //Si el modo es de tipo texto, se coge el texot en formato JSON y se muestra como si fuera un examen real
        if (modo.tipo === 'texto') {
            try {
                //Elimina los caracteres especiales del prompt
                const cleanJson = modo.prompt.replace(/^```json|```$/gm, '').trim();
                const data = JSON.parse(cleanJson);
                
                //Si el prompt es un array de preguntas, se muestra como si fuera un examen real
                if (data.preguntas && Array.isArray(data.preguntas)) {
                    let html = '<div class="space-y-6">';
                    data.preguntas.forEach((p, i) => {
                        html += `
                            <div class="border-b border-white/5 pb-2 last:border-0">
                                <p class="font-bold text-white mb-3 text-sm">${i + 1}. ${p.pregunta}</p>
                                <div class="grid grid-cols-1 gap-2 ml-4">
                        `;

                        //Muestra las opciones de respuesta
                        for (const [key, val] of Object.entries(p.opciones)) {
                            const isCorrect = key === p.respuesta_correcta;
                            html += `
                                <div class="text-xs flex items-center gap-2 ${isCorrect ? 'text-emerald-400 font-bold' : 'text-gray-400'}">
                                    <span class="w-6 py-0.5 rounded text-center ${isCorrect ? 'bg-emerald-500/20' : 'bg-white/5'}">${key}</span>
                                    <span>${val}</span>
                                    ${isCorrect ? '<svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>' : ''}
                                </div>
                            `;
                        }
                        html += `</div></div>`;
                    });
                    html += '</div>';
                    promptDisplay.innerHTML = html;
                } else {
                    promptDisplay.innerText = modo.prompt;
                }
            } catch (jsonErr) { //En caso de error, muestra el prompt en formato JSON
                promptDisplay.innerText = modo.prompt;
            }
        } else {
            promptDisplay.innerText = modo.prompt;
        }

        //Aplica estilos de dificultad
        diffBadge.className = 'px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-[0.2em] transition-all ';
        if(modo.dificultad === 'facil') {
            diffBadge.classList.add('bg-emerald-500/10', 'text-emerald-500', 'border', 'border-emerald-500/20');
        } else if(modo.dificultad === 'medio') {
            diffBadge.classList.add('bg-amber-500/10', 'text-amber-500', 'border', 'border-amber-500/20');
        } else {
            diffBadge.classList.add('bg-rose-500/10', 'text-rose-500', 'border', 'border-rose-500/20');
        }
    } catch (e) { //En caso de error, muestra un mensaje de error
        titulo.innerText = 'Error al cargar los detalles';
        console.error(e);
    }
}

//Cierra el modal de detalles
function closeModoModal() {
    document.getElementById('modoModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
}

//Al cargar la pagina, muestra el formulario correspondiente al tipo de simulacro
document.addEventListener('DOMContentLoaded', () => {
    const radioTipo = document.querySelector('input[name="tipo"]:checked');

    // Interceptar los links de paginación
    attachPaginationListeners();

    //Muestra el formulario correspondiente al tipo de simulacro
    if (radioTipo) toggleFormType(radioTipo.value);
});
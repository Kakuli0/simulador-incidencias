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

    if (tipo === 'voz') {
        //En modo voz, mostramos el textarea del prompt y ocultamos las secciones de texto/pdf
        promptSection.classList.remove('hidden');
        generateBtn.classList.remove('hidden');
        textoOptions.classList.add('hidden');
        textoOptions.classList.remove('flex', 'flex-col');
        infoText.classList.add('hidden');
        datosExtras.classList.add('hidden');
        
        promptTextarea.required = true;
    } else {
        //En modo texto, mostramos el contenedor de opciones de texto
        promptSection.classList.add('hidden');
        generateBtn.classList.add('hidden'); 
        textoOptions.classList.remove('hidden');
        textoOptions.classList.add('flex', 'flex-col');
        infoText.classList.remove('hidden');
        datosExtras.classList.remove('hidden');
        
        promptTextarea.required = false;
    }
}

//Envia los datos a la IA para generar el prompt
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

    if (!nombre || !descripcion) {
        alert('Por favor, rellena el nombre y la descripción para generar un prompt.');
        return;
    }

    //Si es modo texto, enviamos el contenido del textarea manual si existe
    let promptContent = textarea.value;
    if (tipo === 'texto') {
        promptContent = textInput.value;
    }

    //Desactiva el boton y cambia el texto a "Generando..." (Cosa más visual)
    btn.disabled = true;
    btnText.innerText = 'Generando...';
    
    // Mostrar modal de carga
    if (loadingModal) {
        loadingModal.classList.remove('hidden');
        loadingModal.classList.add('flex');
    }
    
    try {
        //Envía los datos a la IA para generar el prompt
        const response = await fetch("/gestion/generar_prompt?" + new URLSearchParams({
            nombre: nombre,
            descripcion: descripcion,
            dificultad: dificultad,
            tipo: tipo,
            prompt: promptContent,
            datos_extras: datosExtrasInput.value
        }), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json();

        //Si la respuesta tiene prompt, lo mostramos
        if (data.prompt) {
            textarea.value = data.prompt;
            
            //Si es tipo texto, mostramos el prompt_section por si quieren ver/editar el JSON
            if (tipo === 'texto') {
                promptSection.classList.remove('hidden');
                alert('JSON del examen generado correctamente.');
            }
        } else {
            alert(data.error || 'Error al generar el prompt.');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al contactar con el servidor.');
    } finally {
        btn.disabled = false;
        btnText.innerText = 'Generar Prompt';
        
        // Ocultar modal de carga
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

    //Reinicia la interfaz del modal
    titulo.innerText = 'Cargando...';
    descripcion.innerText = '';
    promptDisplay.innerHTML = '';
    diffBadge.innerText = '...';
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    try {
        //Obtiene los datos del modo de simulacro
        const response = await fetch(`/gestion/modos/${modoId}`);
        const modo = await response.json();

        //Carga los datos en el modal
        titulo.innerText = modo.nombre;
        descripcion.innerText = modo.descripcion;
        tipoBadge.innerText = modo.tipo;
        diffBadge.innerText = modo.dificultad;

        // Formatear el prompt si es modo texto (examen)
        if (modo.tipo === 'texto') {
            try {
                // Limpiar posibles backticks
                const cleanJson = modo.prompt.replace(/^```json|```$/gm, '').trim();
                const data = JSON.parse(cleanJson);
                
                if (data.preguntas && Array.isArray(data.preguntas)) {
                    let html = '<div class="space-y-6">';
                    data.preguntas.forEach((p, i) => {
                        html += `
                            <div class="border-b border-white/5 pb-2 last:border-0">
                                <p class="font-bold text-white mb-3 text-sm">${i + 1}. ${p.pregunta}</p>
                                <div class="grid grid-cols-1 gap-2 ml-4">
                        `;
                        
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
                        
                        html += `
                                </div>
                            </div>
                        `;
                    });
                    html += '</div>';
                    promptDisplay.innerHTML = html;
                } else {
                    promptDisplay.innerText = modo.prompt;
                }
            } catch (jsonErr) {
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

    } catch (e) {
        titulo.innerText = 'Error al cargar los detalles';
        console.error(e);
    }
}

//Cierra el modal de detalles
function closeModoModal() {
    document.getElementById('modoModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
}

//Inicializa el estado del formulario al cargar la página
document.addEventListener('DOMContentLoaded', () => {
    const radioTipo = document.querySelector('input[name="tipo"]:checked');
    if (radioTipo) {
        toggleFormType(radioTipo.value);
    }
});
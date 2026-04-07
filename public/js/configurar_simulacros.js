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
        promptSection.classList.remove('hidden');
        generateBtn.classList.remove('hidden');
        textoOptions.classList.add('hidden');
        textoOptions.classList.remove('flex', 'flex-col');
        infoText.classList.add('hidden');
        datosExtras.classList.add('hidden');
        promptTextarea.required = true;
    } else {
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

    let promptContent = textarea.value;
    if (tipo === 'texto') {
        promptContent = textInput.value;
    }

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

    titulo.innerText = 'Cargando...';
    descripcion.innerText = '';
    promptDisplay.innerHTML = '';
    diffBadge.innerText = '...';
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    try {
        const response = await fetch(`/gestion/modos/${modoId}`);
        const modo = await response.json();

        titulo.innerText = modo.nombre;
        descripcion.innerText = modo.descripcion;
        tipoBadge.innerText = modo.tipo;
        diffBadge.innerText = modo.dificultad;

        //Si el modo es de tipo texto, se muestra el prompt en formato JSON
        if (modo.tipo === 'texto') {
            try {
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

//LOGICA DE RECONOCIMIENTO LOCAL (VOSK) PARA LA CONFIGURACIÓN
document.addEventListener('DOMContentLoaded', () => {
    const radioTipo = document.querySelector('input[name="tipo"]:checked');
    if (radioTipo) toggleFormType(radioTipo.value); //Muestra el formulario correspondiente al tipo de simulacro

    let mediaRecorder;
    let audioChunks = [];
    let isRecording = false;
    let chunkTimer;

    //Obtiene los elementos del DOM
    const micBtnPrompt = document.getElementById('mic_btn_prompt');
    const micTextPrompt = document.getElementById('mic_text_prompt');
    const micIconPrompt = document.getElementById('mic_icon_prompt');
    const promptTextarea = document.getElementById('prompt_textarea');

    //Inicia la grabación del prompt
    if (micBtnPrompt) {
        micBtnPrompt.addEventListener('click', async () => {
            if (!isRecording) {
                startMic(); //Inicia la grabación
            } else {
                stopMic(); //Detiene la grabación
            }
        });
    }

    //Inicia la grabación del prompt
    async function startMic() {
        try {
            //Obtiene el stream de audio
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            mediaRecorder = new MediaRecorder(stream, { mimeType: 'audio/webm' });
            isRecording = true;
            
            //Actualiza la UI para indicar que se está grabando
            micBtnPrompt.classList.add('bg-red-500/10', 'text-red-500');
            micTextPrompt.innerText = 'Escuchando...';
            micIconPrompt.classList.add('animate-pulse');

            //Maneja los datos de audio disponibles
            mediaRecorder.ondataavailable = (event) => audioChunks.push(event.data);
            //Maneja la detención de la grabación
            mediaRecorder.onstop = async () => {
                if (audioChunks.length > 0) { //Si hay datos de audio
                    const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                    audioChunks = [];
                    await processAudio(audioBlob); //Procesa el audio
                }
                if (isRecording) { //Si se sigue grabando
                    mediaRecorder.start();
                    resetTimer(); //Reinicia el temporizador
                }
            };

            mediaRecorder.start(); //Inicia la grabación
            resetTimer(); //Reinicia el temporizador

        } catch (e) {
            console.error(e); //Muestra el error en la consola
            alert("No se puede iniciar el micrófono."); //Muestra una alerta al usuario
        }
    }

    //Detiene la grabación del prompt
    function stopMic() {
        isRecording = false; //Detiene la grabación
        clearTimeout(chunkTimer); //Limpia el temporizador
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop(); //Detiene el MediaRecorder
            mediaRecorder.stream.getTracks().forEach(track => track.stop()); //Detiene todos los tracks del stream
        }
        micBtnPrompt.classList.remove('bg-red-500/10', 'text-red-500');
        micTextPrompt.innerText = 'Hablar';
        micIconPrompt.classList.remove('animate-pulse');
    }

    //Reinicia el temporizador
    function resetTimer() {
        clearTimeout(chunkTimer); //Limpia el temporizador
        chunkTimer = setTimeout(() => {
            if (isRecording && mediaRecorder.state === 'recording') mediaRecorder.stop(); //Detiene la grabación si se sigue grabando
        }, 5000); //Detiene la grabación después de 5 segundos
    }

    //Procesa el audio y lo envía al servidor local
    async function processAudio(blob) {
        const formData = new FormData(); //Crea un FormData para enviar el audio
        formData.append('audio', blob, 'chunk.webm'); //Añade el audio al FormData
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'); //Obtiene el token CSRF

        //Procesa el audio y lo envía al servidor local
        try {
            const response = await fetch('/speech', { //Envía el audio al servidor local
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            
            //Procesar respuesta (Vosk devuelve JSON o Laravel devuelve string)
            let text = "";
            if (typeof data === 'string') text = data;
            else if (data && data.text) text = data.text;
            
            //Si hay texto, lo añade al prompt
            if (text.trim()) {
                const prev = promptTextarea.value.trim();
                promptTextarea.value = prev + (prev ? ' ' : '') + text.trim();
                promptTextarea.scrollTop = promptTextarea.scrollHeight;
            }
        } catch (e) { console.error(e); }
    }
});
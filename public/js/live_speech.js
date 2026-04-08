document.addEventListener('DOMContentLoaded', () => {
    //Obtiene los elementos del DOM
    const recordBtn = document.getElementById('record-btn');
    const recordCircle = document.getElementById('record-circle');
    const recordText = document.getElementById('record-text');
    const recordingPulse = document.getElementById('recording-pulse');
    const liveTranscript = document.getElementById('live-transcript');
    const statusIndicator = document.getElementById('status-indicator');
    const chatHistory = document.getElementById('chat-history');
    // Obtenemos el ID del modo actual desde el campo oculto en el HTML
    const modoId = document.getElementById('modo-id')?.value;

    let mediaRecorder;
    let audioChunks = [];
    let isRecording = false;
    let chunkTimer;

    //Verifica si el navegador soporta MediaRecorder
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        liveTranscript.innerText = "Tu navegador no permite acceder al microfono o no soporta MediaRecorder.";
        recordBtn.disabled = true; //Deshabilita el boton de grabar
        return;
    }

    //Añade un event listener al boton de grabar
    recordBtn.addEventListener('click', async () => {
        if (!isRecording) { //Si no se está grabando, inicia la grabacion
            await iniciarGrabacion();
        } else { //Si se está grabando, detiene la grabacion
            pararGrabacion();
        }
    });

    //Inicia la grabacion
    async function iniciarGrabacion() {
        //Inicia la grabacion del audio
        try {
            //Obtiene el stream de audio del microfono
            const stream = await navigator.mediaDevices.getUserMedia({audio: true});
            
            //Especificamos un tipo de audio comun
            const options = {mimeType: 'audio/webm'};

            //Si el tipo de audio no es soportado, se cambia a otro
            if (!MediaRecorder.isTypeSupported(options.mimeType)) {
                options.mimeType = 'audio/ogg';
            }

            //Crea un nuevo MediaRecorder con el stream de audio y las opciones
            mediaRecorder = new MediaRecorder(stream, options);
            isRecording = true; //Se establece la variable global a true
            actualizarUI(true); //Actualiza la interfaz de usuario

            //Cuando hay datos disponibles (trozos de audio), se añaden al array de chunks
            mediaRecorder.ondataavailable = (event) => {
                //Si el tamaño del chunk es mayor a 0, se añade al array de chunks
                if (event.data.size > 0) {
                    audioChunks.push(event.data);
                }
            };

            //Al detener la grabacion, se envia el audio al servidor
            mediaRecorder.onstop = async () => {
                //Si hay chunks, se crea un blob y se envia al servidor
                //Un blob es un objeto que representa datos binarios
                if (audioChunks.length > 0) {
                    const audioBlob = new Blob(audioChunks, {type: mediaRecorder.mimeType});
                    audioChunks = []; //Reiniciamos el array de chunks
                    
                    //Enviamos al servidor local
                    await mandarAudio(audioBlob);
                }

                //Si seguimos grabando, reiniciamos el MediaRecorder para el siguiente trozo
                if (isRecording) {
                    mediaRecorder.start();
                    resetearTemporizador();
                }
            };

            //Iniciamos la grabacion y el temporizador
            mediaRecorder.start();
            resetearTemporizador();
        } catch (err) { //En caso de error, muestra un mensaje de error
            console.error("Error al acceder al micro:", err);
            alert("No se pudo acceder al microfono. Asegúrate de dar permisos.");
        }
    }

    //Detiene la grabacion
    function pararGrabacion() {
        isRecording = false; //Se establece la variable global a false
        clearTimeout(chunkTimer); //Se detiene el temporizador

        //Si el mediaRecorder existe y no está inactivo, se detiene la grabacion
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop(); //Se detiene la grabacion

            //Detener todos los tracks del stream para liberar el microfono
            mediaRecorder.stream.getTracks().forEach(track => track.stop());
        }
        actualizarUI(false); //Actualiza la interfaz de usuario
    }

    //Reinicia el temporizador
    function resetearTemporizador() {
        clearTimeout(chunkTimer);

        //Enviamos trozos cada 5 segundos para procesarlos
        chunkTimer = setTimeout(() => {
            if (isRecording && mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop(); 
            }
        }, 5000);
    }

    async function sendAudioToLocalService(blob) {
        const formData = new FormData();
        formData.append('audio', blob, 'chunk.webm');
        formData.append('modo_id', modoId); // Enviamos el modo para que la IA sepa su papel

        // Recopilamos el historial de mensajes visibles para dar contexto a la IA (memoria a corto plazo)
        const history = [];
        chatHistory.querySelectorAll('.flex').forEach(msg => {
            const role = msg.classList.contains('justify-end') ? 'user' : 'assistant';
            const text = msg.innerText.replace(/^(Tú|Cliente)\n/, '');
            history.push({ role, text });
        });
        formData.append('history', JSON.stringify(history));

        try {
            //Actualiza el indicador de estado
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-yellow-500 animate-pulse"></span> PROCESANDO...';
            
            //Obtenemos el token CSRF de la meta etiqueta de Laravel
            //El token CSRF es necesario para autenticar la peticion
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            //Envia el audio al servidor local
            const response = await fetch('/speech', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            //Si la respuesta no es OK, lanza un error
            if (!response.ok) throw new Error('Error en la respuesta del servidor');

            const data = await response.json(); //Convierte la respuesta a JSON
            
            //Si hay texto transcrito (es decir, si no esta vacio), lo añadimos al chat
            let transcribedText = "";

            if (typeof data === 'string') { //Si el backend devuelve un string, lo asignamos directamente
                transcribedText = data;
            } else if (data && data.text) { //Si el backend devuelve un JSON parseado con el campo "text"
                transcribedText = data.text;
            } else if (typeof data === 'object') { //Si el backend devuelve un objeto, intentamos buscar el texto en el objeto (Vosk devuelve JSON)
                const parsed = typeof data === 'string' ? JSON.parse(data) : data;
                transcribedText = parsed.text || "";
            }
            //Si hay texto transcrito, lo añadimos al chat
            if (transcribedText.trim()) {
                addMessageToChat('user', transcribedText);
                
                // Si el servidor nos devolvió una respuesta de la IA
                if (data.ai_response) {
                    addMessageToChat('assistant', data.ai_response);
                }
            }
        } catch (error) { //En caso de error, muestra un mensaje de error
            console.error("Error enviando al servicio local:", error);
        } finally { //Finalmente, actualiza la interfaz de usuario
            if (isRecording) {
                statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> EN VIVO';
            }
        }
    }

    //Actualiza la interfaz de usuario
    function actualizarUI(active) {
        //Si esta activo, cambia el color del circulo a rojo y muestra el pulso
        if (active) {
            recordCircle.classList.replace('bg-[#08B1A9]', 'bg-red-600');
            recordingPulse.classList.remove('hidden');
            recordText.innerText = 'Grabando... Pulsa para parar';
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> EN VIVO';
            statusIndicator.className = 'absolute top-4 right-4 flex items-center gap-2 text-xs font-bold text-red-500';
        } else { //Si no esta activo, cambia el color del circulo a verde y oculta el pulso
            recordCircle.classList.replace('bg-red-600', 'bg-[#08B1A9]');
            recordingPulse.classList.add('hidden');
            recordText.innerText = 'Pulsar para hablar';
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-gray-400"></span> DETENIDO';
            statusIndicator.className = 'absolute top-4 right-4 flex items-center gap-2 text-xs font-bold text-gray-400';
            liveTranscript.innerHTML = 'Tu intervencion aparecerá aquí mientras hablas...';
        }
    }

    //Añade un mensaje al chat (usuario o IA)
    function añadirMensajes(role, text) {
        if (!text.trim()) return; //Si no hay texto, no se añade

        //Crea un nuevo div para el mensaje
        const messageDiv = document.createElement('div');
        messageDiv.className = `flex ${role === 'user' ? 'justify-end' : 'justify-start'} animate-fade-in-up mb-4`;
        
        //Crea una burbuja para el mensaje
        const bubble = document.createElement('div');
        bubble.className = `max-w-[80%] rounded-[1.5rem] px-5 py-3 shadow-md ${
            //Si el rol es usuario, la burbuja es azul y redondeada en la esquina superior derecha
            //Si el rol es IA, la burbuja es blanca y redondeada en la esquina superior izquierda
            role === 'user' 
                ? 'bg-[#08B1A9] text-white rounded-tr-none' 
                : 'bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-100 rounded-tl-none border border-gray-100 dark:border-gray-600'
        }`;

        //Añade el texto al mensaje
        bubble.innerHTML = `<div class="text-[10px] uppercase font-bold opacity-60 mb-1">${role === 'user' ? 'Tú' : 'Cliente'}</div>` + text;

        messageDiv.appendChild(bubble); //Añade la burbuja al mensaje
        chatHistory.appendChild(messageDiv); //Añade el mensaje al chat
        
        //Desplaza el chat hacia abajo
        chatHistory.scrollTo({
            top: chatHistory.scrollHeight,
            behavior: 'smooth'
        });
    }
});

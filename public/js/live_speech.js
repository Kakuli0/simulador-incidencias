document.addEventListener('DOMContentLoaded', () => {
    //Elementos del DOM 
    const recordBtn = document.getElementById('record-btn');
    const recordCircle = document.getElementById('record-circle');
    const recordText = document.getElementById('record-text');
    const recordingPulse = document.getElementById('recording-pulse');
    const liveTranscript = document.getElementById('live-transcript');
    const statusIndicator = document.getElementById('status-indicator');
    const chatHistory = document.getElementById('chat-history');
    const textInput = document.getElementById('text-input');
    const sendTextBtn = document.getElementById('send-text-btn');
    const modoId = document.getElementById('modo-id')?.value;

    //Variables de Estado 
    let isRecording = false;
    let socket = null;
    let audioContext = null;
    let audioSource = null;
    let processorNode = null;
    let stream = null;
    let isProcessing = false;

    //Configuracion de Vosk
    //El sistema detecta si la conexion es https o http y establece el protocolo correspondiente
    const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
    const VOSK_WS_URL = protocol + '//' + window.location.hostname + ':5001'; //URL del servidor de Vosk

    //Verificar soporte inicial de audio
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        liveTranscript.innerText = "Tu navegador no soporta captura de audio.";
        recordBtn.disabled = true;
        return;
    }

    //Manejo de eventos del boton de grabar
    recordBtn.addEventListener('click', async () => {
        if (!isRecording) {
            await startStreaming();
        } else {
            stopStreaming();
        }
    });

    //Manejo de eventos del cuadro de texto y boton de enviar
    if (sendTextBtn && textInput) {
        // Elimina los emojis mientras el usuario escribe o pega texto
        textInput.addEventListener('input', (e) => {
            const cleanedValue = e.target.value.replace(/[\p{Emoji_Presentation}\p{Extended_Pictographic}]/gu, '');
            if (e.target.value !== cleanedValue) {
                e.target.value = cleanedValue;
            }
        });

        sendTextBtn.addEventListener('click', submitTextMessage);
        textInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                submitTextMessage();
            }
        });
    }

    /**
     * @author Alonso Coronado Alcalde
     * @description Inicia la captura de audio y la conexión WebSocket
     */
    async function startStreaming() {
        try {
            //Obtener acceso al micrófono
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            
            //Crear contexto de audio
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const sampleRate = audioContext.sampleRate;
            
            //Conectar WebSocket
            socket = new WebSocket(VOSK_WS_URL);
            
            //Manejo de eventos del WebSocket
            socket.onopen = () => {
                console.log("Conectado al servidor de Vosk");
                isRecording = true; //Estado de grabacion
                updateUI(true); //Actualiza la UI
                setupAudioProcessing(sampleRate); //Configura el procesamiento de audio
            };

            //Manejo de mensajes del WebSocket
            socket.onmessage = async (event) => {
                const data = JSON.parse(event.data);
                
                //Si hay texto parcial (mientras hablas)
                if (data.type === 'partial') {
                    if (isProcessing) return; //Ignora si está esperando a la IA
                    liveTranscript.innerText = data.text + "..."; //Texto en tiempo real (mientras hablas)
                } else if (data.type === 'final' && data.text.trim()) { //Frase terminada
                    if (isProcessing) return; //No procesa si ya esta esperando a la IA
                    
                    try {
                        const cleanedText = formatTranscript(data.text);
                        console.log("Vosk Final (Cleaned):", cleanedText);
                        liveTranscript.innerText = ""; //Limpiar texto parcial inmediatamente
                        
                        isProcessing = true; //Bloquea nuevos mensajes
                        toggleInputs(false); //Deshabilita el input de texto

                        //AGREGAR AL CHAT
                        console.log("Agregando mensaje al chat...");
                        addMessageToChat('user', cleanedText);
                        
                        //ENVIAR A LA IA
                        console.log("Llamando a IA...");
                        await getAIResponse(cleanedText);
                        
                    } catch (finalError) {
                        const cleanedText = formatTranscript(data.text);
                        console.error("Error crítico en bloque final:", finalError);
                        addMessageToChat('user', cleanedText);
                        await getAIResponse(cleanedText);
                    }
                }
            };

            //Manejo de errores del WebSocket
            socket.onerror = (error) => {
                console.error("Error en WebSocket:", error);
                stopStreaming(); //Detiene el streaming
            };

            //Manejo de cierre del WebSocket
            socket.onclose = () => {
                console.log("Conexión cerrada");
                if (isRecording) stopStreaming(); //Detiene el streaming si esta grabando
            };
        } catch (err) {
            console.error("Error al iniciar streaming:", err);
            alert("Error al iniciar el audio. Revisa permisos.");
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @description Configura el procesamiento del flujo de audio para enviarlo al socket
     */
    function setupAudioProcessing(originalSampleRate) {
        audioSource = audioContext.createMediaStreamSource(stream);
        
        //ScriptProcessorNode es antiguo pero muy compatible para este caso
        //Usamos un buffer de 4096 frames
        processorNode = audioContext.createScriptProcessor(4096, 1, 1);
        
        processorNode.onaudioprocess = (event) => {
            //Si no estamos grabando, el socket no esta abierto, o estamos esperando a la IA, no hacemos nada
            if (!isRecording || socket.readyState !== WebSocket.OPEN || isProcessing) return;

            const inputData = event.inputBuffer.getChannelData(0);
            
            //Convierte el audio a 16kHz
            const downsampled = downsampleBuffer(inputData, originalSampleRate, 16000);
            
            //Convierte el audio a Int16 ya que Vosk lo prefiere asi
            const pcmData = convertFloat32ToInt16(downsampled);
            
            //Enviar al servidor
            socket.send(pcmData.buffer);
        };

        audioSource.connect(processorNode); //Conecta el audio al procesador
        processorNode.connect(audioContext.destination); //Conecta el procesador al destino
    }

    /**
     * @author Alonso Coronado Alcalde
     * @description Detiene todo: socket, tracks de audio y procesamiento
     */
    function stopStreaming() {
        isRecording = false; //Estado de no grabacion
        
        //Si el socket existe, lo cierra
        if (socket) {
            socket.close(); //Cierra la conexion
            socket = null; //Lo pone en null
        }

        //Si el procesador existe, lo desconecta
        if (processorNode) {
            processorNode.disconnect(); //Desconecta el procesador
            processorNode = null; //Lo pone en null
        }

        //Si la fuente de audio existe, la desconecta
        if (audioSource) {
            audioSource.disconnect(); //Desconecta la fuente de audio
            audioSource = null; //Lo pone en null
        }

        //Si el contexto de audio existe, lo cierra
        if (audioContext) {
            audioContext.close(); //Cierra el contexto de audio
            audioContext = null; //Lo pone en null
        }

        //Si el stream existe, lo detiene
        if (stream) {
            stream.getTracks().forEach(track => track.stop()); //Detiene el stream
            stream = null; //Lo pone en null
        }

        updateUI(false); //Actualiza la UI
    }

    /**
     * @author Alonso Coronado Alcalde
     * @description Llama al backend de Laravel para obtener la respuesta de la IA
     */
    async function getAIResponse(text) {
        const formData = new FormData(); //Formulario para enviar los datos
        formData.append('text', text); //Texto transcrito o escrito
        formData.append('modo_id', modoId); //ID del modo

        const history = []; //Historial de la conversacion

        //Recorre el historial de la conversacion
        chatHistory.querySelectorAll('.flex').forEach(msg => {
            const role = msg.classList.contains('justify-end') ? 'user' : 'assistant'; //Obtiene el rol
            //Extraer solo el texto del mensaje, ignorando el encabezado (Tú/Cliente) y botones
            const bubble = msg.querySelector('.max-w-\\[80\\%\\]');
            if (bubble) {
                //El texto está en el último div de la burbuja según nuestra nueva estructura
                const textElement = bubble.lastElementChild;
                const content = textElement ? (textElement.getAttribute('data-original-text') || textElement.innerText) : '';
                history.push({ role, text: content });
            }
        });
        formData.append('history', JSON.stringify(history)); //Agrega el historial al formulario

        try {
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-yellow-500 animate-pulse"></span> PENSANDO...'; //Muestra que esta pensando
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'); //Obtiene el token CSRF

            //Llama al backend de Laravel
            const response = await fetch('/speech', {
                method: 'POST',
                body: formData, //Datos del formulario
                headers: {
                    'X-CSRF-TOKEN': csrfToken, //Token CSRF
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            //Si hay error, lanza una excepcion
            if (!response.ok) throw new Error('Error al conectar con el servidor');

            const data = await response.json(); //Obtiene la respuesta en JSON
            if (data.ai_response) {
                addMessageToChat('assistant', data.ai_response); //Agrega la respuesta de la IA al chat
            } else {
                addMessageToChat('assistant', "⚠️ [SERVIDOR SATURADO] Error en la IA por saturación. Intentalo más tarde.");
            }
        } catch (error) {
            console.error("Error al obtener respuesta de IA:", error);
            addMessageToChat('assistant', "⚠️ [ERROR DE CONEXIÓN] Parece que hay un problema de red. Por favor, verifica tu conexión e inténtalo de nuevo.");
        } finally {
            isProcessing = false; //Libera el bloqueo
            toggleInputs(true); //Habilita el input de texto

            if (isRecording) {
                statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> EN VIVO';
            }
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @description Convierte el buffer de audio a la frecuencia de muestreo deseada
     */
    function downsampleBuffer(buffer, sampleRate, outSampleRate) {
        //Si la frecuencia de muestreo es la misma, no hace nada
        if (outSampleRate === sampleRate) return buffer;
        
        //Calcula la relacion de muestreo
        const sampleRateRatio = sampleRate / outSampleRate;
        const newLength = Math.round(buffer.length / sampleRateRatio);
        const result = new Float32Array(newLength);
        let offsetResult = 0;
        let offsetBuffer = 0;
        
        //Convierte el buffer de audio a la frecuencia de muestreo deseada
        while (offsetResult < result.length) {
            const nextOffsetBuffer = Math.round((offsetResult + 1) * sampleRateRatio);
            let accum = 0, count = 0;

            //Suma los valores del buffer
            for (let i = offsetBuffer; i < nextOffsetBuffer && i < buffer.length; i++) {
                accum += buffer[i];
                count++;
            }
            result[offsetResult] = accum / count;
            offsetResult++;
            offsetBuffer = nextOffsetBuffer;
        }
        return result;
    }

    /**
     * @author Alonso Coronado Alcalde
     * @description Convierte el buffer de audio a Int16
     */
    function convertFloat32ToInt16(buffer) {
        let l = buffer.length;
        let buf = new Int16Array(l);
        while (l--) {
            buf[l] = Math.min(1, buffer[l]) * 0x7FFF;
        }
        return buf;
    }

    /**
     * @author Alonso Coronado Alcalde
     * @description Actualiza la interfaz de usuario
     */
    function updateUI(active) {
        //Si esta activo, cambia el color del circulo a rojo y muestra el pulso
        if (active) {
            recordCircle.classList.replace('bg-[#08B1A9]', 'bg-red-600');
            recordingPulse.classList.remove('hidden');
            recordText.innerText = 'Hablando... Pulsa para parar';
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> EN VIVO';
            statusIndicator.className = 'absolute top-4 right-4 flex items-center gap-2 text-xs font-bold text-red-500';
            liveTranscript.innerText = "Escuchando...";
        } else { //Si no esta activo, cambia el color del circulo a verde y oculta el pulso
            recordCircle.classList.replace('bg-red-600', 'bg-[#08B1A9]');
            recordingPulse.classList.add('hidden');
            recordText.innerText = 'Pulsar para hablar';
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-gray-400"></span> DETENIDO';
            statusIndicator.className = 'absolute top-4 right-4 flex items-center gap-2 text-xs font-bold text-gray-400';
            if (liveTranscript.innerText === "Escuchando...") {
                liveTranscript.innerText = "Tu intervención aparecerá aquí...";
            }
        }
    }

    function submitTextMessage() {
        if (isProcessing) return; //No permite enviar si esta procesando
        
        // Obtenemos el texto y nos aseguramos por segunda vez de que no hay emojis
        let message = textInput?.value.replace(/[\p{Emoji_Presentation}\p{Extended_Pictographic}]/gu, '').trim();
        if (!message) {
            textInput.value = ''; // Limpia si solo puso espacios o emojis
            return;
        }

        isProcessing = true; //Bloquea nuevos mensajes
        toggleInputs(false); //Deshabilita el input de texto

        addMessageToChat('user', message);
        textInput.value = '';
        getAIResponse(message);
    }

    /**
     * @author Antigravity
     * @description Activa o desactiva los inputs de texto
     */
    function toggleInputs(enabled) {
        if (textInput) {
            textInput.disabled = !enabled;
            if (enabled) textInput.focus();
        }
        if (sendTextBtn) {
            sendTextBtn.disabled = !enabled;
            if (!enabled) {
                sendTextBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                sendTextBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }
    }

    /**
     * @author Alonso Coronado Alcalde
     * @description Agrega un mensaje al chat
     */
    function addMessageToChat(role, text) {
        //Si el texto esta vacio, no hace nada
        if (!text.trim()) return;

        //Formatea el texto entre ** para que se vea en negrita si es un mensaje de la IA
        let formattedText = text;
        if (role === 'assistant') {
            formattedText = formattedText.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        }

        const messageDiv = document.createElement('div');
        messageDiv.className = `flex ${role === 'user' ? 'justify-end' : 'justify-start'} animate-fade-in-up mb-4`;
        
        const bubble = document.createElement('div');
        bubble.className = `max-w-[80%] rounded-[1.5rem] px-5 py-3 shadow-md relative group ${
            role === 'user' //Si es el usuario, el mensaje es azul
                ? 'bg-[#08B1A9] text-white rounded-tr-none' 
                : 'bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-100 rounded-tl-none border border-gray-100 dark:border-gray-600'
        }`;

        //Guarda el texto original en un data-attribute para poder recuperarlo completo si hace falta
        bubble.innerHTML = `
            <div class="flex items-center justify-between gap-4">
                <div class="text-[10px] uppercase font-bold opacity-60 mb-1">${role === 'user' ? 'Tú' : 'Cliente'}</div>
            </div>
            <div class="message-content" data-original-text="${text.replace(/"/g, '&quot;')}">${formattedText}</div>
        `;

        messageDiv.appendChild(bubble);
        chatHistory.appendChild(messageDiv);
        
        chatHistory.scrollTo({
            top: chatHistory.scrollHeight,
            behavior: 'smooth'
        });
    }
    
    /**
     * @author Alonso Coronado Alcalde
     * @description Formatea el texto (Mayúscula inicial y punto final)
     */
    function formatTranscript(text) {
        if (!text) return ""; //Si el texto esta vacio, no hace nada
        let formatted = text.trim(); //Elimina los espacios en blanco del principio y del final
        
        //Si el texto tiene mas de 0 caracteres
        if (formatted.length > 0) {
            //Primera letra en mayúscula
            formatted = formatted.charAt(0).toUpperCase() + formatted.slice(1);
            
            //Añadir punto final si no tiene signo de puntuación
            if (!/[.!?]$/.test(formatted)) {
                formatted += ".";
            }
        }
        return formatted;
    }
});
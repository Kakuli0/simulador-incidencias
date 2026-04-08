/**
 * Live Speech Recording (Local Fallback using Vosk)
 * Graba audio en trozos y los envía al servicio local de Vosk a través de Laravel
 */

document.addEventListener('DOMContentLoaded', () => {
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

    //Verificar soporte de MediaRecorder
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        liveTranscript.innerText = "Tu navegador no permite acceder al micrófono o no soporta MediaRecorder.";
        recordBtn.disabled = true;
        return;
    }

    recordBtn.addEventListener('click', async () => {
        if (!isRecording) {
            await startRecording();
        } else {
            stopRecording();
        }
    });

    async function startRecording() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            
            //Especificamos un tipo de audio común
            const options = { mimeType: 'audio/webm' };
            if (!MediaRecorder.isTypeSupported(options.mimeType)) {
                options.mimeType = 'audio/ogg';
            }

            mediaRecorder = new MediaRecorder(stream, options);
            isRecording = true;
            updateUI(true);

            mediaRecorder.ondataavailable = (event) => {
                if (event.data.size > 0) {
                    audioChunks.push(event.data);
                }
            };

            mediaRecorder.onstop = async () => {
                if (audioChunks.length > 0) {
                    const audioBlob = new Blob(audioChunks, { type: mediaRecorder.mimeType });
                    audioChunks = [];
                    
                    //Enviamos al servidor local
                    await sendAudioToLocalService(audioBlob);
                }

                //Si seguimos grabando, reiniciamos el MediaRecorder para el siguiente trozo
                if (isRecording) {
                    mediaRecorder.start();
                    resetChunkTimer();
                }
            };

            //Iniciamos la grabación del primer trozo
            mediaRecorder.start();
            resetChunkTimer();

        } catch (err) {
            console.error("Error al acceder al micro:", err);
            alert("No se pudo acceder al micrófono. Asegúrate de dar permisos.");
        }
    }

    function stopRecording() {
        isRecording = false;
        clearTimeout(chunkTimer);
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
            //Detener todos los tracks del stream para liberar el micro
            mediaRecorder.stream.getTracks().forEach(track => track.stop());
        }
        updateUI(false);
    }

    function resetChunkTimer() {
        clearTimeout(chunkTimer);
        //Enviamos trozos cada 5 segundos para un feedback rápido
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
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-yellow-500 animate-pulse"></span> PROCESANDO...';
            
            //Obtenemos el token CSRF de la meta etiqueta de Laravel
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const response = await fetch('/speech', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) throw new Error('Error en la respuesta del servidor');

            const data = await response.json();
            
            //Si hay texto transcrito, lo añadimos al chat
            //Nota: El servicio local devuelve un JSON con el campo "text"
            //Pero SpeechService en Laravel devuelve el body directamente si es string
            let transcribedText = "";
            if (typeof data === 'string') {
                transcribedText = data;
            } else if (data && data.text) {
                //Si el backend devuelve un JSON parseado
                transcribedText = data.text;
            } else if (typeof data === 'object') {
                //Intentar buscar el texto en el objeto (Vosk devuelve JSON)
                const parsed = typeof data === 'string' ? JSON.parse(data) : data;
                transcribedText = parsed.text || "";
            }

            if (transcribedText.trim()) {
                addMessageToChat('user', transcribedText);
                
                // Si el servidor nos devolvió una respuesta de la IA
                if (data.ai_response) {
                    addMessageToChat('assistant', data.ai_response);
                }
            }
        } catch (error) {
            console.error("Error enviando al servicio local:", error);
        } finally {
            if (isRecording) {
                statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> EN VIVO';
            }
        }
    }

    function updateUI(active) {
        if (active) {
            recordCircle.classList.replace('bg-[#08B1A9]', 'bg-red-600');
            recordingPulse.classList.remove('hidden');
            recordText.innerText = 'Grabando... Pulsa para parar';
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> EN VIVO';
            statusIndicator.className = 'absolute top-4 right-4 flex items-center gap-2 text-xs font-bold text-red-500';
        } else {
            recordCircle.classList.replace('bg-red-600', 'bg-[#08B1A9]');
            recordingPulse.classList.add('hidden');
            recordText.innerText = 'Pulsar para hablar';
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-gray-400"></span> DETENIDO';
            statusIndicator.className = 'absolute top-4 right-4 flex items-center gap-2 text-xs font-bold text-gray-400';
            liveTranscript.innerHTML = 'Tu intervención aparecerá aquí mientras hablas...';
        }
    }

    function addMessageToChat(role, text) {
        if (!text.trim()) return;

        const messageDiv = document.createElement('div');
        messageDiv.className = `flex ${role === 'user' ? 'justify-end' : 'justify-start'} animate-fade-in-up mb-4`;
        
        const bubble = document.createElement('div');
        bubble.className = `max-w-[80%] rounded-[1.5rem] px-5 py-3 shadow-md ${
            role === 'user' 
                ? 'bg-[#08B1A9] text-white rounded-tr-none' 
                : 'bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-100 rounded-tl-none border border-gray-100 dark:border-gray-600'
        }`;

        bubble.innerHTML = `<div class="text-[10px] uppercase font-bold opacity-60 mb-1">${role === 'user' ? 'Tú' : 'Cliente'}</div>` + text;

        messageDiv.appendChild(bubble);
        chatHistory.appendChild(messageDiv);
        
        chatHistory.scrollTo({
            top: chatHistory.scrollHeight,
            behavior: 'smooth'
        });
    }
});

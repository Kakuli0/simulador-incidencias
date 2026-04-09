/**
 * Live Speech Recording (Streaming using Vosk via WebSockets)
 * Transcribe el audio en tiempo real mientras el usuario habla.
 */

document.addEventListener('DOMContentLoaded', () => {
    // --- Elementos del DOM ---
    const recordBtn = document.getElementById('record-btn');
    const recordCircle = document.getElementById('record-circle');
    const recordText = document.getElementById('record-text');
    const recordingPulse = document.getElementById('recording-pulse');
    const liveTranscript = document.getElementById('live-transcript');
    const statusIndicator = document.getElementById('status-indicator');
    const chatHistory = document.getElementById('chat-history');
    const modoId = document.getElementById('modo-id')?.value;

    // --- Variables de Estado ---
    let isRecording = false;
    let socket = null;
    let audioContext = null;
    let audioSource = null;
    let processorNode = null;
    let stream = null;

    // --- Configuración ---
    const VOSK_WS_URL = 'ws://' + window.location.hostname + ':5001';

    // Verificar soporte inicial
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        liveTranscript.innerText = "Tu navegador no soporta captura de audio.";
        recordBtn.disabled = true;
        return;
    }

    // --- Manejo de Eventos ---
    recordBtn.addEventListener('click', async () => {
        if (!isRecording) {
            await startStreaming();
        } else {
            stopStreaming();
        }
    });

    /**
     * Inicia la captura de audio y la conexión WebSocket
     */
    async function startStreaming() {
        try {
            // 1. Obtener acceso al micrófono
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            
            // 2. Crear contexto de audio
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const sampleRate = audioContext.sampleRate;
            
            // 3. Conectar WebSocket
            socket = new WebSocket(VOSK_WS_URL);
            
            socket.onopen = () => {
                console.log("Conectado al servidor de Vosk");
                isRecording = true;
                updateUI(true);
                setupAudioProcessing(sampleRate);
            };

            socket.onmessage = async (event) => {
                const data = JSON.parse(event.data);
                
                if (data.type === 'partial') {
                    // Texto en tiempo real (mientras hablas)
                    liveTranscript.innerText = data.text + "...";
                } else if (data.type === 'final' && data.text.trim()) {
                    // Frase terminada
                    liveTranscript.innerText = "";
                    addMessageToChat('user', data.text);
                    await getAIResponse(data.text);
                }
            };

            socket.onerror = (error) => {
                console.error("Error en WebSocket:", error);
                stopStreaming();
            };

            socket.onclose = () => {
                console.log("Conexión cerrada");
                if (isRecording) stopStreaming();
            };

        } catch (err) {
            console.error("Error al iniciar streaming:", err);
            alert("Error al iniciar el audio. Revisa permisos.");
        }
    }

    /**
     * Configura el procesamiento del flujo de audio para enviarlo al socket
     */
    function setupAudioProcessing(originalSampleRate) {
        audioSource = audioContext.createMediaStreamSource(stream);
        
        // ScriptProcessorNode es antiguo pero muy compatible para este caso
        // Usamos un buffer de 4096 frames
        processorNode = audioContext.createScriptProcessor(4096, 1, 1);
        
        processorNode.onaudioprocess = (event) => {
            if (!isRecording || socket.readyState !== WebSocket.OPEN) return;

            const inputData = event.inputBuffer.getChannelData(0);
            
            // Re-muestreo simple a 16kHz (Vosk lo prefiere así)
            const downsampled = downsampleBuffer(inputData, originalSampleRate, 16000);
            
            // Convertir a Int16 (formato esperado por Vosk)
            const pcmData = convertFloat32ToInt16(downsampled);
            
            // Enviar al servidor
            socket.send(pcmData.buffer);
        };

        audioSource.connect(processorNode);
        processorNode.connect(audioContext.destination);
    }

    /**
     * Detiene todo: socket, tracks de audio y procesamiento
     */
    function stopStreaming() {
        isRecording = false;
        
        if (socket) {
            socket.close();
            socket = null;
        }

        if (processorNode) {
            processorNode.disconnect();
            processorNode = null;
        }

        if (audioSource) {
            audioSource.disconnect();
            audioSource = null;
        }

        if (audioContext) {
            audioContext.close();
            audioContext = null;
        }

        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }

        updateUI(false);
    }

    /**
     * Llama al backend de Laravel para obtener la respuesta de la IA
     */
    async function getAIResponse(text) {
        const formData = new FormData();
        formData.append('text', text);
        formData.append('modo_id', modoId);

        const history = [];
        chatHistory.querySelectorAll('.flex').forEach(msg => {
            const role = msg.classList.contains('justify-end') ? 'user' : 'assistant';
            const content = msg.innerText.replace(/^(Tú|Cliente)\n/, '');
            history.push({ role, text: content });
        });
        formData.append('history', JSON.stringify(history));

        try {
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-yellow-500 animate-pulse"></span> PENSANDO...';
            
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const response = await fetch('/speech', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) throw new Error('Error al conectar con el servidor');

            const data = await response.json();
            if (data.ai_response) {
                addMessageToChat('assistant', data.ai_response);
            }
        } catch (error) {
            console.error("Error al obtener respuesta de IA:", error);
        } finally {
            if (isRecording) {
                statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> EN VIVO';
            }
        }
    }

    // --- Utilidades de Audio ---

    function downsampleBuffer(buffer, sampleRate, outSampleRate) {
        if (outSampleRate === sampleRate) return buffer;
        const sampleRateRatio = sampleRate / outSampleRate;
        const newLength = Math.round(buffer.length / sampleRateRatio);
        const result = new Float32Array(newLength);
        let offsetResult = 0;
        let offsetBuffer = 0;
        while (offsetResult < result.length) {
            const nextOffsetBuffer = Math.round((offsetResult + 1) * sampleRateRatio);
            let accum = 0, count = 0;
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

    function convertFloat32ToInt16(buffer) {
        let l = buffer.length;
        let buf = new Int16Array(l);
        while (l--) {
            buf[l] = Math.min(1, buffer[l]) * 0x7FFF;
        }
        return buf;
    }

    // --- Interfaz de Usuario ---

    function updateUI(active) {
        if (active) {
            recordCircle.classList.replace('bg-[#08B1A9]', 'bg-red-600');
            recordingPulse.classList.remove('hidden');
            recordText.innerText = 'Hablando... Pulsa para parar';
            statusIndicator.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span> EN VIVO';
            statusIndicator.className = 'absolute top-4 right-4 flex items-center gap-2 text-xs font-bold text-red-500';
            liveTranscript.innerText = "Escuchando...";
        } else {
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

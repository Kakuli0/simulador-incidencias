import asyncio
import websockets
import json
from vosk import Model, KaldiRecognizer

# Carga el modelo Vosk
model = Model("model_large")

async def speech_to_text(websocket):
    rec = KaldiRecognizer(model, 16000)
    print("Cliente conectado")
    
    try:
        async for message in websocket:
            if isinstance(message, bytes):
                # Si recibimos audio (bytes)
                if rec.AcceptWaveform(message):
                    # Resultado final de una frase
                    result = json.loads(rec.Result())
                    if result["text"]:
                        await websocket.send(json.dumps({
                            "type": "final",
                            "text": result["text"]
                        }))
                else:
                    # Resultado parcial (mientras hablas)
                    partial = json.loads(rec.PartialResult())
                    if partial["partial"]:
                        await websocket.send(json.dumps({
                            "type": "partial",
                            "text": partial["partial"]
                        }))
            else:
                # Si recibimos un mensaje de texto (comandos opcionales)
                data = json.loads(message)
                print(f"Comando recibido: {data}")

    except websockets.exceptions.ConnectionClosed:
        print("Cliente desconectado")
    except Exception as e:
        print(f"Error: {e}")

async def main():
    print("Servidor Vosk Streaming (WebSockets) iniciado en ws://0.0.0.0:5001")
    async with websockets.serve(speech_to_text, "0.0.0.0", 5001):
        await asyncio.Future()  # Corre para siempre

if __name__ == "__main__":
    asyncio.run(main())

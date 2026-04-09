import asyncio
import websockets
import json
from vosk import Model, KaldiRecognizer

#Carga el modelo Vosk
model = Model("model_large")

async def speech_to_text(websocket):
    #KaldiRecognizer es el reconocedor de voz
    rec = KaldiRecognizer(model, 16000) #16000 es la frecuencia de muestreo del microfono
    
    try:
        #Por cada mensaje que llega
        async for message in websocket:
            if isinstance(message, bytes): #Si recibimos audio (bytes)

                #Si se acepta el waveform
                if rec.AcceptWaveform(message): 
                    result = json.loads(rec.Result()) #Resultado final de una frase
                    
                    #Si hay texto (texto final de una frase)
                    if result["text"]:
                        #Envia el resultado final
                        await websocket.send(json.dumps({
                            "type": "final",
                            "text": result["text"]
                        }))
                else:
                    #Resultado parcial (mientras hablas)
                    partial = json.loads(rec.PartialResult())
                    
                    #Si hay texto parcial (texto que se va formando mientras hablas)
                    if partial["partial"]:
                        #Envia el resultado parcial
                        await websocket.send(json.dumps({
                            "type": "partial",
                            "text": partial["partial"]
                        }))
            else:
                #Si recibimos un mensaje de texto
                data = json.loads(message)

    except websockets.exceptions.ConnectionClosed: #Si se cierra la conexion
        print("Cliente desconectado")
    except Exception as e: #Si hay un error
        print(f"Error: {e}")

async def main():
    async with websockets.serve(speech_to_text, "0.0.0.0", 5001):
        await asyncio.Future() #Corre para siempre

if __name__ == "__main__":
    asyncio.run(main())
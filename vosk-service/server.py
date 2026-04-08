from flask import Flask, request, jsonify
from vosk import Model, KaldiRecognizer
import wave
import json
import os
import subprocess

app = Flask(__name__) #Crea la aplicacion Flask
model = Model("model_large") #Carga el modelo Vosk

@app.route("/speech", methods=["POST"]) #Define la ruta /speech que solo acepta peticiones POST
def speech():
    try:
        file = request.files["audio"] #Recibe el archivo enviado desde Laravel
        filepath = "temp.wav" #Ruta donde se guardara el archivo temporalmente
        file.save(filepath) #Guarda el archivo temporalmente

        converted_path = "converted.wav" #Ruta donde se guardara el archivo convertido

        #Convierte el archivo a WAV válido (16kHz mono) por seguridad
        subprocess.run([
            "ffmpeg", "-y", #Sobreescribe el archivo si existe
            "-i", filepath, #Archivo de entrada
            "-ar", "16000", #Frecuencia de muestreo
            "-ac", "1", #Canales
            converted_path #Archivo de salida
        ], check=True) #Verifica que la conversión sea exitosa

        #Procesamos el audio con Vosk usando context manager
        text = "" #Texto resultante
        with wave.open(converted_path, "rb") as wf: #Abre el archivo WAV convertido
            rec = KaldiRecognizer(model, wf.getframerate()) #Crea el reconocedor Vosk

            #Procesa el audio en bloques de frames
            while True:
                data = wf.readframes(5000) #Lee el archivo WAV en bloques de frames
                if len(data) == 0: #Si no hay datos, rompe el bucle
                    break
                if rec.AcceptWaveform(data): #Procesa el audio en bloques de frames
                    res = json.loads(rec.Result()) #Convierte el resultado a JSON
                    text += res.get("text", "") + " " #Agrega el texto resultante

            #Resultado final
            final = json.loads(rec.FinalResult()) #Convierte el resultado final a JSON
            text += final.get("text", "") #Agrega el texto resultante

        #Eliminamos archivos temporales
        os.remove(filepath) #Elimina el archivo temporal
        os.remove(converted_path) #Elimina el archivo convertido

        return jsonify({"text": text}) #Devuelve el texto resultante

    except Exception as e: #Maneja errores
        print(f"ERROR: {str(e)}", flush=True) #Imprime el error
        return jsonify({"error": str(e)}), 500 #Devuelve error si algo falla

#Arranca el servidor Flask en el puerto 5000
if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000)
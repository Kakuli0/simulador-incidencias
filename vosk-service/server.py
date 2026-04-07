from flask import Flask, request, jsonify
from vosk import Model, KaldiRecognizer
import wave
import json
import os
import subprocess

app = Flask(__name__)

# Carga del modelo Vosk
model = Model("model_large")

@app.route("/speech", methods=["POST"])
def speech():
    print("--- Nueva petición recibida ---", flush=True)
    try:
        # Recibe el archivo enviado desde Laravel
        file = request.files["audio"]
        print(f"Recibido archivo: {file.filename}", flush=True)

        # Guardamos temporalmente
        filepath = "temp.wav"
        file.save(filepath)
        print(f"Archivo guardado en: {filepath}", flush=True)

        # Convertimos a WAV válido (16kHz mono) por seguridad
        converted_path = "converted.wav"
        print(f"Convirtiendo a: {converted_path}...", flush=True)
        subprocess.run([
            "ffmpeg", "-y",
            "-i", filepath,
            "-ar", "16000",
            "-ac", "1",
            converted_path
        ], check=True)
        print("Conversión completada.", flush=True)

        # Procesamos el audio con Vosk usando context manager
        print("Procesando con Vosk...", flush=True)
        text = ""
        with wave.open(converted_path, "rb") as wf:
            rec = KaldiRecognizer(model, wf.getframerate())

            while True:
                data = wf.readframes(4000)
                if len(data) == 0:
                    break
                if rec.AcceptWaveform(data):
                    res = json.loads(rec.Result())
                    text += res.get("text", "") + " "

            # Resultado final
            final = json.loads(rec.FinalResult())
            text += final.get("text", "")

        print(f"Transcripción final: {text}", flush=True)

        # Eliminamos archivos temporales
        os.remove(filepath)
        os.remove(converted_path)
        print("Archivos temporales eliminados.", flush=True)

        return jsonify({"text": text})

    except Exception as e:
        print(f"ERROR: {str(e)}", flush=True)
        # Devuelve error si algo falla
        return jsonify({"error": str(e)}), 500

if __name__ == "__main__":
    # Arranca el servidor Flask en el puerto 5000
    print("Iniciando servidor Vosk en puerto 5000...", flush=True)
    app.run(host="0.0.0.0", port=5000)
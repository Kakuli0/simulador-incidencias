from flask import Flask, request, jsonify
from vosk import Model, KaldiRecognizer
import wave
import json
import os
import subprocess

app = Flask(__name__)

# Carga del modelo Vosk
model = Model("model")

@app.route("/speech", methods=["POST"])
def speech():
    try:
        # Recibe el archivo enviado desde Laravel
        file = request.files["audio"]

        # Guardamos temporalmente
        filepath = "temp.wav"
        file.save(filepath)

        # Convertimos a WAV válido (16kHz mono) por seguridad
        converted_path = "converted.wav"
        subprocess.run([
            "ffmpeg", "-y",
            "-i", filepath,
            "-ar", "16000",
            "-ac", "1",
            converted_path
        ], check=True)

        # Procesamos el audio con Vosk usando context manager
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

        # Eliminamos archivos temporales
        os.remove(filepath)
        os.remove(converted_path)

        return jsonify({"text": text})

    except Exception as e:
        # Devuelve error si algo falla
        return jsonify({"error": str(e)}), 500

if __name__ == "__main__":
    # Arranca el servidor Flask en el puerto 5000
    app.run(port=5000)
<?php
// camara.php - Pantalla de verificación de persona
session_start();

// Si ya verificó, va directo al juego
if (isset($_SESSION['verificado']) && $_SESSION['verificado'] === true) {
    header('Location: index.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación - Tres en Raya</title>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@4.10.0"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/coco-ssd@2.2.2"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;700&display=swap');

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background-color: #faf8f5;
            color: #5d5754;
            font-family: 'Outfit', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            gap: 1rem;
        }

        h1 { color: #d96a4a; font-weight: 700; }
        .subtitle { color: #a39e99; font-size: 0.9rem; }

        #video-container { position: relative; }

        video {
            border-radius: 12px;
            border: 3px solid #e3dcd3;
            width: 320px;
            display: block;
        }

        canvas {
            position: absolute;
            top: 0; left: 0;
            border-radius: 12px;
        }

        #msg {
            font-weight: 600;
            font-size: 1rem;
            color: #d96a4a;
            text-align: center;
        }

        #msg.ok   { color: #4caf82; }
        #msg.error { color: #d96a4a; }

        #btn-ingresar {
            display: none;
            padding: 12px 32px;
            background-color: #4caf82;
            color: white;
            border: none;
            border-radius: 25px;
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        #btn-ingresar:hover { background-color: #3a9e6f; transform: translateY(-2px); }
    </style>
</head>
<body>

    <h1>Tres en Raya IA</h1>
    <p class="subtitle">Verificación de acceso</p>

    <div id="video-container">
        <video id="camara" autoplay muted playsinline></video>
        <canvas id="canvas"></canvas>
    </div>

    <p id="msg">⏳ Iniciando cámara...</p>
    <button id="btn-ingresar" onclick="ingresar()">✅ Ingresar al juego</button>

    <script>
        let personaDetectada = false;
        let intervalo = null;

        async function iniciar() {
            const video   = document.getElementById('camara');
            const canvas  = document.getElementById('canvas');
            const msg     = document.getElementById('msg');
            const ctx     = canvas.getContext('2d');

            // 1. Activar cámara
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
            } catch (e) {
                msg.textContent = '❌ No se pudo acceder a la cámara.';
                msg.className = 'error';
                return;
            }

            // 2. Cargar modelo
            msg.textContent = '⏳ Cargando modelo de detección...';
            const modelo = await cocoSsd.load();
            msg.textContent = '🔍 Buscando persona frente a la cámara...';

            // 3. Ajustar canvas al tamaño del video
            video.addEventListener('loadedmetadata', () => {
                canvas.width  = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.style.width  = video.offsetWidth  + 'px';
                canvas.style.height = video.offsetHeight + 'px';
            });

            // 4. Detectar cada segundo
            intervalo = setInterval(async () => {
                const predicciones = await modelo.detect(video);

                // Limpiar canvas
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                const persona = predicciones.find(p => p.class === 'person' && p.score > 0.6);

                if (persona) {
                    // Dibujar recuadro verde alrededor de la persona
                    const [x, y, w, h] = persona.bbox;
                    ctx.strokeStyle = '#4caf82';
                    ctx.lineWidth   = 3;
                    ctx.strokeRect(x, y, w, h);
                    ctx.fillStyle = '#4caf82';
                    ctx.font = '14px Outfit';
                    ctx.fillText(`Persona ${Math.round(persona.score * 100)}%`, x, y - 6);

                    if (!personaDetectada) {
                        personaDetectada = true;
                        msg.textContent = '✅ ¡Persona detectada! Puedes ingresar al juego.';
                        msg.className   = 'ok';
                        document.getElementById('btn-ingresar').style.display = 'inline-block';
                        // Tomar foto y enviarla al servidor
                        tomarFoto(video);
                    }
                } else {
                    personaDetectada = false;
                    document.getElementById('btn-ingresar').style.display = 'none';
                    msg.textContent = '❌ No se detecta persona. Acércate a la cámara.';
                    msg.className   = 'error';
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                }
            }, 1000);
        }

        // Captura el frame actual y lo envía a guardar_imagen.php
        function tomarFoto(video) {
            const tmp    = document.createElement('canvas');
            tmp.width    = video.videoWidth;
            tmp.height   = video.videoHeight;
            tmp.getContext('2d').drawImage(video, 0, 0);
            const imagen = tmp.toDataURL('image/jpeg', 0.8);

            fetch('guardar_imagen.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ imagen })
            });
        }

        // Registra sesión y redirige al juego
        function ingresar() {
            fetch('verificar.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ verificado: true })
            })
            .then(r => r.json())
            .then(data => {
                if (data.ok) window.location.href = 'index.php';
            });
        }

        iniciar();
    </script>
</body>
</html>
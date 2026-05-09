<?php
// guardar_imagen.php - Almacén de imágenes capturadas por la cámara
session_start();

header('Content-Type: application/json');

// Solo acepta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

// Lee el cuerpo JSON
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['imagen']) || empty($data['imagen'])) {
    echo json_encode(['ok' => false, 'error' => 'No se recibió imagen']);
    exit;
}

// ─────────────────────────────────────────────
// VERIFICAR QUE LA CARPETA capturas/ EXISTE
// ─────────────────────────────────────────────
$carpeta = __DIR__ . '/capturas/';

if (!is_dir($carpeta)) {
    mkdir($carpeta, 0755, true);
}

// ─────────────────────────────────────────────
// PROCESAR LA IMAGEN BASE64
// ─────────────────────────────────────────────

// El formato llega como: data:image/jpeg;base64,/9j/4AAQ...
$imagen64 = $data['imagen'];

// Separar el encabezado del contenido real
if (strpos($imagen64, 'data:image') === 0) {
    $partes   = explode(',', $imagen64, 2);
    $imagen64 = $partes[1]; // solo la parte base64
}

// Decodificar base64 a binario
$imagenBinaria = base64_decode($imagen64);

if (!$imagenBinaria) {
    echo json_encode(['ok' => false, 'error' => 'Imagen inválida']);
    exit;
}

// ─────────────────────────────────────────────
// GUARDAR LA IMAGEN CON NOMBRE ÚNICO
// ─────────────────────────────────────────────

// Nombre: captura_2025-05-09_14-30-25_abc123.jpg
$fecha     = date('Y-m-d_H-i-s');
$aleatorio = substr(md5(uniqid()), 0, 6);
$nombreArchivo = "captura_{$fecha}_{$aleatorio}.jpg";
$rutaCompleta  = $carpeta . $nombreArchivo;

// Guardar en disco
file_put_contents($rutaCompleta, $imagenBinaria);

// ─────────────────────────────────────────────
// REGISTRAR EN SESIÓN
// ─────────────────────────────────────────────
$_SESSION['captura'] = $nombreArchivo;

echo json_encode([
    'ok'      => true,
    'archivo' => $nombreArchivo,
    'mensaje' => 'Imagen guardada correctamente'
]);
exit;
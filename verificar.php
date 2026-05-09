<?php
// verificar.php - Registra la sesión si la persona fue verificada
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

if (!isset($data['verificado']) || $data['verificado'] !== true) {
    echo json_encode(['ok' => false, 'error' => 'Verificación fallida']);
    exit;
}

// Registra en sesión que el usuario fue verificado
$_SESSION['verificado']  = true;
$_SESSION['tiempo']      = date('Y-m-d H:i:s');

echo json_encode([
    'ok'      => true,
    'mensaje' => 'Verificación exitosa',
    'tiempo'  => $_SESSION['tiempo'],
    'captura' => $_SESSION['captura'] ?? ''
]);
exit;
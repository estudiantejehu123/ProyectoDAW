<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/FiltrosConsulta.php';
require_once __DIR__ . '/../src/ConexionMariaDb.php';
require_once __DIR__ . '/../src/RepositorioIndicadores.php';

// Esta ruta usa la misma consulta que la vista y devuelve el resultado como JSON.
header('Content-Type: application/json; charset=UTF-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['error' => 'metodo'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

try {
    $filtros = FiltrosConsulta::validar($_GET);
    $conexion = ConexionMariaDb::abrir();
    $repositorio = new RepositorioIndicadores($conexion);
    $respuesta = $repositorio->consultar($filtros);
} catch (InvalidArgumentException $error) {
    // 400 indica que el cliente debe corregir algún filtro.
    http_response_code(400);
    $respuesta = ['error' => $error->getMessage()];
} catch (RuntimeException $error) {
    // 503 indica que la consulta está temporalmente fuera de servicio.
    error_log($error->getMessage());
    http_response_code(503);
    $respuesta = ['error' => 'datos_no_disponibles'];
}

echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

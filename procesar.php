<?php
declare(strict_types=1);

require_once __DIR__ . '/src/FiltrosConsulta.php';

// El Explorador envía sus campos por POST. PHP comprueba los valores recibidos.
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        throw new InvalidArgumentException('metodo');
    }
    $filtros = FiltrosConsulta::validar($_POST);
} catch (InvalidArgumentException $error) {
    // El formulario usa este código para señalar la casilla o el campo que falló.
    $codigo = rawurlencode($error->getMessage());
    header("Location: formulario.php?error={$codigo}#explorador", true, 303);
    exit;
}

// El código 303 indica al navegador que abra la vista de resultados mediante GET.
$parametros = http_build_query($filtros, '', '&', PHP_QUERY_RFC3986);
$destino = 'resultados.php';
if ($parametros !== '') {
    $destino .= '?' . $parametros;
}

header('Location: ' . $destino, true, 303);
exit;

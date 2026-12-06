<?php
declare(strict_types=1);

require_once __DIR__ . '/src/FiltrosConsulta.php';
require_once __DIR__ . '/src/ConexionMariaDb.php';
require_once __DIR__ . '/src/RepositorioIndicadores.php';

$resultado = null;
$filtros = [];
$mensaje = '';

// Los filtros quedan en la URL. Se validan otra vez al abrir o compartir ese enlace.
try {
    $filtros = FiltrosConsulta::validar($_GET);
    $conexion = ConexionMariaDb::abrir();
    $repositorio = new RepositorioIndicadores($conexion);
    $resultado = $repositorio->consultar($filtros);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    $mensaje = 'Hay un filtro inválido. Vuelve al explorador y revisa la selección.';
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(503);
    $mensaje = 'Los datos de la encuesta no están disponibles en este momento.';
}

// Escapa los nombres y filtros antes de mostrarlos dentro de HTML.
function html(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cifra(?float $valor, string $unidad = '', int $decimales = 2): string
{
    if ($valor === null) {
        return 'Sin datos';
    }

    return number_format($valor, $decimales, '.', ',') . $unidad;
}

// Convierte los códigos de las casillas en nombres para la lista de filtros activos.
$opciones = [
    'sexo' => ['Sexo', ['H' => 'Hombres', 'M' => 'Mujeres']],
    'grupo_edad' => ['Edad', ['20-39' => '20–39', '40-59' => '40–59', '60+' => '60 o más']],
    'estrato' => ['Contexto de la zona de residencia', FiltrosConsulta::NIVELES_CONTEXTO_RESIDENCIA],
    'categoria_imc' => ['Categorías de IMC visibles', [
        'bajo_peso' => 'Bajo peso', 'peso_normal' => 'Peso normal', 'sobrepeso' => 'Sobrepeso', 'obesidad' => 'Obesidad',
    ]],
    'diagnostico' => ['Diagnóstico', [
        'hipertension' => 'Hipertensión', 'diabetes' => 'Diabetes', 'ambos' => 'Hipertensión y diabetes',
    ]],
];
$filtrosVisibles = [];
foreach ($opciones as $campo => [$etiqueta, $nombresPorCodigo]) {
    if (!isset($filtros[$campo])) {
        continue;
    }

    $nombres = [];
    foreach ((array) $filtros[$campo] as $codigo) {
        $nombres[] = $nombresPorCodigo[$codigo] ?? $codigo;
    }
    $filtrosVisibles[$etiqueta] = implode(', ', $nombres);
}

// Es posible elegir un mínimo, un máximo o los dos.
$intervalos = [
    'actividad_minutos' => ['Actividad física', 'min/semana'],
    'sedentarismo_horas' => ['Tiempo sentado', 'h/día'],
];
foreach ($intervalos as $campo => [$etiqueta, $unidad]) {
    $min = $filtros[$campo . '_min'] ?? null;
    $max = $filtros[$campo . '_max'] ?? null;
    if ($min === null && $max === null) {
        continue;
    }

    if ($min === null) {
        $intervalo = "Hasta {$max}";
    } elseif ($max === null) {
        $intervalo = "Desde {$min}";
    } else {
        $intervalo = "{$min} a {$max}";
    }
    $filtrosVisibles[$etiqueta] = "{$intervalo} {$unidad}";
}
if (isset($filtros['alimento'])) {
    $filtrosVisibles['Alimento'] = "{$filtros['alimento']} ({$filtros['grupo_alimento']}), mínimo {$filtros['frecuencia_minima']} días/semana";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HealthTech | Visualizaciones</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <header class="site-header">
        <nav class="navbar container" aria-label="Navegación principal">
            <a class="brand" href="index.php" aria-label="HealthTech, Inicio">
                <span class="brand-mark" aria-hidden="true">+</span>
                <span>Health<span class="brand-accent">Tech</span></span>
            </a>
            <ul class="nav-links">
                <li><a href="index.php">Inicio</a></li>
                <li><a href="index.php#institucional">Institucional</a></li>
                <li><a href="formulario.php#explorador">Explorador</a></li>
                <li><a href="resultados.php" aria-current="page">Visualizaciones</a></li>
                <li><a href="formulario.php#perfil">Mi perfil</a></li>
                <li><a href="index.php#ayuda">Ayuda</a></li>
            </ul>
        </nav>
    </header>

    <main id="contenido" class="container page-content">
        <section class="page-intro">
            <h1>Resultados de la consulta</h1>
            <p class="coverage">ENSANUT 2018 · Ciudad de México · Adultos de 20 años o más · Muestra sin ponderar</p>
            <div class="form-actions">
                <a class="button button-secondary" href="formulario.php#explorador">Volver a los filtros</a>
                <?php if ($filtros !== []): ?>
                    <a class="button button-quiet" href="resultados.php">Ver la muestra completa</a>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($filtrosVisibles !== []): ?>
            <section class="panel active-filters" aria-labelledby="filtros-activos">
                <h2 id="filtros-activos">Filtros activos</h2>
                <ul>
                    <?php foreach ($filtrosVisibles as $etiqueta => $valor): ?>
                        <li><strong><?= html($etiqueta) ?></strong> · <?= html($valor) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <!-- Con datos se muestra el resumen. Si la consulta falla se muestra su mensaje. -->
        <?php if ($resultado === null): ?>
            <p class="notice notice-info" role="alert"><?= html($mensaje) ?></p>
        <?php else: ?>
            <?php $resumen = $resultado['resumen']; ?>
            <div class="metric-grid">
                <article class="metric-card">
                    <h2>Personas con IMC válido</h2>
                    <p class="metric-value"><?= cifra($resumen['n_imc_valido'], '', 0) ?></p>
                </article>
                <article class="metric-card">
                    <h2>Exceso de peso</h2>
                    <p class="metric-value"><?= cifra($resumen['exceso_peso_porcentaje'], ' %') ?></p>
                    <p><?= cifra($resumen['n_exceso_peso'], '', 0) ?> personas con sobrepeso u obesidad</p>
                </article>
                <article class="metric-card">
                    <h2>IMC promedio</h2>
                    <p class="metric-value"><?= cifra($resumen['imc_promedio'], ' kg/m²') ?></p>
                </article>
            </div>

            <?php if ($resumen['muestra_pequena']): ?>
                <p class="notice notice-info">La consulta incluye menos de 30 personas con IMC válido. Interpreta los resultados como una descripción de ese grupo.</p>
            <?php endif; ?>

            <?php if ($resumen['n_imc_valido'] === 0): ?>
                <p class="notice notice-info">No se encontraron personas con IMC válido para los filtros aplicados.</p>
            <?php elseif ($resultado['categorias'] === []): ?>
                <p class="notice notice-info">Ninguna persona del grupo pertenece a las categorías de IMC seleccionadas.</p>
            <?php else: ?>
                <!-- meter representa cada porcentaje en una barra de 0 a 100. -->
                <section class="panel results-panel" aria-labelledby="distribucion-imc">
                    <h2 id="distribucion-imc">Distribución por categoría de IMC</h2>
                    <ul class="distribution">
                        <?php foreach ($resultado['categorias'] as $categoria): ?>
                            <li>
                                <span><?= html($categoria['nombre']) ?></span>
                                <meter min="0" max="100" value="<?= $categoria['porcentaje_muestra'] ?>" aria-hidden="true"></meter>
                                <strong><?= cifra($categoria['porcentaje_muestra'], ' %') ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="source-note">Los porcentajes usan el total con IMC válido, incluidas las categorías ocultas.</p>
                </section>

                <section class="panel results-panel" aria-labelledby="detalle-imc">
                    <h2 id="detalle-imc">Indicadores por categoría de IMC</h2>
                    <div class="table-scroll" tabindex="0" role="region" aria-label="Tabla de indicadores por categoría de IMC">
                        <table class="results-table">
                            <thead>
                                <tr>
                                    <th scope="col">Categoría</th>
                                    <th scope="col">Personas</th>
                                    <th scope="col">IMC promedio</th>
                                    <th scope="col">Actividad (min/semana)</th>
                                    <th scope="col">Tiempo sentado (h/día)</th>
                                    <th scope="col">Hipertensión</th>
                                    <th scope="col">Diabetes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($resultado['categorias'] as $categoria): ?>
                                    <tr>
                                        <th scope="row"><?= html($categoria['nombre']) ?></th>
                                        <td><?= cifra($categoria['n'], '', 0) ?></td>
                                        <td><?= cifra($categoria['imc_promedio']) ?></td>
                                        <td><?= cifra($categoria['actividad_minutos_promedio']) ?><small>n = <?= cifra($categoria['n_actividad'], '', 0) ?></small></td>
                                        <td><?= cifra($categoria['horas_sentado_promedio']) ?><small>n = <?= cifra($categoria['n_sedentarismo'], '', 0) ?></small></td>
                                        <td><?= cifra($categoria['hipertension_porcentaje'], ' %') ?><small>n = <?= cifra($categoria['n_hipertension'], '', 0) ?></small></td>
                                        <td><?= cifra($categoria['diabetes_porcentaje'], ' %') ?><small>n = <?= cifra($categoria['n_diabetes'], '', 0) ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="source-note">Cada indicador usa las respuestas válidas de su categoría. La actividad física y el tiempo sentado cubren de 20 a 69 años. El porcentaje de diabetes excluye la diabetes gestacional.</p>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>

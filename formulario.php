<?php
require_once __DIR__ . '/src/FiltrosConsulta.php';
require_once __DIR__ . '/src/ConexionMariaDb.php';
require_once __DIR__ . '/src/RepositorioIndicadores.php';

// Las sugerencias de alimentos se leen de MariaDB al abrir el Explorador.
$catalogoAlimentos = [];
try {
    $conexion = ConexionMariaDb::abrir();
    $repositorio = new RepositorioIndicadores($conexion);
    $catalogoAlimentos = $repositorio->catalogoAlimentos();
} catch (RuntimeException $error) {
    // El formulario puede abrir aunque el catálogo esté temporalmente fuera de servicio.
    error_log($error->getMessage());
}
$gruposAlimentos = array_unique(array_column($catalogoAlimentos, 'grupo'));

// procesar.php devuelve un código de error. Solo se muestran los mensajes definidos aquí.
$serverErrors = [
    'metodo' => 'No se pudo validar el envío. Vuelve a intentarlo.',
    'sexo' => 'Revisa la selección de sexo.',
    'grupo_edad' => 'Revisa la selección de edad.',
    'estrato' => 'Revisa la selección de niveles del contexto de residencia.',
    'categoria_imc' => 'Revisa la selección de categorías de IMC.',
    'actividad' => 'Revisa el intervalo de actividad física.',
    'sedentarismo' => 'Revisa el intervalo de tiempo sentado.',
    'alimento' => 'Completa un grupo y un alimento válidos.',
    'frecuencia_minima' => 'La frecuencia mínima debe ser un número entero de 0 a 7 días.',
    'diagnostico' => 'Revisa la opción de diagnóstico.',
];
$serverError = $_GET['error'] ?? '';
if (!is_string($serverError) || !array_key_exists($serverError, $serverErrors)) {
    $serverError = '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Configura filtros de consulta y calcula un perfil ilustrativo de IMC en HealthTech.">
    <title>HealthTech | Explorador y perfil</title>
    <link rel="stylesheet" href="css/estilos.css">
    <script src="js/validacion.js" defer></script>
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
                <li><a href="#explorador" aria-current="page">Explorador</a></li>
                <li><a href="resultados.php">Visualizaciones</a></li>
                <li><a href="#perfil">Mi perfil</a></li>
                <li><a href="index.php#ayuda">Ayuda</a></li>
            </ul>
        </nav>
    </header>

    <main id="contenido" class="container page-content">
        <section class="page-intro" id="explorador">
            <p class="eyebrow">Consulta de indicadores</p>
            <h1>Explorador estadístico</h1>
            <p class="coverage">CDMX · Adultos de 20 años o más · ENSANUT 2018</p>
        </section>

        <div class="explorer-layout">
            <section class="panel filter-panel" aria-labelledby="filters-title">
                <h2 id="filters-title">Filtros del grupo</h2>
                <p class="form-intro">Sin selección se conserva Todos o Sin restricción, según el filtro.</p>
                <!-- El Explorador envía los filtros por POST. JavaScript presenta los errores junto al campo. -->
                <form id="filter-form" action="procesar.php" method="post" novalidate data-server-error="<?= htmlspecialchars($serverError, ENT_QUOTES, 'UTF-8') ?>">
                    <p class="field-error form-error" id="error-general" role="alert"><?= $serverError === 'metodo' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>

                    <fieldset class="filter-group" aria-describedby="ayuda-sexo error-sexo">
                        <legend>Sexo</legend>
                        <div class="choice-list">
                            <label class="choice"><input type="checkbox" name="sexo[]" value="H"> Hombres</label>
                            <label class="choice"><input type="checkbox" name="sexo[]" value="M"> Mujeres</label>
                        </div>
                        <small class="field-help" id="ayuda-sexo">Todos si no eliges una opción.</small>
                        <p class="field-error" id="error-sexo" role="alert"><?= $serverError === 'sexo' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </fieldset>

                    <fieldset class="filter-group" aria-describedby="ayuda-edad error-grupo-edad">
                        <legend>Edad</legend>
                        <div class="choice-list">
                            <label class="choice"><input type="checkbox" name="grupo_edad[]" value="20-39"> 20–39 años</label>
                            <label class="choice"><input type="checkbox" name="grupo_edad[]" value="40-59"> 40–59 años</label>
                            <label class="choice"><input type="checkbox" name="grupo_edad[]" value="60+"> 60 años o más</label>
                        </div>
                        <small class="field-help" id="ayuda-edad">Todos si no eliges una opción.</small>
                        <p class="field-error" id="error-grupo-edad" role="alert"><?= $serverError === 'grupo_edad' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </fieldset>

                    <fieldset class="filter-group" aria-describedby="ayuda-estrato error-estrato">
                        <legend>Contexto de la zona de residencia</legend>
                        <p class="field-help" id="ayuda-estrato">ENSANUT agrupa las zonas según las características de sus habitantes, de las viviendas y de su equipamiento. Deja las casillas vacías para incluir todos los niveles.</p>
                        <div class="choice-list choice-grid">
                            <?php foreach (FiltrosConsulta::NIVELES_CONTEXTO_RESIDENCIA as $codigo => $nivel): ?>
                                <label class="choice"><input type="checkbox" name="estrato[]" value="<?= $codigo ?>"> <?= htmlspecialchars($nivel, ENT_QUOTES, 'UTF-8') ?></label>
                            <?php endforeach; ?>
                        </div>
                        <p class="field-error" id="error-estrato" role="alert"><?= $serverError === 'estrato' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </fieldset>

                    <!-- La categoría de IMC se usa para elegir las filas visibles de resultados. -->
                    <fieldset class="filter-group" aria-describedby="ayuda-imc error-categoria-imc">
                        <legend>Categorías visibles de IMC</legend>
                        <div class="choice-list">
                            <label class="choice"><input type="checkbox" name="categoria_imc[]" value="bajo_peso"> Bajo peso</label>
                            <label class="choice"><input type="checkbox" name="categoria_imc[]" value="peso_normal"> Peso normal</label>
                            <label class="choice"><input type="checkbox" name="categoria_imc[]" value="sobrepeso"> Sobrepeso</label>
                            <label class="choice"><input type="checkbox" name="categoria_imc[]" value="obesidad"> Obesidad</label>
                        </div>
                        <small class="field-help" id="ayuda-imc">La selección controla las series visibles; no cambia el denominador general.</small>
                        <p class="field-error" id="error-categoria-imc" role="alert"><?= $serverError === 'categoria_imc' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </fieldset>

                    <fieldset class="filter-group" aria-describedby="ayuda-actividad error-actividad">
                        <legend>Actividad física (minutos por semana)</legend>
                        <div class="range-fields">
                            <div class="field">
                                <label for="actividad-min">Desde</label>
                                <input id="actividad-min" name="actividad_minutos_min" type="number" min="0" max="10080" step="any" inputmode="decimal" aria-describedby="ayuda-actividad error-actividad">
                            </div>
                            <div class="field">
                                <label for="actividad-max">Hasta</label>
                                <input id="actividad-max" name="actividad_minutos_max" type="number" min="0" max="10080" step="any" inputmode="decimal" aria-describedby="ayuda-actividad error-actividad">
                            </div>
                        </div>
                        <small class="field-help" id="ayuda-actividad">Sin restricción si ambos campos están vacíos. Aplica a edades de 20 a 69 años.</small>
                        <p class="field-error" id="error-actividad" role="alert"><?= $serverError === 'actividad' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </fieldset>

                    <fieldset class="filter-group" aria-describedby="ayuda-sedentarismo error-sedentarismo">
                        <legend>Tiempo sentado (horas)</legend>
                        <div class="range-fields">
                            <div class="field">
                                <label for="sedentarismo-min">Desde</label>
                                <input id="sedentarismo-min" name="sedentarismo_horas_min" type="number" min="0" max="24" step="any" inputmode="decimal" aria-describedby="ayuda-sedentarismo error-sedentarismo">
                            </div>
                            <div class="field">
                                <label for="sedentarismo-max">Hasta</label>
                                <input id="sedentarismo-max" name="sedentarismo_horas_max" type="number" min="0" max="24" step="any" inputmode="decimal" aria-describedby="ayuda-sedentarismo error-sedentarismo">
                            </div>
                        </div>
                        <small class="field-help" id="ayuda-sedentarismo">Sin restricción si ambos campos están vacíos.</small>
                        <p class="field-error" id="error-sedentarismo" role="alert"><?= $serverError === 'sedentarismo' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </fieldset>

                    <fieldset class="filter-group" aria-describedby="ayuda-alimento error-alimento error-frecuencia">
                        <legend>Alimento / frecuencia</legend>
                        <p class="field-help" id="ayuda-alimento">Usa las sugerencias del catálogo ENSANUT para elegir el grupo y el alimento.</p>
                        <div class="field">
                            <label for="grupo-alimento">Grupo de alimentos</label>
                            <input id="grupo-alimento" name="grupo_alimento" type="text" maxlength="100" list="grupos-alimentos" autocomplete="off" aria-describedby="ayuda-alimento error-alimento">
                            <datalist id="grupos-alimentos">
                                <?php foreach ($gruposAlimentos as $grupo): ?>
                                    <option value="<?= htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8') ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="field">
                            <label for="alimento">Alimento</label>
                            <input id="alimento" name="alimento" type="text" maxlength="160" list="alimentos" autocomplete="off" aria-describedby="ayuda-alimento error-alimento">
                            <datalist id="alimentos">
                                <?php foreach ($catalogoAlimentos as $entrada): ?>
                                    <option value="<?= htmlspecialchars($entrada['alimento'], ENT_QUOTES, 'UTF-8') ?>" label="<?= htmlspecialchars($entrada['grupo'], ENT_QUOTES, 'UTF-8') ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="field">
                            <label for="frecuencia-minima">Frecuencia mínima (días, de 0 a 7)</label>
                            <input id="frecuencia-minima" name="frecuencia_minima" type="number" min="0" max="7" step="1" inputmode="numeric" aria-describedby="error-frecuencia">
                        </div>
                        <p class="field-error" id="error-alimento" role="alert"><?= $serverError === 'alimento' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>
                        <p class="field-error" id="error-frecuencia" role="alert"><?= $serverError === 'frecuencia_minima' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </fieldset>

                    <div class="field">
                        <label for="diagnostico">Diagnóstico previo</label>
                        <select id="diagnostico" name="diagnostico" aria-describedby="error-diagnostico">
                            <option value="">Todos</option>
                            <option value="hipertension">Hipertensión</option>
                            <option value="diabetes">Diabetes</option>
                            <option value="ambos">Ambos</option>
                        </select>
                        <p class="field-error" id="error-diagnostico" role="alert"><?= $serverError === 'diagnostico' ? htmlspecialchars($serverErrors[$serverError], ENT_QUOTES, 'UTF-8') : '' ?></p>
                    </div>

                    <div class="form-actions">
                        <button class="button button-primary" type="submit">Aplicar</button>
                        <button class="button button-quiet" type="reset">Limpiar</button>
                    </div>
                </form>
            </section>

            <aside>
                <section class="panel results-placeholder">
                    <h2>Resultados de la consulta</h2>
                    <p>Al aplicar los filtros verás el tamaño de la muestra válida, el IMC promedio y la distribución del grupo seleccionado.</p>
                    <a class="button button-secondary" href="resultados.php">Consultar la muestra completa</a>
                </section>
            </aside>
        </div>

        <!-- Mi perfil calcula el IMC en JavaScript con los datos escritos en esta página. -->
        <section class="profile-section" id="perfil" aria-labelledby="profile-title">
            <div class="section-heading">
                <p class="eyebrow">Mi perfil</p>
                <h2 id="profile-title">Comparación de perfil</h2>
                <p>Calcula un IMC ilustrativo con los datos que introduces. La información se usa solo en esta página y no se guarda.</p>
            </div>
            <div class="profile-layout">
                <form id="profile-form" class="panel profile-form" action="formulario.php#perfil" method="post" novalidate>
                    <h3>Datos de consulta</h3>
                    <div class="field">
                        <label for="perfil-sexo">Sexo</label>
                        <select id="perfil-sexo" name="perfil_sexo" required aria-describedby="error-perfil-sexo">
                            <option value="">Selecciona una opción</option>
                            <option value="H">Hombre</option>
                            <option value="M">Mujer</option>
                        </select>
                        <p class="field-error" id="error-perfil-sexo" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="perfil-edad">Edad en años</label>
                        <input id="perfil-edad" name="perfil_edad" type="number" min="20" step="1" inputmode="numeric" required aria-describedby="error-perfil-edad">
                        <p class="field-error" id="error-perfil-edad" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="perfil-peso">Peso en kg</label>
                        <input id="perfil-peso" name="perfil_peso" type="number" min="0.01" step="any" inputmode="decimal" required aria-describedby="error-perfil-peso">
                        <p class="field-error" id="error-perfil-peso" role="alert"></p>
                    </div>
                    <div class="field">
                        <label for="perfil-estatura">Estatura en cm</label>
                        <input id="perfil-estatura" name="perfil_estatura" type="number" min="0.01" step="any" inputmode="decimal" required aria-describedby="error-perfil-estatura">
                        <p class="field-error" id="error-perfil-estatura" role="alert"></p>
                    </div>
                    <div class="form-actions">
                        <button class="button button-primary" type="submit">Calcular perfil</button>
                        <button class="button button-quiet" type="reset">Limpiar</button>
                    </div>
                    <noscript><p class="notice notice-info">Activa JavaScript para validar y calcular el perfil en esta página.</p></noscript>
                </form>

                <section class="panel profile-result" aria-labelledby="profile-result-title" aria-live="polite" aria-atomic="true">
                    <h3 id="profile-result-title">Resultado ilustrativo</h3>
                    <p>IMC del perfil</p>
                    <output id="imc-valor">No disponible</output>
                    <p id="imc-clasificacion" class="result-category">Clasificación: No disponible</p>
                    <p><a href="resultados.php">Consultar el IMC promedio de la muestra</a></p>
                    <p>El promedio no es una meta de peso.</p>
                    <p class="field-help">Los datos del formulario no se guardan.</p>
                    <p id="profile-status" class="field-error" role="status"></p>
                </section>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <a class="brand" href="index.php">
                <span class="brand-mark" aria-hidden="true">+</span>
                <span>Health<span class="brand-accent">Tech</span></span>
            </a>
            <p>Fuente ENSANUT 2018.</p>
            <p><a href="index.php#ayuda">Ayuda y limitaciones</a></p>
        </div>
    </footer>
</body>
</html>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="HealthTech: consulta de indicadores de nutrición para personas adultas de la Ciudad de México.">
    <title>HealthTech | Inicio</title>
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
                <li><a href="index.php" aria-current="page">Inicio</a></li>
                <li><a href="#institucional">Institucional</a></li>
                <li><a href="formulario.php#explorador">Explorador</a></li>
                <li><a href="resultados.php">Visualizaciones</a></li>
                <li><a href="formulario.php#perfil">Mi perfil</a></li>
                <li><a href="#ayuda">Ayuda</a></li>
            </ul>
        </nav>
    </header>

    <main id="contenido">
        <section class="home-hero">
            <div class="container">
                <p class="eyebrow">Sistema web de análisis de nutrición</p>
                <h1>Portal de análisis de nutrición</h1>
                <p class="lead">Consulta indicadores de sobrepeso y obesidad y explora asociaciones por sexo, edad, estrato y hábitos registrados.</p>
                <p class="coverage">CDMX · Adultos de 20 años o más · ENSANUT 2018</p>
                <p class="notice notice-info">Prototipo sin datos reales. La edición 2018 corresponde a un levantamiento de 2018–2019 y no describe la situación actual.</p>

                <div class="home-actions">
                    <article class="action-card">
                        <span class="card-icon" aria-hidden="true">01</span>
                        <h2>Explorar datos</h2>
                        <p>Define filtros y consulta indicadores y tablas cuando exista una carga validada.</p>
                        <a class="button button-primary" href="formulario.php#explorador">Abrir módulo</a>
                    </article>
                    <article class="action-card">
                        <span class="card-icon" aria-hidden="true">02</span>
                        <h2>Comparar mi perfil</h2>
                        <p>Calcula un IMC ilustrativo. La referencia del grupo permanece no disponible hasta validar los datos.</p>
                        <a class="button button-secondary" href="formulario.php#perfil">Abrir módulo</a>
                    </article>
                </div>

                <p class="disclaimer">Consulta pública sin registro. Las asociaciones observadas no demuestran causas ni sustituyen la atención médica.</p>
            </div>
        </section>

        <section class="section container" id="institucional">
            <div class="section-heading">
                <p class="eyebrow">Institucional</p>
                <h2>Datos para una lectura clara y responsable</h2>
            </div>
            <p class="section-copy">HealthTech es una propuesta de aplicación web para consultar y comparar indicadores de nutrición de personas adultas de la Ciudad de México a partir de datos públicos de ENSANUT 2018. Organiza información sociodemográfica, antropométrica, de actividad física, alimentación y diagnósticos previos.</p>
            <div class="info-grid">
                <article class="info-card">
                    <h3>Misión</h3>
                    <p>Crear soluciones tecnológicas integrales para impulsar la innovación y el bienestar en la sociedad moderna.</p>
                </article>
                <article class="info-card">
                    <h3>Visión</h3>
                    <p>Posicionarnos en los próximos cinco años como la empresa líder en soluciones digitales, reconocida por transformar grandes volúmenes de información en herramientas clave para el desarrollo del país.</p>
                </article>
            </div>
            <div class="info-grid">
                <article class="info-card">
                    <h3>Cobertura</h3>
                    <p>Ciudad de México y personas de 20 años o más. El módulo de actividad física considera la cobertura definida para edades de 20 a 69 años.</p>
                </article>
                <article class="info-card">
                    <h3>Alcance</h3>
                    <p>Las comparaciones son descriptivas y no prueban relaciones de causa y efecto. No se presentan recomendaciones clínicas personalizadas.</p>
                </article>
            </div>
        </section>

        <section class="help-section" id="ayuda">
            <div class="container">
                <div class="section-heading">
                    <p class="eyebrow">Ayuda</p>
                    <h2>Cómo interpretar la información</h2>
                </div>
                <div class="info-grid">
                    <article class="info-card">
                        <h3>Datos pendientes</h3>
                        <p>Los indicadores, tamaños de muestra y referencias poblacionales se mostrarán como Pendiente o No disponible hasta contar con una carga y validación reproducibles.</p>
                    </article>
                    <article class="info-card">
                        <h3>Indicador de IMC</h3>
                        <p>El IMC es una referencia general, no un diagnóstico ni una meta individual. La categoría se determina con el valor calculado antes de redondear.</p>
                    </article>
                </div>
                <p class="source-note">Fuente prevista: ENSANUT 2018. Revisa la cobertura, los filtros activos y las limitaciones antes de interpretar una comparación.</p>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <a class="brand" href="index.php">
                <span class="brand-mark" aria-hidden="true">+</span>
                <span>Health<span class="brand-accent">Tech</span></span>
            </a>
            <p>Datos para entender. Tecnología para mejorar.</p>
            <p>© <?= date('Y') ?> HealthTech</p>
        </div>
    </footer>
</body>
</html>

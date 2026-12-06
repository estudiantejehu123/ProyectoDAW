<?php
declare(strict_types=1);

final class ConexionMariaDb
{
    // PDO es la herramienta de PHP que abre la conexión y ejecuta SQL.
    public static function abrir(): PDO
    {
        // XAMPP usa config/local.php. El servidor puede indicar otra ruta.
        $archivo = getenv('HEALTHTECH_CONFIG');
        if (!$archivo) {
            $archivo = __DIR__ . '/../config/local.php';
        }

        $config = [];
        if (is_file($archivo)) {
            $config = require $archivo;
        }

        // Si hay datos en las variables de entorno, se usan antes que el archivo.
        $host = getenv('DB_HOST') ?: ($config['host'] ?? '127.0.0.1');
        $puerto = getenv('DB_PORT') ?: ($config['port'] ?? 3306);
        $base = getenv('DB_NAME') ?: ($config['database'] ?? '');
        $usuario = getenv('DB_USER') ?: ($config['user'] ?? '');
        $clave = getenv('DB_PASSWORD');
        if ($clave === false) {
            // getenv devuelve false cuando no existe la variable. Una clave vacía es válida.
            $clave = $config['password'] ?? '';
        }

        if ($base === '' || $usuario === '' || !extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Falta configurar la base o habilitar pdo_mysql.');
        }

        // MariaDB usa el controlador pdo_mysql. El DSN indica dónde está la base.
        $dsn = "mysql:host={$host};port={$puerto};dbname={$base};charset=utf8mb4";
        $opciones = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // PHP puede capturar un fallo de SQL.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Leer cada fila por nombre de columna.
            PDO::ATTR_EMULATE_PREPARES => false, // MariaDB prepara las consultas con parámetros.
        ];

        return new PDO($dsn, $usuario, $clave, $opciones);
    }
}

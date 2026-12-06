# HealthTech · ProyectoDAW

Aplicación PHP para consultar indicadores de nutrición y actividad física en la muestra de ENSANUT 2018 de personas adultas de la Ciudad de México. MariaDB guarda la información de la encuesta. La interfaz presenta agregados de la muestra sin ponderar.

## Estructura de directorios

| Ruta | Función |
| --- | --- |
| `index.php` | Inicio, descripción del sistema y ayuda. |
| `formulario.php` | Explorador, catálogo de alimentos y cálculo de IMC del perfil. |
| `procesar.php` | Valida el envío del explorador y abre la consulta correspondiente. |
| `resultados.php` | Muestra los filtros activos, el resumen, la distribución de IMC y la tabla de indicadores. |
| `api/indicadores.php` | Entrega los indicadores agregados en JSON mediante GET. |
| `src/` | Validación de filtros, conexión PDO y consultas de indicadores. |
| `config/` | Plantilla de configuración. `local.php` se configura en cada instalación y se excluye de Git. |
| `css/`, `js/` | Estilos, validación en navegador y cálculo local del perfil. |
| `database/` | Esquema, script de carga y consultas de verificación. `generated/` contiene el SQL de datos y el reporte de la generación local. |

## Cómo explicar una consulta

1. El usuario entra a `formulario.php`, elige filtros y pulsa **Aplicar**. `js/validacion.js` muestra errores de captura antes del envío.
2. `procesar.php` recibe los filtros por **POST**, es decir, en el cuerpo de la solicitud. Llama a `FiltrosConsulta::validar()` para comprobarlos también en PHP y abre `resultados.php` con los filtros en la URL.
3. `resultados.php` lee los filtros de la URL mediante **GET**, los valida y abre la conexión a MariaDB usando `ConexionMariaDb.php`.
4. `RepositorioIndicadores.php` construye las condiciones `WHERE` y ejecuta la consulta preparada. Los signos `?` indican dónde se usan los valores de los filtros. `GROUP BY` reúne los resultados por categoría de IMC.
5. `resultados.php` muestra las tarjetas, las barras y la tabla. `api/indicadores.php` permite obtener la misma información en JSON. **Mi perfil** usa JavaScript para calcular el IMC personal en el navegador.

## Dónde hacer cambios

| Si necesitas cambiar… | Revisa… |
| --- | --- |
| Un texto, una etiqueta o la ayuda de los filtros | `formulario.php`. Si la etiqueta sale también en los filtros activos, revisa `resultados.php`. Los nombres del contexto de residencia están en `src/FiltrosConsulta.php`. |
| Los valores permitidos de un filtro | `formulario.php`, `js/validacion.js` y `src/FiltrosConsulta.php`. Mantén el mismo intervalo en HTML, JavaScript y PHP. |
| Cómo se aplica un filtro o se calcula un indicador | El método `condiciones()` o `consultar()` de `src/RepositorioIndicadores.php`. |
| El diseño, colores o tamaños | `css/estilos.css`. |
| Los datos de acceso a MariaDB | `config/local.php`, usando `config/local.example.php` como guía. |
| De dónde salen los registros | `database/carga_ensanut.py` explica cómo lee y enlaza los CSV. `database/esquema.sql` define dónde se guardan los datos. |

## Diagrama de clases

```mermaid
classDiagram
    direction TB
    class FiltrosConsulta {
        +validar(entrada) array$
        -texto(entrada, campo, limite, error) string$
        -numero(entrada, campo, maximo, error) ?string$
    }
    class ConexionMariaDb {
        +abrir() PDO$
    }
    class RepositorioIndicadores {
        -PDO conexion
        +__construct(conexion)
        +catalogoAlimentos() array
        +consultar(filtros) array
        -condiciones(filtros) array
    }
    class PDO
    ConexionMariaDb ..> PDO : crea
    RepositorioIndicadores --> PDO : consulta
```

`procesar.php`, `resultados.php` y `api/indicadores.php` llaman a `FiltrosConsulta`. La vista y la API pasan los filtros validados a `RepositorioIndicadores` e inyectan el PDO que devuelve `ConexionMariaDb`. El formulario usa el mismo repositorio para leer el catálogo. El repositorio aplica consultas preparadas.

## Prueba local en Windows con XAMPP

1. Instala [XAMPP para Windows](https://www.apachefriends.org/download.html). En XAMPP Control Panel inicia **Apache** y **MySQL**. El segundo botón inicia MariaDB.
2. Abre `http://localhost/phpmyadmin/`. En **Nueva** crea la base `healthtech`. Selecciona esa base y abre **Importar**. Importa primero `database/esquema.sql` y después `database/generated/carga_ensanut.sql`.
3. Dentro de `C:\xampp\htdocs\ProyectoDAW`, copia `index.php`, `formulario.php`, `procesar.php`, `resultados.php` y las carpetas `api`, `config`, `src`, `css` y `js` del proyecto. Conserva sus nombres y estructura.
4. Si `config/local.php` falta, copia `config/local.example.php` con ese nombre y configura `host` como `127.0.0.1`, `port` como `3306`, `database` como `healthtech`, `user` como `root` y `password` como vacío para una instalación local de XAMPP con los valores de fábrica. Si cambiaste el puerto o la contraseña en XAMPP, usa los valores que configuraste.
5. Abre `http://localhost/ProyectoDAW/` y usa **Explorador**. Ejecuta los casos de verificación indicados abajo. Para la evidencia de MariaDB, selecciona la base `healthtech` en phpMyAdmin, abre **SQL** y ejecuta el contenido de `database/verificar.sql`.

## Instalación en el servidor

1. Usa la base MariaDB asignada al equipo. En las tablas vacías del proyecto ejecuta `database/esquema.sql` y después importa `database/generated/carga_ensanut.sql`. La carga usa una transacción y conserva los identificadores de la primera importación. Para comprobar una carga existente, ejecuta `database/verificar.sql` antes de intentar importarla otra vez.
2. En el directorio web asignado, sube por FTP `index.php`, `formulario.php`, `procesar.php`, `resultados.php`, `api/`, `src/`, `css/` y `js/`. Los archivos de `database/` se usan para la importación fuera del directorio público.
3. Configura en PHP `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASSWORD` con los datos asignados. También se puede usar `HEALTHTECH_CONFIG` con la ruta absoluta de un archivo fuera del directorio web, siguiendo la estructura de `config/local.example.php`. Si el alojamiento funciona mediante FTP sin variables de entorno configurables, la aplicación admite `config/local.php`. Usa una cuenta con permisos de lectura para el sitio, cuando el alojamiento permita asignarla.
4. Comprueba que PHP tenga habilitada la extensión `pdo_mysql`. Abre `resultados.php` desde el servidor y comprueba que la consulta completa muestre 288 personas con IMC válido. Abre el explorador, aplica un filtro y verifica que la vista muestre la selección y actualice los indicadores.

Si necesitas regenerar el SQL con los siete paquetes de ENSANUT, usa Python 3.11 o posterior y ejecuta desde la raíz del repositorio:

```sh
python database/carga_ensanut.py "ruta/a/los/archivos_ENSANUT" database/generated
```

El reporte `database/generated/reporte_carga.json` registra los insumos y sus huellas SHA-256, los conteos de la carga y los controles de vinculación.

## Verificación de la entrega

| Comprobación | Resultado esperado para la carga generada |
| --- | --- |
| Registros de personas y de antropometría | 305 en cada tabla |
| Personas con IMC válido | 288 |
| Personas con sobrepeso u obesidad | 214 de las 288 con IMC válido (74.31 %) |
| Registros de salud | 304 |
| Registros de actividad física | 249 |
| Consumo de alimentos | 48,783 registros de 303 personas |
| `resultados.php` y `api/indicadores.php` | El resumen de la vista y el JSON coinciden. |
| `resultados.php?categoria_imc[]=obesidad` | Se muestra la categoría seleccionada y se mantiene el denominador general. |
| `api/indicadores.php?sedentarismo_horas_max=25` | HTTP 400 con el error de validación. |
| Filtros `60 o más` y `actividad física desde 0` | 38 personas de 60 a 69 años con actividad registrada e IMC válido. |

Para el reporte local, toma una captura de los conteos de MariaDB, una de la consulta completa y una de la consulta filtrada. Indica el entorno de las pruebas como «XAMPP en Windows, `localhost`». Registra el despliegue y las pruebas en el servidor del profesor como pendientes de acceso. La captura del directorio FTP corresponde al despliegue en ese servidor.

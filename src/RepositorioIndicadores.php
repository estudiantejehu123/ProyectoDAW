<?php
declare(strict_types=1);

final class RepositorioIndicadores
{
    // Cada opción de edad se traduce a una condición SQL escrita aquí.
    private const GRUPOS_EDAD = [
        '20-39' => 'p.edad_anios BETWEEN 20 AND 39',
        '40-59' => 'p.edad_anios BETWEEN 40 AND 59',
        '60+' => 'p.edad_anios >= 60',
    ];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Llena las sugerencias de grupo y alimento en el Explorador.
    public function catalogoAlimentos(): array
    {
        $sql = '
            SELECT g.nombre AS grupo, a.nombre AS alimento
            FROM cat_alimento AS a
            JOIN cat_grupo_alimento AS g USING (id_grupo)
            ORDER BY g.nombre, a.nombre
        ';
        $consulta = $this->conexion->query($sql);
        return $consulta->fetchAll();
    }

    public function consultar(array $filtros): array
    {
        [$condicionSql, $parametros] = $this->condiciones($filtros);

        // GROUP BY devuelve una fila por categoría de IMC con sus conteos y promedios.
        // Los LEFT JOIN conservan a las personas que no tienen datos de actividad o salud.
        // Los CASE cuentan diagnósticos válidos. En diabetes, el código 2 es gestacional.
        $sql = "
            SELECT c.codigo, c.nombre, COUNT(*) AS n, SUM(a.imc) AS suma_imc,
                   COUNT(f.min_actividad_sem) AS n_actividad, AVG(f.min_actividad_sem) AS actividad_promedio,
                   COUNT(f.horas_sentado_dia) AS n_sedentarismo, AVG(f.horas_sentado_dia) AS horas_sentado_promedio,
                   COUNT(CASE WHEN s.dx_hipertension IN (1, 2) THEN 1 END) AS n_hipertension,
                   COUNT(CASE WHEN s.dx_hipertension = 1 THEN 1 END) AS hipertension_si,
                   COUNT(CASE WHEN s.dx_diabetes IN (1, 3) THEN 1 END) AS n_diabetes,
                   COUNT(CASE WHEN s.dx_diabetes = 1 THEN 1 END) AS diabetes_si
            FROM persona AS p
            JOIN hogar AS h USING (id_hogar)
            JOIN antropometria AS a USING (id_persona)
            JOIN cat_clasif_imc AS c ON c.id_clasif_imc = a.id_clasif_imc
            LEFT JOIN actividad_fisica AS f ON f.id_persona = p.id_persona
            LEFT JOIN salud_adulto AS s ON s.id_persona = p.id_persona
            WHERE {$condicionSql}
            GROUP BY c.id_clasif_imc, c.codigo, c.nombre
            ORDER BY c.id_clasif_imc";

        // prepare recibe el SQL con signos ?. execute envía los valores por separado.
        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);
        $filas = $consulta->fetchAll();

        // El resumen usa todas las categorías del grupo filtrado.
        $totalPersonas = (int) array_sum(array_column($filas, 'n'));
        $sumaImc = array_sum(array_column($filas, 'suma_imc'));
        $nExcesoPeso = 0;
        $categorias = [];
        $categoriasElegidas = $filtros['categoria_imc'] ?? null;

        foreach ($filas as $fila) {
            $casos = (int) $fila['n'];
            if (in_array($fila['codigo'], ['sobrepeso', 'obesidad'], true)) {
                $nExcesoPeso += $casos;
            }

            // La selección de categorías controla qué filas se muestran en pantalla.
            if ($categoriasElegidas !== null && !in_array($fila['codigo'], $categoriasElegidas, true)) {
                continue;
            }

            $nHipertension = (int) $fila['n_hipertension'];
            $nDiabetes = (int) $fila['n_diabetes'];
            $categorias[] = [
                'codigo' => $fila['codigo'],
                'nombre' => $fila['nombre'],
                'n' => $casos,
                'porcentaje_muestra' => self::porcentaje($casos, $totalPersonas),
                'imc_promedio' => round((float) $fila['suma_imc'] / $casos, 2),
                'actividad_minutos_promedio' => self::promedioOpcional($fila['actividad_promedio']),
                'n_actividad' => (int) $fila['n_actividad'],
                'horas_sentado_promedio' => self::promedioOpcional($fila['horas_sentado_promedio']),
                'n_sedentarismo' => (int) $fila['n_sedentarismo'],
                'hipertension_porcentaje' => self::porcentaje((int) $fila['hipertension_si'], $nHipertension),
                'n_hipertension' => $nHipertension,
                'diabetes_porcentaje' => self::porcentaje((int) $fila['diabetes_si'], $nDiabetes),
                'n_diabetes' => $nDiabetes,
            ];
        }

        $imcPromedio = null;
        if ($totalPersonas > 0) {
            $imcPromedio = round((float) $sumaImc / $totalPersonas, 2);
        }

        // La vista HTML y la API reciben este mismo arreglo.
        return [
            'fuente' => 'ENSANUT 2018',
            'entidad' => 'Ciudad de México',
            'edad_minima' => 20,
            'tipo' => 'Muestra sin ponderar',
            'filtros' => (object) $filtros,
            'resumen' => [
                'n_imc_valido' => $totalPersonas,
                'n_exceso_peso' => $nExcesoPeso,
                'exceso_peso_porcentaje' => self::porcentaje($nExcesoPeso, $totalPersonas),
                'imc_promedio' => $imcPromedio,
                'muestra_pequena' => $totalPersonas > 0 && $totalPersonas < 30,
            ],
            'categorias' => $categorias,
        ];
    }

    private function condiciones(array $filtros): array
    {
        // Todas las consultas empiezan con personas que tienen un IMC válido.
        $condiciones = ['a.apto_imc = 1'];
        $parametros = [];

        // IN acepta cualquiera de las casillas seleccionadas. Se añade un ? por valor.
        foreach (['sexo' => 'p.sexo', 'estrato' => 'h.id_nse'] as $campo => $columna) {
            if (isset($filtros[$campo])) {
                $valores = $filtros[$campo];
                $signos = array_fill(0, count($valores), '?');
                $marcadores = implode(', ', $signos);
                $condiciones[] = "{$columna} IN ({$marcadores})";
                foreach ($valores as $valor) {
                    $parametros[] = $valor;
                }
            }
        }
        if (isset($filtros['grupo_edad'])) {
            $rangos = [];
            foreach ($filtros['grupo_edad'] as $edadElegida) {
                $rangos[] = self::GRUPOS_EDAD[$edadElegida];
            }
            $condiciones[] = '(' . implode(' OR ', $rangos) . ')';
        }

        // Con un solo extremo del intervalo, se aplica únicamente ese límite.
        $columnasNumericas = [
            'actividad_minutos' => 'f.min_actividad_sem',
            'sedentarismo_horas' => 'f.horas_sentado_dia',
        ];
        foreach ($columnasNumericas as $campo => $columna) {
            foreach (['min' => '>=', 'max' => '<='] as $limite => $operador) {
                $valor = $filtros[$campo . '_' . $limite] ?? null;
                if ($valor !== null) {
                    $condiciones[] = "{$columna} {$operador} ?";
                    $parametros[] = $valor;
                }
            }
        }

        if (isset($filtros['alimento'])) {
            // EXISTS comprueba el consumo sin repetir a la persona en el conteo.
            $condiciones[] = "EXISTS (
                SELECT 1 FROM consumo_alimento AS ca
                JOIN cat_alimento AS al ON al.id_alimento = ca.id_alimento
                JOIN cat_grupo_alimento AS g ON g.id_grupo = al.id_grupo
                WHERE ca.id_persona = p.id_persona AND g.nombre = ? AND al.nombre = ?
                  AND ca.dias_consumo_sem >= ?
            )";
            $parametros[] = $filtros['grupo_alimento'];
            $parametros[] = $filtros['alimento'];
            $parametros[] = $filtros['frecuencia_minima'];
        }

        $diagnostico = $filtros['diagnostico'] ?? '';
        if (in_array($diagnostico, ['hipertension', 'ambos'], true)) {
            $condiciones[] = 's.dx_hipertension = 1';
        }
        if (in_array($diagnostico, ['diabetes', 'ambos'], true)) {
            $condiciones[] = 's.dx_diabetes = 1';
        }

        // AND exige que se cumplan todos los filtros seleccionados.
        return [implode(' AND ', $condiciones), $parametros];
    }

    private static function porcentaje(int $numerador, int $total): ?float
    {
        if ($total === 0) {
            return null;
        }

        return round(100 * $numerador / $total, 2);
    }

    private static function promedioOpcional($valor): ?float
    {
        // SQL devuelve NULL si ninguna persona tiene una respuesta para ese indicador.
        if ($valor === null) {
            return null;
        }

        return round((float) $valor, 2);
    }
}

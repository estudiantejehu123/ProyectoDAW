<?php
declare(strict_types=1);

final class FiltrosConsulta
{
    // La pantalla muestra los nombres. El formulario y la base usan los códigos de ENSANUT.
    public const NIVELES_CONTEXTO_RESIDENCIA = [
        1 => 'Bajo',
        2 => 'Medio bajo',
        3 => 'Medio alto',
        4 => 'Alto',
    ];

    private const OPCIONES = [
        'sexo' => ['H', 'M'],
        'grupo_edad' => ['20-39', '40-59', '60+'],
        'estrato' => ['1', '2', '3', '4'],
        'categoria_imc' => ['bajo_peso', 'peso_normal', 'sobrepeso', 'obesidad'],
    ];

    public static function validar(array $entrada): array
    {
        $filtros = [];

        // Las casillas llegan como listas de texto, incluso si se marcó una sola.
        foreach (self::OPCIONES as $campo => $permitidas) {
            $valores = $entrada[$campo] ?? [];
            if (!is_array($valores)) {
                throw new InvalidArgumentException($campo);
            }
            foreach ($valores as $valor) {
                if (!in_array($valor, $permitidas, true)) {
                    throw new InvalidArgumentException($campo);
                }
            }
            if ($valores !== []) {
                // Quitar repetidos y numerar la lista de nuevo facilita construir la URL.
                $filtros[$campo] = array_values(array_unique($valores));
            }
        }

        // Los dos intervalos son opcionales. Cada uno tiene su propio límite.
        $intervalos = [
            'actividad_minutos' => ['actividad', 10080],
            'sedentarismo_horas' => ['sedentarismo', 24],
        ];
        foreach ($intervalos as $campo => [$error, $limite]) {
            $min = self::numero($entrada, $campo . '_min', $limite, $error);
            $max = self::numero($entrada, $campo . '_max', $limite, $error);
            if ($min !== null && $max !== null && (float) $min > (float) $max) {
                throw new InvalidArgumentException($error);
            }
            if ($min !== null) {
                $filtros[$campo . '_min'] = $min;
            }
            if ($max !== null) {
                $filtros[$campo . '_max'] = $max;
            }
        }

        $grupo = self::texto($entrada, 'grupo_alimento', 100, 'alimento');
        $alimento = self::texto($entrada, 'alimento', 160, 'alimento');
        $frecuencia = self::texto($entrada, 'frecuencia_minima', 3, 'frecuencia_minima');

        // El grupo y el alimento se eligen juntos. La frecuencia requiere ambos.
        $hayGrupo = $grupo !== '';
        $hayAlimento = $alimento !== '';
        if ($hayGrupo !== $hayAlimento || (!$hayAlimento && $frecuencia !== '')) {
            throw new InvalidArgumentException('alimento');
        }
        if ($hayAlimento) {
            if (!ctype_digit($frecuencia) || (int) $frecuencia > 7) {
                throw new InvalidArgumentException('frecuencia_minima');
            }
            $filtros['grupo_alimento'] = $grupo;
            $filtros['alimento'] = $alimento;
            $filtros['frecuencia_minima'] = (int) $frecuencia;
        }

        $diagnostico = $entrada['diagnostico'] ?? '';
        if (!in_array($diagnostico, ['', 'hipertension', 'diabetes', 'ambos'], true)) {
            throw new InvalidArgumentException('diagnostico');
        }
        if ($diagnostico !== '') {
            $filtros['diagnostico'] = $diagnostico;
        }

        return $filtros;
    }

    private static function texto(array $entrada, string $campo, int $limite, string $error): string
    {
        $valor = $entrada[$campo] ?? '';
        if (!is_string($valor)) {
            throw new InvalidArgumentException($error);
        }

        $valor = trim($valor);
        // El límite del formulario cuenta caracteres, no bytes UTF-8.
        $longitud = preg_match_all('/./us', $valor);
        if ($longitud === false || $longitud > $limite) {
            throw new InvalidArgumentException($error);
        }
        return $valor;
    }

    private static function numero(array $entrada, string $campo, int $maximo, string $error): ?string
    {
        $valor = self::texto($entrada, $campo, 32, $error);
        if ($valor === '') {
            return null;
        }
        if (!is_numeric($valor)) {
            throw new InvalidArgumentException($error);
        }

        $numero = (float) $valor;
        if (!is_finite($numero) || $numero < 0 || $numero > $maximo) {
            throw new InvalidArgumentException($error);
        }

        // Mantener el texto validado permite reconstruir la URL con el valor escrito.
        return $valor;
    }
}

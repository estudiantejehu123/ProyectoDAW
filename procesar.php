<?php
function volverAlFormulario(string $campo): void
{
    header('Location: formulario.php?error=' . rawurlencode($campo), true, 303);
    exit;
}

function leerOpciones(string $campo, array $permitidas): ?array
{
    $valores = $_POST[$campo] ?? [];
    if (!is_array($valores)) {
        return null;
    }

    $seleccionadas = [];
    foreach ($valores as $valor) {
        if (!is_string($valor) || !in_array($valor, $permitidas, true)) {
            return null;
        }
        $seleccionadas[] = $valor;
    }

    return array_values(array_unique($seleccionadas));
}

function leerTexto(string $campo, int $maxBytes): array
{
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        return [false, null];
    }

    $valor = trim($valor);
    if (strlen($valor) > $maxBytes) {
        return [false, null];
    }

    return [true, $valor];
}

function leerNumeroOpcional(string $campo, float $maximo): array
{
    [$valido, $valor] = leerTexto($campo, 32);
    if (!$valido) {
        return [false, null];
    }
    if ($valor === '') {
        return [true, null];
    }
    if (!is_numeric($valor)) {
        return [false, null];
    }

    $numero = (float) $valor;
    if (!is_finite($numero) || $numero < 0 || $numero > $maximo) {
        return [false, null];
    }

    return [true, $valor];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    volverAlFormulario('metodo');
}

$sexo = leerOpciones('sexo', ['H', 'M']);
if ($sexo === null) {
    volverAlFormulario('sexo');
}

$gruposEdad = leerOpciones('grupo_edad', ['20-39', '40-59', '60+']);
if ($gruposEdad === null) {
    volverAlFormulario('grupo_edad');
}

$estratos = leerOpciones('estrato', ['1', '2', '3', '4']);
if ($estratos === null) {
    volverAlFormulario('estrato');
}

$categoriasImc = leerOpciones('categoria_imc', ['bajo_peso', 'peso_normal', 'sobrepeso', 'obesidad']);
if ($categoriasImc === null) {
    volverAlFormulario('categoria_imc');
}

[$actividadMinValida, $actividadMin] = leerNumeroOpcional('actividad_minutos_min', 10080);
[$actividadMaxValida, $actividadMax] = leerNumeroOpcional('actividad_minutos_max', 10080);
if (!$actividadMinValida || !$actividadMaxValida || ($actividadMin !== null && $actividadMax !== null && (float) $actividadMin > (float) $actividadMax)) {
    volverAlFormulario('actividad');
}

[$sedentarismoMinValido, $sedentarismoMin] = leerNumeroOpcional('sedentarismo_horas_min', 24);
[$sedentarismoMaxValido, $sedentarismoMax] = leerNumeroOpcional('sedentarismo_horas_max', 24);
if (!$sedentarismoMinValido || !$sedentarismoMaxValido || ($sedentarismoMin !== null && $sedentarismoMax !== null && (float) $sedentarismoMin > (float) $sedentarismoMax)) {
    volverAlFormulario('sedentarismo');
}

[$grupoValido, $grupoAlimento] = leerTexto('grupo_alimento', 100);
[$alimentoValido, $alimento] = leerTexto('alimento', 100);
[$frecuenciaValida, $frecuencia] = leerTexto('frecuencia_minima', 3);
if (!$grupoValido || !$alimentoValido || !$frecuenciaValida) {
    volverAlFormulario('alimento');
}

$hayGrupo = $grupoAlimento !== '';
$hayAlimento = $alimento !== '';
$hayFrecuencia = $frecuencia !== '';
if ($hayGrupo !== $hayAlimento || ($hayFrecuencia && !$hayAlimento)) {
    volverAlFormulario('alimento');
}
if ($hayAlimento && (!$hayFrecuencia || !ctype_digit($frecuencia) || (int) $frecuencia > 7)) {
    volverAlFormulario('frecuencia_minima');
}

$diagnostico = $_POST['diagnostico'] ?? '';
if (!is_string($diagnostico) || !in_array($diagnostico, ['', 'hipertension', 'diabetes', 'ambos'], true)) {
    volverAlFormulario('diagnostico');
}

$filtros = [];
if ($sexo !== []) {
    $filtros['sexo'] = $sexo;
}
if ($gruposEdad !== []) {
    $filtros['grupo_edad'] = $gruposEdad;
}
if ($estratos !== []) {
    $filtros['estrato'] = $estratos;
}
if ($categoriasImc !== []) {
    $filtros['categoria_imc'] = $categoriasImc;
}
if ($actividadMin !== null) {
    $filtros['actividad_minutos_min'] = $actividadMin;
}
if ($actividadMax !== null) {
    $filtros['actividad_minutos_max'] = $actividadMax;
}
if ($sedentarismoMin !== null) {
    $filtros['sedentarismo_horas_min'] = $sedentarismoMin;
}
if ($sedentarismoMax !== null) {
    $filtros['sedentarismo_horas_max'] = $sedentarismoMax;
}
if ($hayGrupo) {
    $filtros['grupo_alimento'] = $grupoAlimento;
    $filtros['alimento'] = $alimento;
    $filtros['frecuencia_minima'] = (int) $frecuencia;
}
if ($diagnostico !== '') {
    $filtros['diagnostico'] = $diagnostico;
}

$query = http_build_query($filtros, '', '&', PHP_QUERY_RFC3986);
header('Location: resultados.php' . ($query === '' ? '' : '?' . $query), true, 303);
exit;

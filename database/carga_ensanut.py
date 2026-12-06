"""Genera la carga SQL de HealthTech a partir de los siete ZIP/CSV del INSP."""

import argparse
import csv
import hashlib
import io
import json
from collections import Counter
from contextlib import contextmanager
from decimal import Decimal, InvalidOperation
from pathlib import Path
from zipfile import ZipFile


# Estos son los archivos oficiales que se leen para construir la muestra.
FUENTES = (
    "CS_HOGARES", "CS_RESIDENTES", "CN_ANTROPOMETRIA", "CS_ADULTOS",
    "CS_ACT_FIS_ADO", "CN_CAT_ALIMENTOS", "CN_ALIMENTOS_ADU",
)
# La llave del hogar combina unidad de muestreo, vivienda seleccionada y número de hogar.
# NUMREN distingue a las personas de un mismo hogar.
LLAVE_HOGAR = ("UPM", "VIV_SEL", "HOGAR")
LLAVE_PERSONA = (*LLAVE_HOGAR, "NUMREN")
ENTIDAD = "09"
ANIO = 2018


def buscar_archivo(carpeta, fuente):
    for sufijo in (".csv.csv.zip", ".csv.zip", ".zip", ".csv"):
        archivo = carpeta / (fuente + sufijo)
        if archivo.is_file():
            return archivo
    raise ValueError(f"Falta {fuente} en {carpeta}")


@contextmanager
def lector(archivo, nombre, campos):
    """Abre el CSV y lo mantiene disponible mientras se recorren sus filas."""
    if archivo.suffix.lower() == ".zip":
        with ZipFile(archivo) as zip_csv:
            nombre_csv = (nombre + ".csv").casefold()
            ruta = None
            for archivo_interno in zip_csv.namelist():
                if Path(archivo_interno).name.casefold() == nombre_csv:
                    ruta = archivo_interno
                    break
            if ruta is None:
                raise ValueError(f"No se encontró {nombre}.csv dentro de {archivo.name}.")
            with zip_csv.open(ruta) as entrada, io.TextIOWrapper(entrada, encoding="utf-8-sig", newline="") as datos:
                yield validar_columnas(datos, nombre, campos)
    else:
        ruta = archivo.with_name(nombre + ".csv")
        with ruta.open(encoding="utf-8-sig", newline="") as datos:
            yield validar_columnas(datos, nombre, campos)


def validar_columnas(datos, nombre, campos):
    filas = csv.DictReader(datos)
    faltantes = set(campos) - set(filas.fieldnames or ())
    if faltantes:
        raise ValueError(f"{nombre}: faltan columnas {', '.join(sorted(faltantes))}.")
    return filas


def llave(fila, campos):
    valores = tuple(fila[k].strip() for k in campos)
    if not all(valores):
        raise ValueError(f"Llave ENSANUT incompleta: {valores}")
    return valores


def entero(valor):
    valor = valor.strip()
    return int(valor) if valor.isdecimal() else None


def decimal_positivo(valor):
    try:
        numero = Decimal(valor.strip())
    except InvalidOperation:
        return None
    return numero if numero.is_finite() and numero > 0 else None


def codigo(fila, campo, validos):
    valor = entero(fila[campo])
    return valor if valor in validos else None


def indexar(carpeta, fuente, campos_llave, campos, adultos=False):
    """Guarda las filas de CDMX usando la llave de cada hogar o persona."""
    totales = Counter()
    salida = {}
    with lector(carpeta[fuente], fuente, (*campos_llave, "ENT", *campos)) as filas:
        for fila in filas:
            totales["filas_archivo"] += 1
            if fila["ENT"].strip() != ENTIDAD:
                continue
            totales["filas_cdmx"] += 1
            if adultos and codigo(fila, "EDAD", range(20, 121)) is None:
                continue
            totales["filas_consideradas"] += 1
            clave = llave(fila, campos_llave)
            if clave in salida:
                raise ValueError(f"{fuente}: llave repetida {clave}.")
            salida[clave] = {c: fila[c].strip() for c in campos}
    return salida, dict(totales)


def medidas(fila, mayor):
    """Calcula el IMC a partir de las lecturas de peso y talla aceptadas."""
    # El cuestionario usa columnas distintas para las personas de 60 años o más.
    if mayor:
        resultado_peso, resultado_talla = "P14", "P16"
        peso, talla = "PESO12", "TALLA15"
    else:
        resultado_peso, resultado_talla = "P3", "P5"
        peso, talla = "PESO1", "TALLA4"

    def promedio_validas(prefijo, resultado, minimo):
        if fila[resultado] != "1":
            return None
        validas = []
        for repeticion in (1, 2):
            lectura = decimal_positivo(fila[f"{prefijo}_{repeticion}"])
            if lectura is not None and lectura >= minimo:
                validas.append(lectura)

        if not validas:
            return None

        return sum(validas) / len(validas)

    peso_kg = promedio_validas(peso, resultado_peso, 1)
    talla_cm = promedio_validas(talla, resultado_talla, 130)
    imc = None
    clase = None
    if peso_kg is not None and talla_cm is not None and fila["P6"] not in ("1", "3"):
        talla_metros = talla_cm / 100
        calculado = peso_kg / talla_metros ** 2
        if 10 <= calculado <= 58:
            # Estos identificadores coinciden con las filas del catálogo de IMC.
            if calculado < Decimal("18.5"):
                clase = 1  # Bajo peso.
            elif calculado < 25:
                clase = 2  # Peso normal.
            elif calculado < 30:
                clase = 3  # Sobrepeso.
            else:
                clase = 4  # Obesidad.
            imc = round(calculado, 5)
    return peso_kg, talla_cm, imc, clase, imc is not None


def reloj_minutos(texto):
    partes = texto.split(":")
    if len(partes) != 2:
        return None
    horas, minutos = map(entero, partes)
    if horas is None or minutos is None or horas > 24 or minutos > 59:
        return None
    total = 60 * horas + minutos
    return total if total <= 1440 else None


def minutos_semana(dias, duracion, horas_semanales, minutos_semanales):
    # Si hay duración diaria, se multiplica por días. En su defecto se usa el total semanal.
    if dias == 0:
        return 0
    if dias is None:
        return None
    minutos_dia = reloj_minutos(duracion)
    if minutos_dia is not None:
        return dias * minutos_dia
    horas = entero(horas_semanales)
    minutos = entero(minutos_semanales)
    if horas in range(169) and minutos in range(60) and horas * 60 + minutos <= 10080:
        return horas * 60 + minutos
    return None


def actividad(fila):
    """Suma minutos de actividad y convierte el tiempo sentado a horas por día."""
    vigorosa = codigo(fila, "P1", range(8))
    moderada = codigo(fila, "P4", range(8))
    minutos_vigorosa = minutos_semana(vigorosa, fila["P2"], fila["P3_1H"], fila["P3_1M"])
    minutos_moderada = minutos_semana(moderada, fila["P5"], fila["P6_1H"], fila["P6_1M"])
    total = None
    if minutos_vigorosa is not None and minutos_moderada is not None:
        suma_minutos = minutos_vigorosa + minutos_moderada
        if suma_minutos <= 10080:
            total = suma_minutos
    sentado = reloj_minutos(fila["P10"])
    horas = round(Decimal(sentado) / 60, 5) if sentado is not None else None
    return vigorosa, moderada, total, horas, decimal_positivo(fila["F_ACFISADO"])


def catalogos(archivos):
    """Recupera los nombres de grupos y alimentos del diccionario de la encuesta."""
    with lector(archivos["CN_ALIMENTOS_ADU"], "CN_ALIMENTOS_ADU_valores", ("variable", "valor", "etiqueta")) as filas:
        grupos = {int(f["valor"]): f["etiqueta"].strip() for f in filas if f["variable"] == "GRUPO"}
    nombres = {}
    with lector(archivos["CN_CAT_ALIMENTOS"], "CN_CAT_ALIMENTOS", ("CUESTIONARIO", "GRUPO", "P1N", "ALIMENTO")) as filas:
        total = 0
        for fila in filas:
            total += 1
            if fila["CUESTIONARIO"].strip() != "0":
                continue
            clave = (int(fila["GRUPO"]), int(fila["P1N"]))
            if clave in nombres or clave[0] not in grupos or not fila["ALIMENTO"].strip():
                raise ValueError(f"Entrada de catálogo inválida: {clave}")
            nombres[clave] = fila["ALIMENTO"].strip()
    return grupos, nombres, total


def consumo(archivos, ids_persona, ids_alimento):
    """Enlaza cada respuesta de consumo con la persona y el alimento correspondientes."""
    columnas = (*LLAVE_PERSONA, "ENT", "EDAD", "GRUPO", "P1N", "P1_1", "F_ALIM_COM_INSP")
    totales = Counter()
    registros = {}
    with lector(archivos["CN_ALIMENTOS_ADU"], "CN_ALIMENTOS_ADU", columnas) as filas:
        for fila in filas:
            totales["filas_archivo"] += 1
            if fila["ENT"].strip() != ENTIDAD:
                continue
            totales["filas_cdmx"] += 1
            if codigo(fila, "EDAD", range(20, 121)) is None:
                continue
            totales["filas_consideradas"] += 1
            id_persona = ids_persona.get(llave(fila, LLAVE_PERSONA))
            if id_persona is None:
                continue
            alimento = (entero(fila["GRUPO"]), entero(fila["P1N"]))
            if alimento not in ids_alimento:
                raise ValueError(f"Alimento {alimento} de la muestra ausente del catálogo oficial.")
            clave = (id_persona, ids_alimento[alimento])
            if clave in registros:
                raise ValueError(f"Consumo duplicado: {clave}.")
            registros[clave] = (codigo(fila, "P1_1", range(8)), decimal_positivo(fila["F_ALIM_COM_INSP"]))
    return [(*k, *v) for k, v in sorted(registros.items())], dict(totales)


def sql_valor(valor):
    if valor is None:
        return "NULL"
    if isinstance(valor, bool):
        return str(int(valor))
    if isinstance(valor, str):
        return "CONVERT(X'" + valor.encode("utf-8").hex() + "' USING utf8mb4)"
    return str(valor)


def escribir_sql(ruta, tablas):
    # Se escribe un archivo temporal para dejar el SQL anterior disponible si ocurre un fallo.
    temporal = ruta.with_suffix(".tmp")
    try:
        with temporal.open("w", encoding="utf-8", newline="\n") as salida:
            salida.write("-- Carga ENSANUT 2018, CDMX. Aplicar a las tablas vacías del proyecto.\n")
            salida.write("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION';\n")
            salida.write("SET NAMES utf8mb4;\nSTART TRANSACTION;\n")
            for tabla, campos, filas in tablas:
                # Los bloques de 500 filas mantienen manejable cada instrucción INSERT.
                for inicio in range(0, len(filas), 500):
                    lote = filas[inicio:inicio + 500]
                    valores = (f"({', '.join(map(sql_valor, fila))})" for fila in lote)
                    salida.write(f"INSERT INTO {tabla} ({', '.join(campos)}) VALUES\n")
                    salida.write(",\n".join(valores) + ";\n")
            salida.write("COMMIT;\n")
        temporal.replace(ruta)
    finally:
        temporal.unlink(missing_ok=True)


def preparar(archivos):
    # La antropometría define qué personas forman parte de la muestra de HealthTech.
    estadisticas = {}
    ant, estadisticas["CN_ANTROPOMETRIA"] = indexar(
        archivos, "CN_ANTROPOMETRIA", LLAVE_PERSONA,
        ("EDAD", "SEXO", "EST_DIS", "UPM_DIS", "F_ANTROP_INSP", "P6", "P3", "P5",
         "P14", "P16", "PESO1_1", "PESO1_2", "TALLA4_1", "TALLA4_2",
         "PESO12_1", "PESO12_2", "TALLA15_1", "TALLA15_2"), adultos=True,
    )
    if not ant:
        raise ValueError("No hay registros de antropometría de adultos de CDMX.")
    residentes, estadisticas["CS_RESIDENTES"] = indexar(
        archivos, "CS_RESIDENTES", LLAVE_PERSONA, ("EDAD", "SEXO"), adultos=True,
    )
    hogares, estadisticas["CS_HOGARES"] = indexar(
        archivos, "CS_HOGARES", LLAVE_HOGAR, ("ESTRATO", "FAC_HOGAR"),
    )
    salud, estadisticas["CS_ADULTOS"] = indexar(
        archivos, "CS_ADULTOS", LLAVE_PERSONA, ("EDAD", "P4_1", "P3_1", "F_20MAS"), adultos=True,
    )
    act, estadisticas["CS_ACT_FIS_ADO"] = indexar(
        archivos, "CS_ACT_FIS_ADO", LLAVE_PERSONA,
        ("EDAD", "P1", "P2", "P3_1H", "P3_1M", "P4", "P5", "P6_1H", "P6_1M", "P10", "F_ACFISADO"),
        adultos=True,
    )
    grupos, alimentos, n_catalogo = catalogos(archivos)
    estadisticas["CN_CAT_ALIMENTOS"] = {"filas_archivo": n_catalogo, "filas_consideradas": len(alimentos)}

    # Ordenar llaves antes de numerarlas permite reproducir los mismos identificadores.
    ids_persona = {clave: i for i, clave in enumerate(sorted(ant), 1)}
    ids_hogar = {clave: i for i, clave in enumerate(sorted({k[:3] for k in ant}), 1)}
    ids_alimento = {clave: i for i, clave in enumerate(sorted(alimentos), 1)}
    filas_hogar = []
    for clave, id_hogar in ids_hogar.items():
        fila = hogares.get(clave)
        estrato = codigo(fila, "ESTRATO", range(1, 5)) if fila else None
        factor = decimal_positivo(fila["FAC_HOGAR"]) if fila else None
        filas_hogar.append((id_hogar, *clave, ENTIDAD, ANIO, estrato, factor))

    personas, antropometria, salud_adulto, actividad_fisica = [], [], [], []
    control = Counter()
    # Cada persona recibe medidas y los datos de salud y actividad que se pudieron enlazar.
    for clave, id_persona in ids_persona.items():
        fila = ant[clave]
        edad = int(fila["EDAD"])
        sexo = {"1": "H", "2": "M"}.get(fila["SEXO"])
        if sexo is None:
            raise ValueError(f"Sexo fuera del dominio de la fuente: {clave}.")
        residente = residentes.get(clave)
        if residente and (int(residente["EDAD"]), residente["SEXO"]) != (edad, fila["SEXO"]):
            control["diferencia_edad_o_sexo_residentes"] += 1
        personas.append((id_persona, ids_hogar[clave[:3]], clave[3], sexo, edad,
                         fila["EST_DIS"] or None, fila["UPM_DIS"] or None))
        peso, talla, imc, clase, apto = medidas(fila, edad >= 60)
        factor_antrop = decimal_positivo(fila["F_ANTROP_INSP"])
        antropometria.append((id_persona, peso, talla, imc, clase, factor_antrop, apto))
        control["imc_elegible"] += int(apto)
        control["sin_factor_antrop"] += int(factor_antrop is None)
        if clave in salud:
            s = salud[clave]
            salud_adulto.append((id_persona, codigo(s, "P4_1", (1, 2)),
                                 codigo(s, "P3_1", (1, 2, 3)), decimal_positivo(s["F_20MAS"])))
        if clave in act and edad <= 69:
            actividad_fisica.append((id_persona, *actividad(act[clave])))

    alimentos_persona, estadisticas["CN_ALIMENTOS_ADU"] = consumo(archivos, ids_persona, ids_alimento)
    # Cada entrada indica nombre de tabla, columnas y filas. El orden respeta las llaves foráneas.
    tablas = [
        ("cat_grupo_alimento", ("id_grupo", "nombre"), sorted(grupos.items())),
        ("cat_alimento", ("id_alimento", "id_grupo", "codigo_origen", "nombre"),
         [(i, k[0], str(k[1]), alimentos[k]) for k, i in ids_alimento.items()]),
        ("hogar", ("id_hogar", "upm", "viv_sel", "num_hogar", "entidad", "anio_encuesta", "id_nse",
                   "fac_hogar"), filas_hogar),
        ("persona", ("id_persona", "id_hogar", "numren", "sexo", "edad_anios", "est_dis", "upm_dis"), personas),
        ("antropometria", ("id_persona", "peso_kg", "talla_cm", "imc", "id_clasif_imc",
                          "factor_antrop", "apto_imc"), antropometria),
        ("salud_adulto", ("id_persona", "dx_hipertension", "dx_diabetes", "factor_salud"), salud_adulto),
        ("actividad_fisica", ("id_persona", "dias_vigorosa", "dias_moderada", "min_actividad_sem",
                            "horas_sentado_dia", "factor_actividad"), actividad_fisica),
        ("consumo_alimento", ("id_persona", "id_alimento", "dias_consumo_sem", "factor_alimentos"), alimentos_persona),
    ]
    control["hogares_sin_enlace_origen"] = len(ids_hogar.keys() - hogares.keys())
    control["personas_sin_enlace_residentes"] = len(ids_persona.keys() - residentes.keys())
    control["personas_con_consumo"] = len({fila[0] for fila in alimentos_persona})
    control["actividad_minutos_validos"] = sum(fila[3] is not None for fila in actividad_fisica)
    control["sedentarismo_horas_validas"] = sum(fila[4] is not None for fila in actividad_fisica)
    return tablas, estadisticas, dict(control)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("origen", type=Path, help="Carpeta con los archivos oficiales del INSP")
    parser.add_argument("salida", type=Path, help="Carpeta destino del SQL y del reporte JSON")
    args = parser.parse_args()

    try:
        archivos = {fuente: buscar_archivo(args.origen, fuente) for fuente in FUENTES}
        tablas, estadisticas, control = preparar(archivos)
        # La huella SHA-256 identifica exactamente la versión de cada archivo fuente.
        for fuente, archivo in archivos.items():
            with archivo.open("rb") as entrada:
                estadisticas[fuente]["sha256"] = hashlib.file_digest(entrada, "sha256").hexdigest()
            estadisticas[fuente]["archivo"] = archivo.name
        reporte = {"edicion": ANIO, "entidad": ENTIDAD, "origen": estadisticas,
                   "filas_sql": {tabla: len(filas) for tabla, _, filas in tablas}, "control": control}
        args.salida.mkdir(parents=True, exist_ok=True)
        escribir_sql(args.salida / "carga_ensanut.sql", tablas)
        (args.salida / "reporte_carga.json").write_text(
            json.dumps(reporte, indent=2, ensure_ascii=False) + "\n", encoding="utf-8",
        )
        print(json.dumps({"filas_sql": reporte["filas_sql"], "control": control}, indent=2))
    except (ValueError, OSError, csv.Error) as error:
        parser.exit(1, f"Error de carga: {error}\n")


if __name__ == "__main__":
    main()

-- Selecciona la base healthtech en phpMyAdmin antes de ejecutar este archivo.
-- utf8mb4 permite guardar correctamente acentos y otros caracteres.
SET NAMES utf8mb4;

-- Los catálogos guardan los nombres que corresponden a los códigos de la encuesta.
CREATE TABLE IF NOT EXISTS cat_nse (
    id_nse SMALLINT NOT NULL PRIMARY KEY,
    nombre VARCHAR(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cat_clasif_imc (
    id_clasif_imc SMALLINT NOT NULL PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(30) NOT NULL,
    imc_min DECIMAL(6,3) NOT NULL,
    imc_max DECIMAL(6,3) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cat_grupo_alimento (
    id_grupo SMALLINT NOT NULL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cat_alimento (
    id_alimento INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_grupo SMALLINT NOT NULL,
    codigo_origen VARCHAR(30) NOT NULL,
    nombre VARCHAR(160) NOT NULL,
    UNIQUE KEY uq_alimento_fuente (id_grupo, codigo_origen),
    FOREIGN KEY (id_grupo) REFERENCES cat_grupo_alimento (id_grupo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un hogar puede tener varias personas. La llave foránea en persona indica a qué hogar pertenece.
CREATE TABLE IF NOT EXISTS hogar (
    id_hogar INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    upm VARCHAR(12) NOT NULL,
    viv_sel VARCHAR(4) NOT NULL,
    num_hogar VARCHAR(4) NOT NULL,
    entidad CHAR(2) NOT NULL,
    anio_encuesta SMALLINT NOT NULL,
    id_nse SMALLINT NULL,
    fac_hogar DECIMAL(14,4) NULL,
    UNIQUE KEY uq_hogar_fuente (upm, viv_sel, num_hogar, anio_encuesta),
    FOREIGN KEY (id_nse) REFERENCES cat_nse (id_nse),
    CHECK (entidad = '09'),
    CHECK (fac_hogar > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS persona (
    id_persona BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_hogar INT NOT NULL,
    numren VARCHAR(4) NOT NULL,
    sexo CHAR(1) NOT NULL,
    edad_anios SMALLINT NOT NULL,
    est_dis VARCHAR(12) NULL,
    upm_dis VARCHAR(12) NULL,
    UNIQUE KEY uq_persona_fuente (id_hogar, numren),
    KEY idx_sexo_edad (sexo, edad_anios),
    FOREIGN KEY (id_hogar) REFERENCES hogar (id_hogar),
    CHECK (sexo IN ('H', 'M')),
    CHECK (edad_anios >= 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cada persona tiene hasta una fila de medidas. apto_imc indica si entra en las consultas.
-- NULL representa un valor ausente. CHECK exige un intervalo válido cuando existe la medida.
CREATE TABLE IF NOT EXISTS antropometria (
    id_persona BIGINT NOT NULL PRIMARY KEY,
    peso_kg DECIMAL(7,4) NULL,
    talla_cm DECIMAL(6,2) NULL,
    imc DECIMAL(8,5) NULL,
    id_clasif_imc SMALLINT NULL,
    factor_antrop DECIMAL(14,4) NULL,
    apto_imc BOOLEAN NOT NULL,
    FOREIGN KEY (id_persona) REFERENCES persona (id_persona),
    FOREIGN KEY (id_clasif_imc) REFERENCES cat_clasif_imc (id_clasif_imc),
    CHECK (peso_kg > 0),
    CHECK (talla_cm > 0),
    CHECK (factor_antrop > 0),
    CHECK ((apto_imc = 0 AND imc IS NULL AND id_clasif_imc IS NULL)
        OR (apto_imc = 1 AND imc IS NOT NULL AND id_clasif_imc IS NOT NULL
            AND imc BETWEEN 10 AND 58 AND talla_cm IS NOT NULL AND talla_cm >= 130
            AND peso_kg IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Las tablas de salud y actividad física se relacionan mediante id_persona.
CREATE TABLE IF NOT EXISTS salud_adulto (
    id_persona BIGINT NOT NULL PRIMARY KEY,
    dx_hipertension SMALLINT NULL,
    dx_diabetes SMALLINT NULL COMMENT '1=Sí, 2=Gestacional, 3=No',
    factor_salud DECIMAL(14,4) NULL,
    FOREIGN KEY (id_persona) REFERENCES persona (id_persona),
    CHECK (dx_hipertension IN (1, 2)),
    CHECK (dx_diabetes IN (1, 2, 3)),
    CHECK (factor_salud > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS actividad_fisica (
    id_persona BIGINT NOT NULL PRIMARY KEY,
    dias_vigorosa SMALLINT NULL,
    dias_moderada SMALLINT NULL,
    min_actividad_sem INT NULL,
    horas_sentado_dia DECIMAL(7,5) NULL,
    factor_actividad DECIMAL(14,4) NULL,
    FOREIGN KEY (id_persona) REFERENCES persona (id_persona),
    CHECK (dias_vigorosa BETWEEN 0 AND 7),
    CHECK (dias_moderada BETWEEN 0 AND 7),
    CHECK (min_actividad_sem BETWEEN 0 AND 10080),
    CHECK (horas_sentado_dia BETWEEN 0 AND 24),
    CHECK (factor_actividad > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La llave de dos columnas permite varios alimentos por persona y evita repetir el mismo.
CREATE TABLE IF NOT EXISTS consumo_alimento (
    id_persona BIGINT NOT NULL,
    id_alimento INT NOT NULL,
    dias_consumo_sem SMALLINT NULL,
    factor_alimentos DECIMAL(14,4) NULL,
    PRIMARY KEY (id_persona, id_alimento),
    FOREIGN KEY (id_persona) REFERENCES persona (id_persona),
    FOREIGN KEY (id_alimento) REFERENCES cat_alimento (id_alimento),
    CHECK (dias_consumo_sem BETWEEN 0 AND 7),
    CHECK (factor_alimentos > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Los códigos se insertan al crear la base y se actualizan si ya existen.
INSERT INTO cat_nse (id_nse, nombre) VALUES
    (1, 'Estrato 1'), (2, 'Estrato 2'), (3, 'Estrato 3'), (4, 'Estrato 4')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

INSERT INTO cat_clasif_imc (id_clasif_imc, codigo, nombre, imc_min, imc_max) VALUES
    (1, 'bajo_peso', 'Bajo peso', 0, 18.5),
    (2, 'peso_normal', 'Peso normal', 18.5, 25),
    (3, 'sobrepeso', 'Sobrepeso', 25, 30),
    (4, 'obesidad', 'Obesidad', 30, NULL)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), imc_min = VALUES(imc_min), imc_max = VALUES(imc_max);

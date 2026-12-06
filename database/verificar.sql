-- Primera prueba. Ver la versión de MariaDB que ejecuta las consultas.
SELECT VERSION() AS version_mariadb;

-- Segunda prueba. COUNT cuenta las filas y UNION ALL muestra los conteos en una sola tabla.
SELECT 'hogar' AS tabla, COUNT(*) AS filas FROM hogar
UNION ALL SELECT 'persona', COUNT(*) FROM persona
UNION ALL SELECT 'antropometria', COUNT(*) FROM antropometria
UNION ALL SELECT 'imc_elegible', COUNT(*) FROM antropometria WHERE apto_imc = 1
UNION ALL SELECT 'salud_adulto', COUNT(*) FROM salud_adulto
UNION ALL SELECT 'actividad_fisica', COUNT(*) FROM actividad_fisica
UNION ALL SELECT 'consumo_alimento', COUNT(*) FROM consumo_alimento
UNION ALL SELECT 'personas_con_consumo', COUNT(DISTINCT id_persona) FROM consumo_alimento
UNION ALL SELECT 'cat_alimento', COUNT(*) FROM cat_alimento
UNION ALL SELECT 'cat_grupo_alimento', COUNT(*) FROM cat_grupo_alimento;

-- Tercera prueba. Agrupar los IMC válidos por categoría y calcular sus promedios.
SELECT c.nombre AS categoria_imc, COUNT(*) AS n_muestra,
       ROUND(AVG(a.imc), 2) AS imc_promedio
FROM antropometria AS a
JOIN cat_clasif_imc AS c USING (id_clasif_imc)
WHERE a.apto_imc = 1
GROUP BY c.id_clasif_imc, c.nombre
ORDER BY c.id_clasif_imc;

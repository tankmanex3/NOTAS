-- Migración para instalaciones que ya tenían `notas_grades` sin bimestre.
USE bd_usuarios;

SET @col_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'notas_grades'
    AND COLUMN_NAME = 'bimester'
);

SET @sql := IF(@col_exists = 0,
  'ALTER TABLE notas_grades ADD COLUMN bimester TINYINT NOT NULL DEFAULT 1 AFTER subject_id;',
  'SELECT \"OK: bimester ya existe\";'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Reemplaza UNIQUE antiguo si existía
SET @idx_old := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'notas_grades'
    AND INDEX_NAME = 'uniq_student_subject'
);
-- Ese índice a veces es usado para el FK de student_id; agregamos uno alterno antes.
SET @sql2 := IF(@idx_old > 0,
  'ALTER TABLE notas_grades ADD INDEX idx_student_id (student_id);',
  'SELECT \"OK: uniq_student_subject no existe\";'
);
PREPARE stmt2 FROM @sql2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

SET @sql2b := IF(@idx_old > 0,
  'ALTER TABLE notas_grades DROP INDEX uniq_student_subject;',
  'SELECT \"OK: uniq_student_subject no existe\";'
);
PREPARE stmt2b FROM @sql2b;
EXECUTE stmt2b;
DEALLOCATE PREPARE stmt2b;

-- Crea UNIQUE nuevo si no existe
SET @idx_new := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'notas_grades'
    AND INDEX_NAME = 'uniq_student_subject_bim'
);
SET @sql3 := IF(@idx_new = 0,
  'ALTER TABLE notas_grades ADD UNIQUE KEY uniq_student_subject_bim (student_id, subject_id, bimester);',
  'SELECT \"OK: uniq_student_subject_bim ya existe\";'
);
PREPARE stmt3 FROM @sql3;
EXECUTE stmt3;
DEALLOCATE PREPARE stmt3;

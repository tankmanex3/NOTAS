-- Migración: carreras + materias por carrera + campo career_id en alumnos
USE bd_usuarios;

CREATE TABLE IF NOT EXISTS careers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS career_subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  career_id INT NOT NULL,
  subject_id INT NOT NULL,
  UNIQUE KEY uniq_career_subject (career_id, subject_id),
  CONSTRAINT fk_cs_career FOREIGN KEY (career_id) REFERENCES careers(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_cs_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Agregar columna career_id si no existe
SET @col_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'notas_users'
    AND COLUMN_NAME = 'career_id'
);

SET @sql := IF(@col_exists = 0,
  'ALTER TABLE notas_users ADD COLUMN career_id INT NULL AFTER role, ADD KEY idx_notas_users_career_id (career_id);',
  'SELECT \"OK: career_id ya existe\";'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Intentar agregar FK si no existe (ignora error si ya está)
SET @fk_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'notas_users'
    AND CONSTRAINT_NAME = 'fk_notas_users_career'
);
SET @sql2 := IF(@fk_exists = 0,
  'ALTER TABLE notas_users ADD CONSTRAINT fk_notas_users_career FOREIGN KEY (career_id) REFERENCES careers(id) ON DELETE SET NULL ON UPDATE CASCADE;',
  'SELECT \"OK: fk_notas_users_career ya existe\";'
);
PREPARE stmt2 FROM @sql2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- Carreras
INSERT INTO careers (code, name) VALUES
  ('computacion','Computacion'),
  ('medicina','Medicina'),
  ('mecanica','Mecanica'),
  ('electronica','Electronica')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Asignación de materias por carrera
INSERT IGNORE INTO career_subjects (career_id, subject_id)
SELECT c.id, s.id FROM careers c JOIN subjects s
WHERE c.code='computacion' AND s.code IN ('computacion','estructura_datos','insercion_laboral');

INSERT IGNORE INTO career_subjects (career_id, subject_id)
SELECT c.id, s.id FROM careers c JOIN subjects s
WHERE c.code='mecanica' AND s.code IN ('math','fisica','estadistica');

INSERT IGNORE INTO career_subjects (career_id, subject_id)
SELECT c.id, s.id FROM careers c JOIN subjects s
WHERE c.code='medicina' AND s.code IN ('natural','quimica','c_sociales');

INSERT IGNORE INTO career_subjects (career_id, subject_id)
SELECT c.id, s.id FROM careers c JOIN subjects s
WHERE c.code='electronica' AND s.code IN ('math','fisica','computacion');


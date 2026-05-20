-- Crear BD (si no existe) y tablas necesarias
CREATE DATABASE IF NOT EXISTS bd_usuarios CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bd_usuarios;

CREATE TABLE IF NOT EXISTS careers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notas_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role ENUM('teacher','student') NOT NULL,
  career_id INT NULL,
  full_name VARCHAR(160) NOT NULL,
  username VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at TIMESTAMP NULL DEFAULT NULL,
  KEY idx_notas_users_career_id (career_id),
  CONSTRAINT fk_notas_users_career FOREIGN KEY (career_id) REFERENCES careers(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS career_subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  career_id INT NOT NULL,
  subject_id INT NOT NULL,
  UNIQUE KEY uniq_career_subject (career_id, subject_id),
  CONSTRAINT fk_cs_career FOREIGN KEY (career_id) REFERENCES careers(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_cs_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS teacher_subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  subject_id INT NOT NULL,
  UNIQUE KEY uniq_teacher_subject (teacher_id, subject_id),
  CONSTRAINT fk_ts_teacher FOREIGN KEY (teacher_id) REFERENCES notas_users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ts_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notas_grades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  bimester TINYINT NOT NULL DEFAULT 1,
  grade INT NOT NULL,
  updated_by INT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_student_subject_bim (student_id, subject_id, bimester),
  CONSTRAINT fk_notas_grades_student FOREIGN KEY (student_id) REFERENCES notas_users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_notas_grades_teacher FOREIGN KEY (updated_by) REFERENCES notas_users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_notas_grades_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO subjects (code, name) VALUES
  ('math','Matemáticas'),
  ('language','Lenguaje'),
  ('natural','Naturales'),
  ('pe','Educación Física'),
  ('eco_pol','Economía Política'),
  ('rel_ind','Relaciones Industriales'),
  ('computacion','Computación'),
  ('estructura_datos','Estructura de Datos'),
  ('insercion_laboral','Inserción Laboral'),
  ('org_empresas','Organización de Empresas'),
  ('artistica','Artística'),
  ('quimica','Química'),
  ('c_sociales','Ciencias Sociales'),
  ('fisica','Física'),
  ('estadistica','Estadística'),
  ('contabilidad','Contabilidad')
ON DUPLICATE KEY UPDATE name=VALUES(name);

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

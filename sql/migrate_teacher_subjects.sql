-- Migración para agregar tabla teacher_subjects y materias nuevas (si no existen)
USE bd_usuarios;

CREATE TABLE IF NOT EXISTS teacher_subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  subject_id INT NOT NULL,
  UNIQUE KEY uniq_teacher_subject (teacher_id, subject_id),
  CONSTRAINT fk_ts_teacher FOREIGN KEY (teacher_id) REFERENCES notas_users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ts_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO subjects (code, name) VALUES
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

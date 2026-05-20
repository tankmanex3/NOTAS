-- Guarda credenciales (usuario + contraseña en texto) para poder mostrarlas en Admin.
-- Nota: Esto es inseguro en un sistema real, pero se agrega por requerimiento.
USE bd_usuarios;

CREATE TABLE IF NOT EXISTS notas_credentials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  password_plain VARCHAR(64) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user_id (user_id),
  CONSTRAINT fk_notas_credentials_user FOREIGN KEY (user_id) REFERENCES notas_users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;


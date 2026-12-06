-- Passa o login de e-mail para NOME DE UTILIZADOR.
-- Execute UMA vez, no phpMyAdmin (separador SQL), numa base já instalada. Faça backup antes.
-- Cada utilizador existente fica com o nome de utilizador = parte do e-mail antes do "@"
-- (ex.: maria@empresa.co.mz → "maria"). Depois pode alterá-lo em Utilizadores → Editar.

ALTER TABLE users ADD COLUMN username VARCHAR(40) NULL AFTER name;

UPDATE users SET username = LOWER(SUBSTRING_INDEX(email, '@', 1));

-- Se dois utilizadores tiverem o mesmo prefixo, acrescenta o número do utilizador para os distinguir.
UPDATE users u
JOIN (SELECT username FROM users GROUP BY username HAVING COUNT(*) > 1) d ON d.username = u.username
SET u.username = CONCAT(u.username, u.id);

ALTER TABLE users MODIFY username VARCHAR(40) NOT NULL;
ALTER TABLE users ADD UNIQUE KEY uq_users_username (username);
ALTER TABLE users MODIFY email VARCHAR(190) NULL;

ALTER TABLE login_attempts DROP INDEX idx_attempts_email;
ALTER TABLE login_attempts CHANGE email identifier VARCHAR(190) NOT NULL;
ALTER TABLE login_attempts ADD KEY idx_attempts_identifier (identifier, attempted_at);

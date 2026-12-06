-- Instalación completa. Selecciona primero la base migracion en Wasmer.
-- No elimina tablas ni cuentas existentes.

CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre         VARCHAR(100) NOT NULL,
    correo         VARCHAR(150) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    rol            ENUM('admin', 'visualizador') NOT NULL DEFAULT 'visualizador',
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario),
    UNIQUE KEY uq_usuarios_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS carreras (
 id_carrera INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 siglas VARCHAR(20) NOT NULL UNIQUE,
 nombre VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS turnos (
 id_turno INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS generos (
 id_genero INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS aspirantes (
 id_aspirante INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 curp CHAR(18) NOT NULL UNIQUE,
 nombres VARCHAR(80) NOT NULL,
 apellidos VARCHAR(80) NOT NULL,
 correo VARCHAR(120) NOT NULL UNIQUE,
 fecha_nacimiento DATE NOT NULL,
 promedio_prepa DECIMAL(3,1) NOT NULL,
 id_carrera INT UNSIGNED NOT NULL,
 id_turno INT UNSIGNED NOT NULL,
 id_genero INT UNSIGNED NOT NULL,
 solicita_beca TINYINT(1) NOT NULL DEFAULT 0,
 acepta_reglamento TINYINT(1) NOT NULL DEFAULT 0,
 fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 activo TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY (id_carrera) REFERENCES carreras(id_carrera),
 FOREIGN KEY (id_turno) REFERENCES turnos(id_turno),
 FOREIGN KEY (id_genero) REFERENCES generos(id_genero)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Catalogos de ejemplo, editar segun los requisitos escolares.
INSERT INTO carreras (siglas,nombre) VALUES ('ISC','Ingenieria en Sistemas Computacionales'),('ADM','Administracion') ON DUPLICATE KEY UPDATE siglas = carreras.siglas;
INSERT INTO turnos (nombre) VALUES ('Matutino'),('Vespertino') ON DUPLICATE KEY UPDATE nombre = turnos.nombre;
INSERT INTO generos (nombre) VALUES ('Femenino'),('Masculino'),('Otro'),('Prefiero no responder') ON DUPLICATE KEY UPDATE nombre = generos.nombre;
SHOW TABLES;

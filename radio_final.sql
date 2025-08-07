-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS radio_final CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE radio_final;

-- Tabla: estados
CREATE TABLE estados (
    id_estado INT PRIMARY KEY,
    detail VARCHAR(10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: usuarios
CREATE TABLE usuarios (
    id_usuario INT PRIMARY KEY,
    nombre VARCHAR(20),
    apellido VARCHAR(20),
    email VARCHAR(20),
    id_estado INT,
    passhash VARCHAR(20),
    FOREIGN KEY (id_estado) REFERENCES estados(id_estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: subcategorias
CREATE TABLE subcategorias (
    id_subcategoria INT PRIMARY KEY,
    detail VARCHAR(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: datos
CREATE TABLE datos (
    id_dato INT PRIMARY KEY,
    telefono VARCHAR(15),
    email VARCHAR(20),
    web VARCHAR(50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: provincias (asumida por la FK en localidades)
CREATE TABLE provincias (
    id_provincia INT PRIMARY KEY,
    detail VARCHAR(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: localidades
CREATE TABLE localidades (
    id_localidad INT PRIMARY KEY,
    detail VARCHAR(20),
    id_provincia INT,
    FOREIGN KEY (id_provincia) REFERENCES provincias(id_provincia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: domicilios
CREATE TABLE domicilios (
    id_domicilio INT PRIMARY KEY,
    calle VARCHAR(25),
    altura VARCHAR(10),
    piso VARCHAR(5),
    id_localidad INT,
    latitud DECIMAL(10, 7),
    longitud DECIMAL(10, 7),
    FOREIGN KEY (id_localidad) REFERENCES localidades(id_localidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: fuentes
CREATE TABLE fuentes (
    id_fuente INT PRIMARY KEY,
    detail VARCHAR(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla: agentes_culturales
CREATE TABLE agentes_culturales (
    id_agente_cultural INT PRIMARY KEY,
    id_domicilio INT,
    id_dato INT,
    id_fuente INT,
    id_subcategoria INT,
    detail VARCHAR(60),
    FOREIGN KEY (id_domicilio) REFERENCES domicilios(id_domicilio),
    FOREIGN KEY (id_dato) REFERENCES datos(id_dato),
    FOREIGN KEY (id_fuente) REFERENCES fuentes(id_fuente),
    FOREIGN KEY (id_subcategoria) REFERENCES subcategorias(id_subcategoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


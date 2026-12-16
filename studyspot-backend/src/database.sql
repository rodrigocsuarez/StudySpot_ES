SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

DROP DATABASE IF EXISTS studyspot_db;

CREATE DATABASE IF NOT EXISTS studyspot_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE studyspot_db;

CREATE TABLE utilizadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user', 
    pref_ruido INT DEFAULT 3,
    pref_wifi INT DEFAULT 3,
    pref_tomadas INT DEFAULT 3,
    pref_lotacao INT DEFAULT 3,
    data_registo TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE spots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    lat DECIMAL(10, 8) NOT NULL,
    lng DECIMAL(11, 8) NOT NULL,
    descricao TEXT DEFAULT NULL,
    criado_por INT,
    imagem_url VARCHAR(255) DEFAULT NULL,
    status TINYINT DEFAULT 0,
    FOREIGN KEY (criado_por) REFERENCES utilizadores(id)
);

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    spot_id INT NOT NULL,
    user_id INT NOT NULL,
    nota_ruido INT CHECK (nota_ruido BETWEEN 1 AND 5),
    nota_wifi INT CHECK (nota_wifi BETWEEN 1 AND 5),
    nota_tomadas INT CHECK (nota_tomadas BETWEEN 1 AND 5),
    nota_lotacao INT CHECK (nota_lotacao BETWEEN 1 AND 5), 
    comentario TEXT,
    data_review TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (spot_id) REFERENCES spots(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES utilizadores(id)
);

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE reviews;
TRUNCATE TABLE spots;
TRUNCATE TABLE utilizadores;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO utilizadores (id, nome, email, senha, role) 
VALUES (1, 'Rodrigo', 'admin@studyspot.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

INSERT INTO spots (nome, tipo, lat, lng, criado_por, status, descricao, imagem_url) VALUES 
(
    'Biblioteca Municipal de Moscavide', 
    'Biblioteca', 
    38.774912, 
    -9.101543, 
    1, 
    1, 
    'Espaço calmo com excelente iluminação natural, mesas amplas e ambiente propício ao estudo focado.', 
    'https://images.unsplash.com/photo-1507842217343-583bb7270b66?q=80&w=600'
),
(
    'Padaria Portuguesa - Moscavide', 
    'Café', 
    38.775841, 
    -9.102812, 
    1, 
    1, 
    'Zona interior sossegada durante a tarde. Conta com tomadas acessíveis perto das mesas de canto e Wi-Fi estável.', 
    'https://images.unsplash.com/photo-1554118811-1e0d58224f24?q=80&w=600'
),
(
    'Parque das Nações Norte Cowork', 
    'Cowork', 
    38.772530, 
    -9.099521, 
    1, 
    1, 
    'Espaço de trabalho partilhado mesmo no limite de Moscavide. Equipado com internet de fibra dedicada e copa.', 
    'https://images.unsplash.com/photo-1497366216548-37526070297c?q=80&w=600'
);
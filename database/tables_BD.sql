-- Modelo relacional convertido do diagrama conceitual do BRModelo
-- Abra este arquivo no MySQL Workbench e execute o script.
-- Depois use Database > Reverse Engineer para gerar o diagrama EER.

CREATE DATABASE IF NOT EXISTS acessibilidade;
USE acessibilidade;

-- Tabelas principais
CREATE TABLE Usuario (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    endereco VARCHAR(255),
    data_hora_cadastro DATETIME
);

CREATE TABLE Pin (
    codigo INT PRIMARY KEY,
    pin_simbolo VARCHAR(100),
    atributo VARCHAR(255)
);

CREATE TABLE Comentario (
    id_comentario INT AUTO_INCREMENT PRIMARY KEY
);

CREATE TABLE Imagem (
    id_imagem INT AUTO_INCREMENT PRIMARY KEY
);

CREATE TABLE Ocorrencia (
    id_ocorrencia INT AUTO_INCREMENT PRIMARY KEY,
    hora_ocorrencia TIME,
    data_ocorrencia DATE,
    status VARCHAR(50),
    foto VARCHAR(255)
);

CREATE TABLE Administrador (
    adm_codigo INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120),
    email VARCHAR(150)
);

CREATE TABLE Local (
    id_local INT AUTO_INCREMENT PRIMARY KEY,
    tipo_do_local VARCHAR(100),
    nome VARCHAR(150)
);

CREATE TABLE Acessibilidade (
    id_acessibilidade INT AUTO_INCREMENT PRIMARY KEY,
    descricao TEXT,
    tipo_de_acessibilidade VARCHAR(120)
);

CREATE TABLE Feedback (
    id_feedback INT AUTO_INCREMENT PRIMARY KEY,
    nota DECIMAL(3,1),
    hora_feedback TIME,
    data_do_feedback DATE,
    comentario TEXT
);

CREATE TABLE Rota (
    id_rota INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150),
    origem VARCHAR(255),
    destino VARCHAR(255)
);

CREATE TABLE Tipo_Deficiencia (
    id_tipo_deficiencia INT AUTO_INCREMENT PRIMARY KEY,
    descricao TEXT,
    nome VARCHAR(120)
);

-- Tabelas associativas dos relacionamentos muitos-para-muitos
CREATE TABLE Usuario_Pin (
    id_usuario INT NOT NULL,
    codigo_pin INT NOT NULL,
    PRIMARY KEY (id_usuario, codigo_pin),
    FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario),
    FOREIGN KEY (codigo_pin) REFERENCES Pin(codigo)
);

CREATE TABLE Pin_Comentario (
    codigo_pin INT NOT NULL,
    id_comentario INT NOT NULL,
    PRIMARY KEY (codigo_pin, id_comentario),
    FOREIGN KEY (codigo_pin) REFERENCES Pin(codigo),
    FOREIGN KEY (id_comentario) REFERENCES Comentario(id_comentario)
);

CREATE TABLE Pin_Imagem (
    codigo_pin INT NOT NULL,
    id_imagem INT NOT NULL,
    PRIMARY KEY (codigo_pin, id_imagem),
    FOREIGN KEY (codigo_pin) REFERENCES Pin(codigo),
    FOREIGN KEY (id_imagem) REFERENCES Imagem(id_imagem)
);

CREATE TABLE Usuario_Feedback (
    id_usuario INT NOT NULL,
    id_feedback INT NOT NULL,
    PRIMARY KEY (id_usuario, id_feedback),
    FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario),
    FOREIGN KEY (id_feedback) REFERENCES Feedback(id_feedback)
);

CREATE TABLE Usuario_Ocorrencia (
    id_usuario INT NOT NULL,
    id_ocorrencia INT NOT NULL,
    PRIMARY KEY (id_usuario, id_ocorrencia),
    FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario),
    FOREIGN KEY (id_ocorrencia) REFERENCES Ocorrencia(id_ocorrencia)
);

CREATE TABLE Ocorrencia_Local (
    id_ocorrencia INT NOT NULL,
    id_local INT NOT NULL,
    PRIMARY KEY (id_ocorrencia, id_local),
    FOREIGN KEY (id_ocorrencia) REFERENCES Ocorrencia(id_ocorrencia),
    FOREIGN KEY (id_local) REFERENCES Local(id_local)
);

CREATE TABLE Ocorrencia_Administrador (
    id_ocorrencia INT NOT NULL,
    adm_codigo INT NOT NULL,
    PRIMARY KEY (id_ocorrencia, adm_codigo),
    FOREIGN KEY (id_ocorrencia) REFERENCES Ocorrencia(id_ocorrencia),
    FOREIGN KEY (adm_codigo) REFERENCES Administrador(adm_codigo)
);

CREATE TABLE Local_Acessibilidade (
    id_local INT NOT NULL,
    id_acessibilidade INT NOT NULL,
    PRIMARY KEY (id_local, id_acessibilidade),
    FOREIGN KEY (id_local) REFERENCES Local(id_local),
    FOREIGN KEY (id_acessibilidade) REFERENCES Acessibilidade(id_acessibilidade)
);

CREATE TABLE Local_Rota (
    id_local INT NOT NULL,
    id_rota INT NOT NULL,
    PRIMARY KEY (id_local, id_rota),
    FOREIGN KEY (id_local) REFERENCES Local(id_local),
    FOREIGN KEY (id_rota) REFERENCES Rota(id_rota)
);

CREATE TABLE Feedback_Local (
    id_feedback INT NOT NULL,
    id_local INT NOT NULL,
    PRIMARY KEY (id_feedback, id_local),
    FOREIGN KEY (id_feedback) REFERENCES Feedback(id_feedback),
    FOREIGN KEY (id_local) REFERENCES Local(id_local)
);

CREATE TABLE Feedback_Rota (
    id_feedback INT NOT NULL,
    id_rota INT NOT NULL,
    PRIMARY KEY (id_feedback, id_rota),
    FOREIGN KEY (id_feedback) REFERENCES Feedback(id_feedback),
    FOREIGN KEY (id_rota) REFERENCES Rota(id_rota)
);

CREATE TABLE Rota_Tipo_Deficiencia (
    id_rota INT NOT NULL,
    id_tipo_deficiencia INT NOT NULL,
    PRIMARY KEY (id_rota, id_tipo_deficiencia),
    FOREIGN KEY (id_rota) REFERENCES Rota(id_rota),
    FOREIGN KEY (id_tipo_deficiencia) REFERENCES Tipo_Deficiencia(id_tipo_deficiencia)
);

CREATE TABLE Usuario_Tipo_Deficiencia (
    id_usuario INT NOT NULL,
    id_tipo_deficiencia INT NOT NULL,
    PRIMARY KEY (id_usuario, id_tipo_deficiencia),
    FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario),
    FOREIGN KEY (id_tipo_deficiencia) REFERENCES Tipo_Deficiencia(id_tipo_deficiencia)
);

-- =====================================================================
-- ESQUEMA DO BANCO DE DADOS (MySQL)
-- Como usar: abra o phpMyAdmin (vem no XAMPP), clique na aba "SQL",
-- cole este arquivo inteiro e clique em "Executar".
-- =====================================================================

-- Cria o banco de dados. utf8mb4 permite acentos e emojis sem problemas.
CREATE DATABASE IF NOT EXISTS supermercado
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Diz ao MySQL que as próximas tabelas serão criadas dentro desse banco.
USE supermercado;

-- ---------------------------------------------------------------------
-- TABELA supermercados: um registro para cada supermercado.
-- "osm_id" é o identificador do OpenStreetMap (de onde vêm os mercados
-- próximos). É UNIQUE para não cadastrarmos o mesmo mercado duas vezes.
-- ---------------------------------------------------------------------
CREATE TABLE supermercados (
  id         INT AUTO_INCREMENT PRIMARY KEY,   -- número gerado automaticamente
  osm_id     VARCHAR(40) UNIQUE,               -- ex.: "node/123456"
  nome       VARCHAR(150) NOT NULL,
  endereco   VARCHAR(255),
  latitude   DOUBLE,
  longitude  DOUBLE,
  criado_em  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- TABELA produtos: o produto em si (nome e marca), sem preço.
-- O preço fica em outra tabela porque o mesmo produto tem preços
-- diferentes em cada supermercado.
-- ---------------------------------------------------------------------
CREATE TABLE produtos (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nome           VARCHAR(150) NOT NULL,
  marca          VARCHAR(100),
  codigo_barras  VARCHAR(30) UNIQUE,           -- pode ser vazio (NULL)
  criado_em      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- TABELA precos: liga um produto a um supermercado com um valor.
-- Cada linha = "o produto X custava R$ Y no mercado Z nesta data".
-- Guardar a data permite, no futuro, ver o histórico de preços.
-- ---------------------------------------------------------------------
CREATE TABLE precos (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  produto_id       INT NOT NULL,
  supermercado_id  INT NOT NULL,
  valor            DECIMAL(10,2) NOT NULL,     -- 2 casas decimais
  visitante        VARCHAR(64),                -- quem cadastrou (código do navegador)
  criado_em        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  -- "FOREIGN KEY" garante que o produto e o mercado realmente existem.
  -- ON DELETE CASCADE: se apagar o produto/mercado, apaga os preços dele.
  FOREIGN KEY (produto_id)      REFERENCES produtos(id)       ON DELETE CASCADE,
  FOREIGN KEY (supermercado_id) REFERENCES supermercados(id)  ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- TABELA visitas: quais supermercados cada visitante já abriu.
-- Alimenta a aba "Visitados". A chave primária é composta: cada
-- visitante tem no máximo 1 linha por supermercado (só atualizamos a data).
-- ---------------------------------------------------------------------
CREATE TABLE visitas (
  visitante        VARCHAR(64) NOT NULL,
  supermercado_id  INT NOT NULL,
  visitado_em      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (visitante, supermercado_id),
  FOREIGN KEY (supermercado_id) REFERENCES supermercados(id) ON DELETE CASCADE
);

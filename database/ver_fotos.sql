-- OpenWay: como ver as fotos enviadas, direto no MySQL
--
-- IMPORTANTE: o MySQL NÃO guarda a imagem em si. Ele guarda só o NOME do arquivo
-- (coluna "foto" da tabela "feedbacks"). A imagem de verdade fica na pasta
-- storage/uploads/feedback/ do projeto.
--
-- Como usar:
--   phpMyAdmin: escolha o banco "openway" > aba "SQL" > cole este arquivo > "Executar"
--   ou no terminal: mysql -u root < database/ver_fotos.sql
--
-- Pode rodar quantas vezes quiser: não apaga nem duplica nada.

USE openway;

-- 1) Quantas fotos já chegaram?
SELECT COUNT(*) AS total_de_fotos
FROM feedbacks
WHERE foto IS NOT NULL;

-- 2) Tabela pronta para consultar quando quiser: "vw_fotos_enviadas".
--    (Isto é uma "visão": ela não copia os dados, só mostra os que já existem
--    em "feedbacks", sempre atualizados, e só das linhas que têm foto.)
CREATE OR REPLACE VIEW vw_fotos_enviadas AS
SELECT
    id                                      AS numero,
    rota_id                                 AS rota,
    nota,
    foto                                    AS nome_do_arquivo,
    CONCAT('storage/uploads/feedback/', foto) AS caminho_da_foto,
    comentario,
    created_at                              AS enviado_em
FROM feedbacks
WHERE foto IS NOT NULL;

-- 3) Ver as fotos (da mais nova para a mais antiga)
SELECT * FROM vw_fotos_enviadas ORDER BY numero DESC;

-- Outras consultas úteis (tire o "--" do começo da linha para usar):
-- Todos os feedbacks, com ou sem foto:
-- SELECT id, rota_id, nota, foto, comentario, created_at FROM feedbacks ORDER BY id DESC;
-- Só os feedbacks que NÃO têm foto:
-- SELECT id, rota_id, nota, comentario, created_at FROM feedbacks WHERE foto IS NULL;
-- A última foto que chegou:
-- SELECT * FROM vw_fotos_enviadas ORDER BY numero DESC LIMIT 1;

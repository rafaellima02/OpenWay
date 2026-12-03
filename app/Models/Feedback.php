<?php

class Feedback
{
    /**
     * Grava um feedback e devolve o id criado.
     *
     * @param array<string,mixed> $dados já validados por validarFeedback()
     */
    public static function criar(PDO $pdo, array $dados): int
    {
        $sql = 'INSERT INTO feedbacks (rota_id, nota, pontos_positivos, pontos_melhorar, comentario, foto)
                VALUES (:rota_id, :nota, :positivos, :melhorar, :comentario, :foto)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':rota_id'    => $dados['rota_id'],
            ':nota'       => $dados['nota'],
            ':positivos'  => json_encode($dados['positivos'], JSON_THROW_ON_ERROR),
            ':melhorar'   => json_encode($dados['melhorar'], JSON_THROW_ON_ERROR),
            ':comentario' => $dados['comentario'],
            ':foto'       => $dados['foto'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Lista os feedbacks mais novos primeiro (usada na tela "Fotos enviadas").
     *
     * @return array<int,array<string,mixed>>
     */
    public static function listar(PDO $pdo, bool $soComFoto = false, int $limite = 200): array
    {
        $sql = 'SELECT id, rota_id, nota, comentario, foto, created_at FROM feedbacks';

        if ($soComFoto) {
            $sql .= ' WHERE foto IS NOT NULL';
        }

        // $limite é um número inteiro (tipo int), então é seguro colocar direto no SQL
        $sql .= ' ORDER BY id DESC LIMIT ' . $limite;

        return $pdo->query($sql)->fetchAll();
    }

    /**
     * Busca um feedback pelo número (ou null se não existir).
     *
     * @return array<string,mixed>|null
     */
    public static function buscar(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT id, rota_id, nota, comentario, foto, created_at FROM feedbacks WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $linha = $stmt->fetch();

        return $linha === false ? null : $linha;
    }

    /**
     * Muda a nota, o comentário e a foto (nome do arquivo, ou null para ficar sem foto).
     */
    public static function atualizar(PDO $pdo, int $id, int $nota, ?string $comentario, ?string $foto): void
    {
        $sql = 'UPDATE feedbacks SET nota = :nota, comentario = :comentario, foto = :foto WHERE id = :id';

        $pdo->prepare($sql)->execute([
            ':nota'       => $nota,
            ':comentario' => $comentario,
            ':foto'       => $foto,
            ':id'         => $id,
        ]);
    }

    /**
     * Apaga o feedback inteiro e devolve o nome da foto que ele tinha (para apagar o arquivo).
     */
    public static function excluir(PDO $pdo, int $id): ?string
    {
        $stmt = $pdo->prepare('SELECT foto FROM feedbacks WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $foto = $stmt->fetchColumn();

        $pdo->prepare('DELETE FROM feedbacks WHERE id = :id')->execute([':id' => $id]);

        return is_string($foto) ? $foto : null;
    }

    /**
     * Tira a foto de um feedback no banco e devolve o nome do arquivo (ou null se não tinha foto).
     */
    public static function removerFoto(PDO $pdo, int $id): ?string
    {
        $stmt = $pdo->prepare('SELECT foto FROM feedbacks WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $foto = $stmt->fetchColumn();

        if (!is_string($foto)) {
            return null;
        }

        $pdo->prepare('UPDATE feedbacks SET foto = NULL WHERE id = :id')->execute([':id' => $id]);

        return $foto;
    }

    /**
     * Tira a foto de todos os feedbacks no banco.
     */
    public static function removerTodasFotos(PDO $pdo): void
    {
        $pdo->exec('UPDATE feedbacks SET foto = NULL WHERE foto IS NOT NULL');
    }
}

<?php
declare(strict_types=1);

class Local
{
    /**
     * Busca locais ativos pelo nome ou pelo bloco.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function buscar(PDO $pdo, string $termo, int $limite = 30): array
    {
        // Escapa os curingas do LIKE para o usuário não buscar com % ou _
        $termo  = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $termo);
        $contem = '%' . $termo . '%';
        $comeca = $termo . '%';

        $sql = 'SELECT id, nome, tipo, bloco, andar, descricao
                FROM locais
                WHERE ativo = 1 AND (nome LIKE :t1 OR bloco LIKE :t2)
                ORDER BY (nome LIKE :t3) DESC, nome ASC
                LIMIT ' . max(1, $limite);

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':t1' => $contem,
            ':t2' => $contem,
            ':t3' => $comeca,
        ]);

        return $stmt->fetchAll();
    }
}
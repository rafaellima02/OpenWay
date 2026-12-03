<?php
/**
 * Tela: Fotos enviadas (tabela para conferir, editar e apagar o que chegou).
 *
 * Variáveis recebidas do FeedbackController::lista():
 *   $feedbacks array   linhas da tabela feedbacks (id, rota_id, nota, comentario, foto, created_at)
 *   $soComFoto bool    true quando o filtro "só com foto" está ligado
 *   $csrf      string  token de segurança dos botões de apagar
 */
$comFoto = count(array_filter($feedbacks, static fn (array $f): bool => $f['foto'] !== null));
$urlLista = BASE_URL . '/index.php?pagina=feedback/lista';
?>
<section class="lista">
    <h1 class="lista__titulo">CONTROLE DE AVALIAÇÕES DE FEEDBACK</h1>

    <p class="lista__resumo">
        Mostrando <strong><?= count($feedbacks) ?></strong> feedback(s),
        sendo <strong><?= $comFoto ?></strong> com foto.
    </p>

    <p class="lista__filtro">
        <?php if ($soComFoto): ?>
            <a href="<?= e($urlLista) ?>">Mostrar todos os feedbacks</a>
        <?php else: ?>
            <a href="<?= e($urlLista . '&so_com_foto=1') ?>">Mostrar só os que têm foto</a>
        <?php endif; ?>
    </p>

<?php if ($comFoto > 0): ?>
    <form method="post" action="<?= e(BASE_URL . '/index.php?pagina=feedback/apagar-todas') ?>"
          onsubmit="return confirm('Apagar TODAS as fotos? Os comentários e notas continuam, mas as fotos somem para sempre.');">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button type="submit" class="lista__apagar">Apagar todas as fotos</button>
    </form>
<?php endif; ?>

<?php if ($feedbacks === []): ?>
    <p class="lista__vazio-geral">Ainda não chegou nenhum feedback.</p>
<?php else: ?>
    <div class="lista__rolagem">
        <table class="lista__tabela">
            <caption class="sr-only">Feedbacks recebidos, do mais novo para o mais antigo</caption>
            <thead>
                <tr>
                    <th scope="col">Nº</th>
                    <th scope="col">Foto</th>
                    <th scope="col">Nome do arquivo</th>
                    <th scope="col">Rota</th>
                    <th scope="col">Nota</th>
                    <th scope="col">Comentário</th>
                    <th scope="col">Enviado em</th>
                    <th scope="col">Ações</th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($feedbacks as $f): ?>
<?php
    $id = (int) $f['id'];
    $nota = (int) $f['nota'];
    $urlEditar = BASE_URL . '/index.php?pagina=feedback/editar&id=' . $id;
    $urlFoto = $f['foto'] !== null
        ? BASE_URL . '/index.php?pagina=feedback/foto&arquivo=' . rawurlencode($f['foto'])
        : null;
?>
                <tr>
                    <td><?= $id ?></td>
                    <td>
<?php if ($urlFoto !== null): ?>
                        <a href="<?= e($urlFoto) ?>" target="_blank" rel="noopener">
                            <img class="lista__miniatura" src="<?= e($urlFoto) ?>"
                                 alt="Foto enviada no feedback número <?= $id ?>" loading="lazy">
                        </a>
                        <form method="post" action="<?= e(BASE_URL . '/index.php?pagina=feedback/apagar') ?>"
                              onsubmit="return confirm('Apagar esta foto? Não dá para desfazer.');">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <button type="submit" class="lista__apagar">Apagar foto</button>
                        </form>
<?php else: ?>
                        <span class="lista__vazio">sem foto</span><br>
                        <a class="lista__link-acao" href="<?= e($urlEditar) ?>">Enviar foto</a>
<?php endif; ?>
                    </td>
                    <td class="lista__arquivo"><?= e($f['foto'] ?? '—') ?></td>
                    <td><?= (int) $f['rota_id'] ?></td>
                    <td>
                        <span aria-hidden="true"><?= str_repeat('★', $nota) . str_repeat('☆', max(0, 5 - $nota)) ?></span>
                        <span class="sr-only"><?= $nota ?> de 5</span>
                    </td>
                    <td class="lista__comentario"><?= e($f['comentario'] ?? '—') ?></td>
                    <td><?= e(date('d/m/Y H:i', strtotime((string) $f['created_at']))) ?></td>
                    <td class="lista__acoes">
                        <a class="lista__link-acao" href="<?= e($urlEditar) ?>">Editar</a>
                        <form method="post" action="<?= e(BASE_URL . '/index.php?pagina=feedback/excluir') ?>"
                              onsubmit="return confirm('Excluir o feedback inteiro (nota, comentário e foto)? Não dá para desfazer.');">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <button type="submit" class="lista__apagar">Excluir</button>
                        </form>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>

<?php
/**
 * Tela: Editar feedback (nota, comentário e foto).
 *
 * Variáveis recebidas do FeedbackController::telaEditar():
 *   $feedback array   o feedback (id, rota_id, nota, comentario, foto, created_at)
 *   $erros    array   mensagens de erro por campo (nota, comentario, foto)
 *   $csrf     string  token de segurança do formulário
 */
$id = (int) $feedback['id'];
$urlLista = BASE_URL . '/index.php?pagina=feedback/lista';
$urlFoto = $feedback['foto'] !== null
    ? BASE_URL . '/index.php?pagina=feedback/foto&arquivo=' . rawurlencode($feedback['foto'])
    : null;
?>
<section class="lista editar">
    <h1 class="lista__titulo">Editar feedback nº <?= $id ?></h1>

    <p class="lista__resumo">
        Rota <?= (int) $feedback['rota_id'] ?> &middot;
        enviado em <?= e(date('d/m/Y H:i', strtotime((string) $feedback['created_at']))) ?>
    </p>

    <form class="editar__form" method="post" enctype="multipart/form-data"
          action="<?= e(BASE_URL . '/index.php?pagina=feedback/atualizar') ?>">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= $id ?>">

        <fieldset class="editar__campo">
            <legend>Nota</legend>
<?php for ($n = 1; $n <= 5; $n++): ?>
            <label class="editar__opcao">
                <input type="radio" name="nota" value="<?= $n ?>" <?= (int) $feedback['nota'] === $n ? 'checked' : '' ?>>
                <?= $n ?> ★
            </label>
<?php endfor; ?>
<?php if (isset($erros['nota'])): ?>
            <p class="editar__erro" role="alert"><?= e($erros['nota']) ?></p>
<?php endif; ?>
        </fieldset>

        <div class="editar__campo">
            <label for="comentario">Comentário</label>
            <textarea id="comentario" name="comentario" rows="4" maxlength="<?= COMENTARIO_MAX ?>"><?= e($feedback['comentario'] ?? '') ?></textarea>
<?php if (isset($erros['comentario'])): ?>
            <p class="editar__erro" role="alert"><?= e($erros['comentario']) ?></p>
<?php endif; ?>
        </div>

        <fieldset class="editar__campo">
            <legend>Foto</legend>
<?php if ($urlFoto !== null): ?>
            <img class="lista__miniatura editar__foto" src="<?= e($urlFoto) ?>" alt="Foto atual deste feedback">
            <label class="editar__opcao">
                <input type="radio" name="acao_foto" value="manter" checked> Manter esta foto
            </label>
            <label class="editar__opcao">
                <input type="radio" name="acao_foto" value="remover"> Remover esta foto
            </label>
            <label for="foto">Ou envie uma foto nova (ela troca a atual):</label>
<?php else: ?>
            <p class="lista__vazio">Este feedback ainda não tem foto.</p>
            <label for="foto">Enviar uma foto (JPG, PNG ou WebP, até <?= FOTO_MAX_BYTES / 1024 / 1024 ?> MB):</label>
<?php endif; ?>
            <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
<?php if (isset($erros['foto'])): ?>
            <p class="editar__erro" role="alert"><?= e($erros['foto']) ?></p>
<?php endif; ?>
        </fieldset>

        <div class="editar__botoes">
            <button type="submit" class="lista__botao">Salvar</button>
            <a class="lista__link-acao" href="<?= e($urlLista) ?>">Cancelar</a>
        </div>
    </form>
</section>

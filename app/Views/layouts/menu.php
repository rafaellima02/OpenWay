<?php
$itensMenu = [
    'inicio'   => ['Início',   'casa'],
    'mapa'     => ['Mapa',     'mapa'],
    'trajetos' => ['Trajetos', 'trajeto'],
    'ajuda'    => ['Ajuda',    'ajuda'],
];
$paginaAtual = $paginaAtual ?? '';
?>
<nav class="menu" aria-label="Menu principal">
    <a class="menu-marca" href="<?= e(URL_INICIO) ?>">
        <span class="menu-marca-icone"><?= icone('pin') ?></span>
        <span>
            <strong><?= e(APP_NOME) ?></strong>
            <small>IFPE Igarassu</small>
        </span>
    </a>

    <ul class="menu-lista">
<?php foreach ($itensMenu as $chave => [$rotulo, $icone]): ?>
        <li>
            <a class="menu-link" href="<?= e(url($chave)) ?>"<?= $paginaAtual === $chave ? ' aria-current="page"' : '' ?>>
                <?= icone($icone) ?>
                <span><?= e($rotulo) ?></span>
            </a>
        </li>
<?php endforeach; ?>
    </ul>

    <a class="ini-btn ini-btn--contorno menu-extra" href="<?= e(url('reportar')) ?>">
        <?= icone('alerta') ?>
        <span>Avisar um problema</span>
    </a>

    <p class="menu-rodape">Informações orientativas. Sempre confira a data de verificação.</p>
</nav>
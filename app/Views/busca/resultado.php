<?php $total = count($resultados); ?>
<div class="ini">

    <header class="busca-topo">
        <h1 id="titulo" tabindex="-1">Buscar local</h1>

        <form class="ini-busca busca-form" data-recentes role="search" action="<?= BASE_URL ?>/index.php" method="get">
            <input type="hidden" name="pagina" value="buscar">
            <?= icone('busca') ?>
            <label class="sr-only" for="busca-q">Buscar bloco ou sala</label>
            <input id="busca-q" name="q" type="search" maxlength="60" autocomplete="off"
                   placeholder="Buscar bloco ou sala" value="<?= e($q) ?>">
            <button class="ini-btn ini-btn--primario ini-busca-btn" type="submit">Buscar</button>
        </form>
    </header>

<?php if ($q === ''): ?>
    <p class="busca-resumo" role="status">Digite o nome de um bloco ou sala para buscar.</p>

<?php elseif ($erro): ?>
    <p class="ini-aviso ini-aviso--urgente" role="alert">
        <?= icone('alerta') ?>
        <span><strong>Não foi possível buscar agora.</strong> Tente novamente em instantes.</span>
    </p>

<?php elseif ($total === 0): ?>
    <section class="ini-cartao" aria-labelledby="h-vazio">
        <h2 id="h-vazio">Nenhum local encontrado</h2>
        <p class="busca-resumo" role="status">Não encontramos nada para “<?= e($q) ?>”. Confira a escrita ou busque só pelo nome do bloco.</p>
        <a class="ini-btn ini-btn--contorno" href="<?= e(URL_INICIO) ?>">Voltar ao início</a>
    </section>

<?php else: ?>
    <p class="busca-resumo" role="status">
        <?= $total ?> <?= $total === 1 ? 'local encontrado' : 'locais encontrados' ?> para “<?= e($q) ?>”.
<?php if ($total >= 30): ?>
        Mostrando os 30 primeiros. Digite mais letras para refinar a busca.
<?php endif; ?>
    </p>

    <ul class="busca-lista">
<?php foreach ($resultados as $local): ?>
<?php
        $meta = array_filter([
            $local['tipo'] ?? '',
            !empty($local['bloco']) ? 'Bloco: ' . $local['bloco'] : '',
            !empty($local['andar']) ? 'Andar: ' . $local['andar'] : '',
        ]);
?>
        <li class="busca-item">
            <span class="busca-icone"><?= icone('pin') ?></span>
            <div class="busca-texto">
                <!-- TODO: quando a ficha do local (tela 4) existir, transformar o nome em link:
                     url('local', ['id' => $local['id']]) -->
                <h2 class="busca-nome"><?= e($local['nome']) ?></h2>
<?php if ($meta): ?>
                <p class="busca-meta"><?= e(implode(' · ', $meta)) ?></p>
<?php endif; ?>
<?php if (!empty($local['descricao'])): ?>
                <p class="busca-descricao"><?= e($local['descricao']) ?></p>
<?php endif; ?>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>

</div>
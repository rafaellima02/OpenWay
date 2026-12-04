<?php
declare(strict_types=1);

/**
 * Locais do campus: por enquanto, só a busca (tela 3).
 * A ficha do local (tela 4) entra aqui depois.
 */
class LocalController
{
    public function buscar(): void
    {
        $q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
        $q = trim(preg_replace('/\s+/u', ' ', $q) ?? '');
        $q = mb_substr($q, 0, 60);

        $resultados = [];
        $erro = false;

        if ($q !== '') {
            try {
                $resultados = Local::buscar(conectar(), $q);
            } catch (Throwable $e) {
                registrarErro($e);
                $erro = true;
            }
        }

        $tituloPagina = 'Buscar local';
        $layout = 'app';
        $paginaAtual = 'inicio';
        $css = ['inicio.css', 'busca.css'];
        $js = ['busca-recentes.js'];

        require BASE_PATH . '/app/Views/layouts/header.php';
        require BASE_PATH . '/app/Views/busca/resultado.php';
        require BASE_PATH . '/app/Views/layouts/footer.php';
    }
}
<?php
declare(strict_types=1);

/**
 * Tela inicial: "Do que você precisa agora?"
 */
class InicioController
{
    public function index(): void
    {
        $categorias = require BASE_PATH . '/config/categorias.php';

        $hora = (int) date('G');
        $saudacao = $hora < 12 ? 'Bom dia!' : ($hora < 18 ? 'Boa tarde!' : 'Boa noite!');

        // TODO: trocar pelas consultas ao banco quando as tabelas existirem.
        // Avisos: ['titulo' => '', 'texto' => '', 'nivel' => 'informativo|urgente']
        $avisos = [];
        // Atividade: ['icone' => 'alerta', 'texto' => '', 'quando' => '']
        $atividades = [];

        $tituloPagina = 'Início';
        $layout = 'app';
        $paginaAtual = 'inicio';
        $css = ['inicio.css'];
        $js = ['busca-recentes.js'];

        require BASE_PATH . '/app/Views/layouts/header.php';
        require BASE_PATH . '/app/Views/inicio/inicio.php';
        require BASE_PATH . '/app/Views/layouts/footer.php';
    }
}
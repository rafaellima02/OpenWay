<?php

class FeedbackController
{
    /** Pontos que o usuário pode marcar nas etapas 2 e 3 (chave => texto exibido). */
    public const PONTOS = [
        'rampa'      => 'Rampa de acesso',
        'calcada'    => 'Calçada boa',
        'sinalizacao' => 'Sinalização',
        'transporte' => 'Transporte público',
        'banheiro'   => 'Banheiro acessível',
        'elevador'   => 'Elevador',
        'piso_tatil' => 'Piso tátil',
        'outro'      => 'Outro',
    ];

    /**
     * Mostra a tela de avaliação (etapas 1 a 6).
     */
    public function cadastro(): void
    {
        // TODO: quando existir a tela do mapa, receber origem e destino reais da rota.
        $rotaId = filter_input(INPUT_GET, 'rota_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $rota = ['id' => $rotaId, 'origem' => 'Centro', 'destino' => 'Museu de Arte'];

        $pontos = self::PONTOS;
        $csrf = gerarCsrf();

        $tituloPagina = 'Avaliar rota';
        $css = ['feedback.css'];
        $js = ['feedback.js'];

        require BASE_PATH . '/app/Views/layouts/header.php';
        require BASE_PATH . '/app/Views/feedback/cadastro.php';
        require BASE_PATH . '/app/Views/layouts/footer.php';
    }

    /**
     * Recebe o formulário (POST), valida, grava e responde em JSON.
     */
    public function salvar(): never
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(405, ['ok' => false, 'erro' => 'Método não permitido.']);
        }

        // Se o envio passar do limite total do PHP (post_max_size), o PHP joga fora TUDO,
        // inclusive o token csrf. Sem este aviso, a pessoa veria "sessão expirou" sem entender.
        if ($_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $limiteMb = FOTO_MAX_BYTES / 1024 / 1024;
            $this->json(413, ['ok' => false, 'erros' => ['foto' => "A foto é grande demais. Escolha uma imagem de até {$limiteMb} MB."]]);
        }

        if (!validarCsrf((string) ($_POST['csrf'] ?? ''))) {
            $this->json(419, ['ok' => false, 'erro' => 'Sua sessão expirou. Recarregue a página e tente de novo.']);
        }

        $foto = isset($_FILES['foto']) && is_array($_FILES['foto']) ? $_FILES['foto'] : null;

        [$dados, $erros] = validarFeedback($_POST, $foto, array_keys(self::PONTOS));

        if ($erros !== []) {
            $this->json(422, ['ok' => false, 'erros' => $erros]);
        }

        $nomeFoto = null;

        try {
            $nomeFoto = $this->guardarFoto($foto);
            $dados['foto'] = $nomeFoto;
            $id = Feedback::criar(conectar(), $dados);
        } catch (Throwable $erro) {
            // A foto já pode ter sido guardada na pasta; apaga para não sobrar arquivo sem registro no banco
            if ($nomeFoto !== null) {
                @unlink(BASE_PATH . '/storage/uploads/feedback/' . $nomeFoto);
            }

            registrarErro($erro);
            $this->json(500, ['ok' => false, 'erro' => 'Não foi possível enviar agora. Tente novamente em instantes.']);
        }

        $this->json(201, ['ok' => true, 'id' => $id]);
    }

    /**
     * Tabela com os feedbacks e as fotos enviadas (para quem desenvolve conferir).
     * Endereço: index.php?pagina=feedback/lista   (só mostra fotos: &so_com_foto=1)
     */
    public function lista(): void
    {
        $this->somenteNesteComputador();

        $soComFoto = ($_GET['so_com_foto'] ?? '') === '1';

        try {
            $feedbacks = Feedback::listar(conectar(), $soComFoto);
        } catch (Throwable $erro) {
            registrarErro($erro);
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo "Não consegui ler o banco de dados.\n"
               . "Confira se o MySQL está ligado e se o arquivo database/schema.sql foi importado.\n"
               . "O detalhe técnico ficou em storage/logs/erro.log.";
            exit;
        }

        $csrf = gerarCsrf();
        $tituloPagina = 'Fotos enviadas';
        $css = ['lista.css'];

        require BASE_PATH . '/app/Views/layouts/header.php';
        require BASE_PATH . '/app/Views/feedback/lista.php';
        require BASE_PATH . '/app/Views/layouts/footer.php';
    }

    /**
     * Apaga a foto de um feedback (arquivo + nome no banco). O feedback continua existindo.
     */
    public function apagarFoto(): never
    {
        $this->somenteNesteComputador();

        $this->exigirPostComCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id) {
            try {
                $nome = Feedback::removerFoto(conectar(), $id);

                if ($nome !== null) {
                    $this->apagarArquivoFoto($nome);
                }
            } catch (Throwable $erro) {
                registrarErro($erro);
            }
        }

        $this->voltarParaLista();
    }

    public function apagarTodasFotos(): never
    {
        $this->somenteNesteComputador();

        $this->exigirPostComCsrf();

        try {
            Feedback::removerTodasFotos(conectar());

            foreach (glob(BASE_PATH . '/storage/uploads/feedback/*') ?: [] as $arquivo) {
                $this->apagarArquivoFoto(basename($arquivo));
            }
        } catch (Throwable $erro) {
            registrarErro($erro);
        }

        $this->voltarParaLista();
    }

    /**
     * Tela para editar um feedback: nota, comentário e foto.
     * Endereço: index.php?pagina=feedback/editar&id=NUMERO
     */
    public function editar(): void
    {
        $this->somenteNesteComputador();

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $feedback = $id ? $this->buscarFeedback($id) : null;

        if ($feedback === null) {
            $this->naoEncontrado('Feedback não encontrado.');
        }

        $this->telaEditar($feedback, []);
    }

    /**
     * Recebe a edição (POST). Se algo estiver errado, mostra a tela de novo com o aviso.
     */
    public function atualizar(): void
    {
        $this->somenteNesteComputador();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $limiteMb = FOTO_MAX_BYTES / 1024 / 1024;
            http_response_code(413);
            exit("A foto é grande demais. Volte e escolha uma imagem de até {$limiteMb} MB.");
        }

        $this->exigirPostComCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $feedback = $id ? $this->buscarFeedback($id) : null;

        if ($feedback === null) {
            $this->naoEncontrado('Feedback não encontrado.');
        }

        $nota = filter_var($_POST['nota'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $comentario = str_replace("\r\n", "\n", trim((string) ($_POST['comentario'] ?? '')));
        $foto = isset($_FILES['foto']) && is_array($_FILES['foto']) ? $_FILES['foto'] : null;

        $erros = [];

        if ($nota === false) {
            $erros['nota'] = 'Escolha uma nota de 1 a 5.';
        }

        if (mb_strlen($comentario) > COMENTARIO_MAX) {
            $erros['comentario'] = 'O comentário pode ter no máximo ' . COMENTARIO_MAX . ' caracteres.';
        }

        $erroFoto = validarFoto($foto);
        if ($erroFoto !== null) {
            $erros['foto'] = $erroFoto;
        }

        if ($erros !== []) {
            $feedback['nota'] = $nota !== false ? $nota : $feedback['nota'];
            $feedback['comentario'] = $comentario;
            $this->telaEditar($feedback, $erros);
            return;
        }

        $fotoAntiga = $feedback['foto'];
        $fotoNova = $fotoAntiga;
        $nomeGuardado = null;
        $enviouFoto = $foto !== null && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        try {
            if ($enviouFoto) {
                $nomeGuardado = $this->guardarFoto($foto);
                $fotoNova = $nomeGuardado;
            } elseif (($_POST['acao_foto'] ?? '') === 'remover') {
                $fotoNova = null;
            }

            Feedback::atualizar(conectar(), $id, $nota, $comentario !== '' ? $comentario : null, $fotoNova);
        } catch (Throwable $erro) {
            if ($nomeGuardado !== null) {
                $this->apagarArquivoFoto($nomeGuardado);
            }

            registrarErro($erro);
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            exit('Não foi possível salvar agora. Veja storage/logs/erro.log.');
        }

        if ($fotoAntiga !== null && $fotoAntiga !== $fotoNova) {
            $this->apagarArquivoFoto($fotoAntiga);
        }

        $this->voltarParaLista();
    }

    /**
     * Apaga o feedback inteiro (nota, comentário e foto).
     */
    public function excluir(): never
    {
        $this->somenteNesteComputador();
        $this->exigirPostComCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id) {
            try {
                $nome = Feedback::excluir(conectar(), $id);

                if ($nome !== null) {
                    $this->apagarArquivoFoto($nome);
                }
            } catch (Throwable $erro) {
                registrarErro($erro);
            }
        }

        $this->voltarParaLista();
    }

    /**
     * Entrega uma foto guardada em storage/uploads/feedback.
     * A pasta storage fica fora da parte pública do site, então o navegador
     * não consegue abrir as fotos direto: elas passam por aqui.
     * Endereço: index.php?pagina=feedback/foto&arquivo=NOME_DA_FOTO
     */
    public function foto(): never
    {
        $this->somenteNesteComputador();

        $nome = is_string($_GET['arquivo'] ?? null) ? $_GET['arquivo'] : '';

        // Só aceita o formato exato que o sistema cria (32 letras/números + .jpg/.png/.webp)
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $nome, $partes)) {
            $this->naoEncontrado();
        }

        $caminho = BASE_PATH . '/storage/uploads/feedback/' . $nome;
        if (!is_file($caminho)) {
            $this->naoEncontrado();
        }

        $tipo = array_search($partes[1], TIPOS_FOTO, true);

        header('Content-Type: ' . $tipo);
        header('Content-Length: ' . filesize($caminho));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($caminho);
        exit;
    }

    /**
     * Move a foto (já validada) para storage/uploads/feedback com um nome aleatório.
     *
     * @param array<string,mixed>|null $arquivo
     */
    private function guardarFoto(?array $arquivo): ?string
    {
        if ($arquivo === null || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $info = getimagesize($arquivo['tmp_name']);
        $extensao = TIPOS_FOTO[$info['mime']];

        $pasta = BASE_PATH . '/storage/uploads/feedback';
        if (!is_dir($pasta) && !mkdir($pasta, 0775, true) && !is_dir($pasta)) {
            throw new RuntimeException('Não foi possível criar a pasta de fotos.');
        }

        $nome = bin2hex(random_bytes(16)) . '.' . $extensao;

        if (!move_uploaded_file($arquivo['tmp_name'], $pasta . '/' . $nome)) {
            throw new RuntimeException('Não foi possível salvar a foto enviada.');
        }

        return $nome;
    }

    /**
     * Ainda não existe login. Por isso a lista e as fotos só abrem no computador
     * onde o site está rodando (localhost). Quem vem de fora recebe "proibido".
     */
    private function somenteNesteComputador(): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Esta página só abre no computador onde o site está rodando.';
            exit;
        }
    }

    private function naoEncontrado(string $mensagem = 'Foto não encontrada.'): never
    {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo $mensagem;
        exit;
    }

    private function exigirPostComCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf((string) ($_POST['csrf'] ?? ''))) {
            http_response_code(400);
            exit('Pedido inválido. Volte e tente de novo.');
        }
    }

    private function voltarParaLista(): never
    {
        header('Location: ' . BASE_URL . '/index.php?pagina=feedback/lista');
        exit;
    }

    /**
     * Só apaga arquivos com o nome exato que o sistema cria (32 letras/números + .jpg/.png/.webp).
     */
    private function apagarArquivoFoto(string $nome): void
    {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $nome)) {
            @unlink(BASE_PATH . '/storage/uploads/feedback/' . $nome);
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    private function buscarFeedback(int $id): ?array
    {
        try {
            return Feedback::buscar(conectar(), $id);
        } catch (Throwable $erro) {
            registrarErro($erro);
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            exit('Não consegui ler o banco de dados. Veja storage/logs/erro.log.');
        }
    }

    /**
     * @param array<string,mixed>  $feedback
     * @param array<string,string> $erros
     */
    private function telaEditar(array $feedback, array $erros): void
    {
        $csrf = gerarCsrf();
        $tituloPagina = 'Editar feedback';
        $css = ['lista.css'];

        require BASE_PATH . '/app/Views/layouts/header.php';
        require BASE_PATH . '/app/Views/feedback/editar.php';
        require BASE_PATH . '/app/Views/layouts/footer.php';
    }

    /**
     * @param array<string,mixed> $corpo
     */
    private function json(int $status, array $corpo): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($corpo, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

# Decisões técnicas

## Tela "Cadastro do feedback" (issue #2)

- **Uma única página com 6 etapas.** As etapas 1 a 4 ficam dentro de um `<form>` e a navegação (Próximo/Voltar) é feita em JavaScript; o envio acontece só na etapa 4, via `fetch` para `index.php?pagina=feedback/salvar`, que responde em JSON.
- **Etapas 5 e 6** são mostradas depois do envio com sucesso. A etapa 5 avança sozinha para a 6 após alguns segundos (`TEMPO_AGRADECIMENTO` em `feedback.js`).
- **Acessibilidade:** campos são `radio`/`checkbox` reais (funcionam com teclado e leitor de tela), foco vai para o título a cada etapa, barra de progresso com `role="progressbar"` e animações respeitam `prefers-reduced-motion`.
- **Banco:** tabela `feedbacks` (veja `database/schema.sql`). Os pontos marcados são guardados como JSON.
- **Foto:** opcional, JPG/PNG/WebP até 2 MB, salva em `storage/uploads/feedback/` (fora da pasta pública) com nome aleatório.
- **Segurança:** token CSRF na sessão, PDO com prepared statements, whitelist dos pontos permitidos e validação no servidor.
- **Pendências:** `URL_INICIO` e `URL_MAPA` em `config/config.php` ainda estão como `#` e a rota exibida (Centro → Museu de Arte) é fixa no `FeedbackController`; trocar quando as telas de início e de mapa existirem.

## Conferir as fotos enviadas (tabela em PHP e em MySQL)

- **Onde a foto fica:** a imagem vai para `storage/uploads/feedback/` e o MySQL guarda só o **nome** do arquivo na coluna `foto` da tabela `feedbacks`. Não existe uma tabela separada de fotos.
- **Jeito 1, MySQL:** `database/ver_fotos.sql` conta as fotos, cria a visão `vw_fotos_enviadas` (só os feedbacks que têm foto) e lista tudo. Pode ser rodado várias vezes.
- **Jeito 2, PHP:** `index.php?pagina=feedback/lista` mostra uma tabela com miniaturas (`?pagina=feedback/lista&so_com_foto=1` mostra só quem tem foto). As fotos são entregues por `index.php?pagina=feedback/foto&arquivo=NOME`, porque `storage/` fica fora da pasta pública.
- **Segurança:** como ainda não existe login, essas duas telas só abrem no próprio computador (localhost) e a tela de foto só aceita o formato exato de nome que o sistema cria (32 letras/números + `.jpg`, `.png` ou `.webp`). **Antes de publicar o site na internet, trocar essa trava por um login.**
- **Correções no envio:** (1) se a foto passar do limite total do PHP (`post_max_size`), a pessoa agora vê "foto grande demais" em vez de "sessão expirou"; (2) se o banco falhar depois de a foto ser guardada, a foto é apagada para não sobrar arquivo solto.

## Editar, excluir e enviar foto pela lista

- **Editar:** `index.php?pagina=feedback/editar&id=N` abre um formulário com nota, comentário e foto. Dá para manter a foto, remover ou trocar por outra. Se a foto for trocada ou removida, o arquivo antigo é apagado da pasta. Os "pontos positivos" e "pontos a melhorar" não são editados aqui.
- **Enviar foto:** nos feedbacks que não têm foto, a lista mostra o link "Enviar foto", que leva para a mesma tela de editar. Cada feedback guarda no máximo 1 foto (coluna `foto`).
- **Excluir:** o botão "Excluir" da lista apaga o feedback inteiro (nota, comentário e foto). "Apagar foto" apaga só a foto, e "Apagar todas as fotos" apaga as fotos de todos os feedbacks.
- **Segurança:** todas essas telas só abrem no localhost, e as ações de apagar, editar e excluir exigem token (csrf) e método POST.

## Ideia para depois: seção de comentários (ainda não feita)

- Hoje o comentário é um campo de texto do feedback, com no máximo 1 foto por feedback.
- Para ter uma seção de comentários de verdade, o caminho provável é criar uma tabela `comentarios` (ligada ao feedback) e, se cada comentário puder ter fotos, uma tabela `comentario_fotos`. Nada disso foi criado: o banco continua só com a tabela `feedbacks`.

# Changelog

## 1.2.4 — 2026-12-19

- Marca: "iddigital.pt" todo a negrito, no portal, na página de entrada e na página pública.

## 1.2.3 — 2026-12-19

- Marca em minúsculas, "iddigital" a negrito seguido de ".pt" (iddigital.pt), no portal, na página de entrada e na página pública.

## 1.2.2 — 2026-12-19

- Página de entrada: uma só imagem de fundo, ligada ao tema (equipamento de rede com cabos), sem pessoas.

## 1.2.1 — 2026-12-19

- Página de entrada: imagens de fundo no lado esquerdo, em rotação suave (8 s), com uma camada escura que mantém o texto legível. Sem rotação para quem tem a redução de movimento ativa.
- Imagens próprias em `assets/entrar-local/`, que as atualizações não apagam.

## 1.2.0 — 2026-12-19

- Novo design do portal do técnico: navegação lateral, tipografia Instrument Sans (alojada no próprio servidor), estados claros para computadores ligados e em sessão.
- Sessões em curso em destaque, com cronómetro grande, notas e ações agrupadas.
- Histórico com resumo de sessões e tempo total; filtros mais simples.
- Clientes com formulário ao lado da lista e contactos agrupados.
- Página de entrada redesenhada.
- Página pública redesenhada: menu sobre o topo, exemplo do pedido de autorização que o cliente vê, passos e garantias de controlo.
- Portal e página pública adaptados a telemóvel.

## 1.1.0 — 2026-12-19

- Publicação no GitHub (naoavr/assistencia-iddigital.pt).
- Atualizador `suporte-atualizar`: instala/atualiza o portal a partir das tags `vX.Y.Z`, com cópia de segurança, sem tocar em `config.local.php` nem em `dados/`; permite voltar a uma versão anterior (`--versao`).
- Verificação diária (timer systemd) e aviso no portal quando há versão nova.
- Credenciais passam para `inc/config.local.php` (fora do repositório); `inc/config.php` só tem valores por omissão.
- Versão em `inc/versao.php`.

## 1.0.1 — 2026-12-19

- Página pública: os cartões dos passos já não esticam até ao fundo do ecrã.

## 1.0.0 — 2026-12-19

- MeshCentral atrás de nginx (`tlsOffload`, 127.0.0.1:4430), certificados por certbot.
- Marca IDDigital no MeshCentral, no agente e no MeshCentral Assistant.
- Gravação das sessões ativa.
- Portal do técnico (PHP + SQLite, servido a partir da raiz):
  - Ligados agora: PCs com o IDDigital Suporte aberto, com atualização automática; associação a cliente (existente ou novo); botão Ligar que abre o ambiente de trabalho remoto no MeshCentral.
  - Sessões em curso: tempo decorrido, notas da intervenção, terminar.
  - Histórico com filtros (cliente, datas, texto), tempo total e exportação CSV.
  - Clientes: criar, editar, pesquisar, apagar (só sem sessões).
  - Memória PC → cliente para pré-selecionar o cliente na ligação seguinte.
  - Login único com bloqueio após 5 tentativas em 15 min, CSRF, cookies seguros.
- Página pública `iddigital.pt/suporte/` para descarregar o executável.

# Cobriva — Diretrizes do projeto para agentes de IA

> Diretriz customizada do Laravel Boost. Fica em `.ai/guidelines/cobriva.md` no repositório, e o `php artisan boost:update` a inclui nos arquivos gerados (`AGENTS.md`, `CLAUDE.md` etc.).

## Contexto

O Cobriva é uma aplicação pessoal, de usuário único, que envia cobranças em horários agendados por WhatsApp (Cloud API oficial da Meta) ou e-mail. Cada mensagem leva um botão "Acessar cobrança" para uma página pública com QR code e Pix Copia e Cola estático.

## Documentos de referência (ordem de precedência)

1. `docs/project.md`: escopo, regras de negócio (RN01–RN21) e critérios de aceite.
2. `docs/architecture.md`: módulos, modelo de dados, fluxos e decisões D1–D11.
3. `docs/implementation-plan.md`: entregas e critérios de pronto.
4. `docs/styleguide.md`: fundamentos visuais (cores, tipografia, espaçamento).

O `docs/idea.md` é apenas registro histórico e **não** é normativo.

## Regras de trabalho

- Trabalhe em **uma entrega por vez**, dentro do escopo descrito no plano. Não antecipe funcionalidades.
- Se encontrar ambiguidade ou conflito entre documentos, **pare e pergunte**. Não decida sozinho.
- Não adicione dependências sem justificar.
- Não altere migrations de entregas concluídas. Crie novas.
- Ao terminar, confira a definição de pronto do plano.
- Use as ferramentas do MCP do Laravel Boost (busca de documentação conforme as versões instaladas, inspeção do banco, logs) antes de supor como algo funciona.
- Não edite o bloco `<laravel-boost-guidelines>` dos arquivos gerados. Mudanças de diretriz vão em `.ai/guidelines/`, seguidas de `php artisan boost:update`.
- As diretrizes do projeto prevalecem sobre as genéricas do Boost em caso de conflito.
- Para qualquer componente do PrimeVue, consulte o **MCP do PrimeVue** (`@primevue/mcp`) antes de escrever o código: use `get_component` e `get_example` para a API e os exemplos, e `validate_usage` para conferir o uso. Não confie em memória sobre props, slots e eventos.

## Stack

- Laravel, Inertia.js, Vue e PrimeVue (tema derivado dos tokens do styleguide).
- O **PrimeVue é a única biblioteca de componentes de UI**. Não instale nem use shadcn-vue (ou outra biblioteca de componentes). Se encontrar resquícios dele, remova-os.
- **Sem Tailwind.** Os estilos vêm do tema do PrimeVue (preset com os tokens do styleguide) e de CSS próprio usando variáveis CSS desses tokens. Não use classes utilitárias do Tailwind nem reinstale o pacote.
- **Ícones:** apenas `@primeicons/vue` (componentes Vue em SVG), importados individualmente. Não use outras bibliotecas de ícones, como as do starter kit. Ícones sem texto visível precisam de rótulo acessível.
- **PrimeVue 5 sob a Community License.** A chave de licença vem de variável de ambiente e nunca vai para o repositório.
- Postgres em todos os ambientes (local e testes incluídos). Neon em produção.
- Autenticação do starter kit, reduzida a login, logout, troca de senha e autenticação em dois fatores. Sem cadastro público nem recuperação de senha por e-mail.
- Fila com driver `database`. Agendador do Laravel.
- **Wayfinder** para rotas tipadas no frontend. Não escreva URLs à mão nos componentes Vue.
- **npm** como gerenciador de pacotes JavaScript.
- Traduções pt-BR via `lucascudo/laravel-pt-br-localization`. Textos novos de interface usam as funções de tradução do Laravel, não strings soltas no backend.
- Pest para testes.

## Convenções

- **Dinheiro:** inteiro em centavos. Nunca `float`.
- **Formatação para o usuário:** valores como `R$ 1.234,56` e datas como `dd/mm/aaaa`, inclusive nas variáveis do template do WhatsApp, no e-mail e na página pública.
- **Datas:** armazenadas em UTC e exibidas em America/Sao_Paulo.
- **Telefones:** E.164. Ao comparar números brasileiros, use o utilitário que trata o nono dígito.
- **Textos de interface:** português do Brasil.
- **Idioma do código:** inglês para tudo (classes, métodos, variáveis, tabelas, colunas, rotas, nomes de casos de enums, testes e commits). **Exceção: os valores dos estados são em português**, conforme o `docs/architecture.md`. Exemplo: `case Pending = 'pendente';`, `case UnderReview = 'em_analise';`.
- **WhatsApp:** sempre via a interface `WhatsAppGateway`. Nos testes, use o gateway _fake_ ou `Http::fake`. Nunca chame a Meta de verdade em testes.
- **E-mail:** Mailable do Laravel com view Blade fixa. Nos testes, use `Mail::fake`. O canal de envio de cada cobrança está em `channel` (`whatsapp` ou `email`).
- **Página pública** (`/c/{token}`): é, com a política de privacidade (`/privacy`), a única tela fora do login. Nunca exponha telefone, e-mail ou outros dados do contato nela, e mantenha `noindex` e o limite de acessos.
- **Segredos:** apenas em variáveis de ambiente. Nunca em código, seeders ou logs.

## Comandos

O site local é servido pelo Herd em `http://cobriva.test`. No Windows, use o PHP do Herd (`herd php ...`) se o `php` do PATH for de outra versão.

- **Banco local (Postgres 17 via Docker):** `docker compose up -d`. Cria os bancos `cobriva` (desenvolvimento) e `cobriva_test` (testes).
- **Instalação:** `composer install`, `cp .env.example .env`, `php artisan key:generate`, `php artisan migrate`, `npm install`.
- **Desenvolvimento (Vite e demais processos):** `composer run dev`.
- **Build do frontend:** `npm run build`.
- **Testes:** `php artisan test --compact` (Pest, contra o banco `cobriva_test`).
- **Qualidade:** `vendor/bin/pint --dirty --format agent`, `composer types:check` (PHPStan), `npm run check` (lint e formatação) e `npm run types:check`.
- **Rotas tipadas (Wayfinder):** `php artisan wayfinder:generate --with-form` (o Vite também gera automaticamente).
- **Usuário único:**
    - `php artisan user:create` cria o usuário (recusa se já existir um);
    - `php artisan user:reset-password` redefine a senha;
    - `php artisan user:disable-two-factor` desativa o 2FA (recuperação de acesso).
- **Agendador:** `php artisan schedule:work` localmente. O `charges:send-due` roda de hora em hora, das 09h às 18h no fuso de SP (cron `0 9-18 * * *`), enfileira as cobranças vencidas e registra a execução no log.
- **Fila:** `php artisan queue:work` processa os envios (o `composer run dev` já o inicia). Em produção, o worker é um processo de fundo no cluster do app e só roda com o ambiente acordado (D10).

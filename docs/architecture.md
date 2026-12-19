# Cobriva — Arquitetura

> Versão 1.8 · 16/12/2026 · Status: **aprovada**
> Baseado em `docs/project.md` v1.11. Os pontos marcados com **[D#]** estão detalhados na seção 10, com prós e contras.

## 1. Visão geral

O sistema é um **monolito Laravel** com frontend em **Inertia.js + Vue + PrimeVue**, banco **Postgres** e hospedagem no **Laravel Cloud**. As integrações externas são a **WhatsApp Cloud API** (Meta) e um **provedor de e-mail transacional**. O Pix e o QR code são gerados localmente, sem integração, e cada cobrança tem uma **página pública** acessada pelo contato.

```mermaid
flowchart LR
    U[Usuário] -->|navegador| APP[Laravel + Inertia/Vue]
    APP --> DB[(Postgres)]
    SCH[Agendador] -->|a cada hora| CMD[Comando de envio]
    CMD --> Q[Fila]
    Q --> JOB[Job de envio]
    JOB -->|Graph API| META[WhatsApp Cloud API]
    META -->|webhooks| WH[Endpoint de webhook]
    WH --> Q
    APP -->|submissão de template| META
    JOB -->|e-mail| MAIL[Provedor de e-mail]
    CT[Contato] -->|botão Acessar cobrança| PUB[Página pública /c/token]
    PUB --> APP
```

## 2. Módulos

Organização por domínio dentro do Laravel, sem pacotes separados:

| Módulo           | Responsabilidade                                                                                                        |
| ---------------- | ----------------------------------------------------------------------------------------------------------------------- |
| **Auth**         | Login do único usuário, troca de senha e autenticação em dois fatores. Sem cadastro público nem recuperação por e-mail. |
| **Settings**     | Dados do recebedor Pix e horários de envio.                                                                             |
| **Contacts**     | CRUD de contatos e normalização de telefone.                                                                            |
| **Charges**      | Cobranças, estado financeiro, agendamento e ações.                                                                      |
| **Pix**          | Geração do payload BR Code estático (Copia e Cola) e do QR code em SVG.                                                 |
| **PublicCharge** | Página pública da cobrança (`/c/{token}`), fora da autenticação.                                                        |
| **Templates**    | Criação, versão, submissão à Meta, status e template ativo.                                                             |
| **Messaging**    | Cliente da Cloud API (com log das requisições), envio de e-mail (Mailable), jobs de envio e registro das tentativas.    |
| **Webhooks**     | Verificação, validação de assinatura, registro e despacho dos eventos.                                                  |
| **Inbox**        | Mensagens recebidas, associação a contatos e marcação de leitura.                                                       |

O cliente da Cloud API fica atrás de uma **interface** (por exemplo, `WhatsAppGateway`), com uma implementação real e uma _fake_ para testes e desenvolvimento.

O job de envio escolhe o "carteiro" pelo canal da cobrança: WhatsApp via `WhatsAppGateway`, e e-mail via um Mailable do Laravel com view Blade fixa (nos testes, `Mail::fake`).

## 3. Modelo de dados

Valores monetários em **centavos (inteiro)**. Datas e horas armazenadas em **UTC** e exibidas em America/Sao_Paulo **[D1]**.

### `users`

Tabela padrão do Laravel. Um único registro, criado por comando Artisan ou seeder.

### `settings`

Registro único **[D2]**.

| Campo               | Tipo   | Observação                                                          |
| ------------------- | ------ | ------------------------------------------------------------------- |
| `pix_key_type`      | enum   | `cpf`, `cnpj`, `email`, `phone` ou `random`                         |
| `pix_key`           | string | Chave Pix do recebedor, até 77 caracteres, normalizada pelo tipo    |
| `pix_receiver_name` | string | Até 25 caracteres (limite do BR Code)                               |
| `pix_receiver_city` | string | Até 15 caracteres (limite do BR Code)                               |
| `send_slots`        | json   | Ex.: `["09:00","12:00","15:00","18:00"]`, todos entre 09:00 e 18:00 |

As credenciais da Meta (token, `phone_number_id`, `waba_id`, `app_secret`, `verify_token`) ficam em **variáveis de ambiente**, não no banco **[D3]**. O mesmo vale para a chave de licença do PrimeVue, as credenciais do provedor de e-mail e o endereço de _Reply-To_.

Variáveis do gateway WhatsApp (chave `whatsapp` em `config/services.php`):

| Variável                       | Uso                                                                  |
| ------------------------------ | -------------------------------------------------------------------- |
| `WHATSAPP_DRIVER`              | `fake` (padrão, local e testes) ou `cloud` (Cloud API, produção)     |
| `WHATSAPP_GRAPH_VERSION`       | Versão fixada da Graph API (padrão `v27.0`)                          |
| `WHATSAPP_ACCESS_TOKEN`        | Token de acesso                                                      |
| `WHATSAPP_PHONE_NUMBER_ID`     | `phone_number_id` do número dedicado                                 |
| `WHATSAPP_BUSINESS_ACCOUNT_ID` | `waba_id`, usado na submissão de templates                           |
| `WHATSAPP_APP_SECRET`          | `app_secret`, valida a assinatura `X-Hub-Signature-256` dos webhooks |
| `WHATSAPP_VERIFY_TOKEN`        | `verify_token`, responde à verificação do webhook pela Meta          |

O _Reply-To_ do e-mail de cobrança vem de `MAIL_REPLY_TO_ADDRESS` e `MAIL_REPLY_TO_NAME` (chave `charge_reply_to` em `config/mail.php`). Sem endereço, o e-mail sai sem _Reply-To_.

### `contacts`

| Campo        | Tipo         | Observação                                                                                                                 |
| ------------ | ------------ | -------------------------------------------------------------------------------------------------------------------------- |
| `name`       | string       |                                                                                                                            |
| `phone`      | string       | Formato E.164 (`+5511912345678`), único **entre contatos não excluídos** (índice único parcial `WHERE deleted_at IS NULL`) |
| `email`      | string, nulo | Opcional. Necessário para o canal e-mail (RN16)                                                                            |
| `deleted_at` | timestamp    | Soft delete **[D4 ✔]**                                                                                                     |

Regras do soft delete:

- Cobranças e mensagens de um contato excluído continuam visíveis, com o contato marcado como "excluído".
- Não é possível criar cobranças para contatos excluídos. Cobranças ainda agendadas do contato seguem as regras normais e podem ser canceladas.
- O telefone de um contato excluído pode ser usado num novo contato. Mensagens recebidas são associadas ao contato **ativo** com aquele telefone.
- Restaurar um contato é bloqueado se outro contato ativo já usar o mesmo telefone.

### `message_templates`

Cada versão é um registro próprio e um template próprio na Meta **[D5]**.

| Campo                         | Tipo      | Observação                                                                                                                                                                         |
| ----------------------------- | --------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `name`                        | string    | Nome na Meta, em minúsculas com `_`, inclui a versão (ex.: `cobranca_v2`)                                                                                                          |
| `version`                     | int       |                                                                                                                                                                                    |
| `body`                        | text      | Texto com variáveis da lista fechada (`{{nome}}`, `{{descricao}}`, `{{valor}}`, `{{vencimento}}`). O botão de URL "Acessar cobrança" é fixo no código e incluído em toda submissão |
| `status`                      | enum      | `rascunho`, `em_analise`, `aprovado`, `rejeitado`, `pausado`                                                                                                                       |
| `meta_category`               | string    | Categoria informada pela Meta (detecta reclassificação)                                                                                                                            |
| `meta_template_id`            | string    | ID retornado na submissão                                                                                                                                                          |
| `rejection_reason`            | text      | Quando houver                                                                                                                                                                      |
| `is_active`                   | bool      | No máximo um `true` (garantido por índice parcial no Postgres)                                                                                                                     |
| `submitted_at`, `approved_at` | timestamp |                                                                                                                                                                                    |

### `charges`

| Campo                    | Tipo         | Observação                                                                                   |
| ------------------------ | ------------ | -------------------------------------------------------------------------------------------- |
| `contact_id`             | FK           | Obrigatório (RN01)                                                                           |
| `channel`                | enum         | `whatsapp` ou `email` (RN16)                                                                 |
| `amount_cents`           | int          | > 0 (RN09)                                                                                   |
| `description`            | string       |                                                                                              |
| `due_date`               | date         |                                                                                              |
| `send_date`              | date         |                                                                                              |
| `send_slot`              | time         | Um dos `send_slots` (RN05)                                                                   |
| `scheduled_for`          | timestamp    | Calculado: `send_date` + `send_slot`, no fuso de SP, convertido para UTC                     |
| `financial_status`       | enum         | `pendente`, `paga`, `cancelada`. **Vencida** é derivada (`pendente` e `due_date` < hoje)     |
| `paid_at`, `canceled_at` | timestamp    |                                                                                              |
| `pix_key_type`           | enum, nulo   | Só para chave específica (RN20). Nulo = chave padrão                                         |
| `pix_key`                | string, nulo | Só para chave específica, normalizada pelo tipo. Nulo = chave padrão                         |
| `pix_payload`            | text         | Gerado ao salvar e regerado só ao editar a cobrança. Fixo em relação às configurações (RN21) |
| `txid`                   | string       | Referência da cobrança no Pix (até 25 caracteres alfanuméricos)                              |
| `public_token`           | string       | Único. Aleatório, longo (ex.: 40+ caracteres), gerado na criação e imutável (RN19)           |

### `charge_dispatches`

Cada tentativa de envio gera um registro. O reenvio (RN08) cria uma nova tentativa.

| Campo                                             | Tipo         | Observação                                                            |
| ------------------------------------------------- | ------------ | --------------------------------------------------------------------- |
| `charge_id`                                       | FK           |                                                                       |
| `channel`                                         | enum         | Canal usado nesta tentativa                                           |
| `message_template_id`                             | FK, nulo     | Versão usada no envio (histórico). Nulo no e-mail                     |
| `status`                                          | enum         | `enviada`, `entregue`, `lida`, `falhou`                               |
| `wamid`                                           | string, nulo | ID da mensagem na Meta, único. Chave para os webhooks. Nulo no e-mail |
| `error_code`, `error_message`                     |              | Quando falhar                                                         |
| `sent_at`, `delivered_at`, `read_at`, `failed_at` | timestamp    |                                                                       |

**Estado de envio exibido na cobrança** (derivado):

- sem tentativa e cobrança pendente (inclusive vencida) → **agendada**;
- com tentativas → status da tentativa mais recente;
- paga ou cancelada antes do envio → sem estado de envio (não será enviada).

### `inbound_messages`

| Campo         | Tipo            | Observação                                             |
| ------------- | --------------- | ------------------------------------------------------ |
| `contact_id`  | FK, nulo        | Nulo = "não cadastrado"                                |
| `from_phone`  | string          | Telefone de origem, normalizado                        |
| `wamid`       | string          | Único (idempotência)                                   |
| `type`        | string          | `text`, `image`, `document`, `audio`…                  |
| `body`        | text, nulo      | Texto, apenas quando `type = text`                     |
| `caption`     | text, nulo      | Legenda de mídia (a mídia não é baixada)               |
| `received_at` | timestamp       |                                                        |
| `seen_at`     | timestamp, nulo | Visualizada no Cobriva (base do contador de não lidas) |

**Associação ao contato** (decidida na E9, em 15/12/2026):

- Na chegada, a mensagem é associada ao contato **ativo** com o mesmo número, nas duas formas do nono dígito. Sem contato ativo, fica como "não cadastrado" (`contact_id` nulo), e `from_phone` guarda a forma canônica, com o 9 nos celulares brasileiros.
- Ao criar um contato, restaurá-lo ou alterar o telefone dele, as mensagens "não cadastradas" daquele número passam a ser dele. Mensagens já associadas a outro contato não mudam.
- Mensagens de um contato excluído continuam associadas a ele, e a conversa aparece com o nome e a indicação "excluído". Mensagens novas do mesmo número vão para o contato ativo com o número ou ficam como "não cadastrado".
- Abrir uma conversa na caixa de entrada marca as mensagens dela como vistas (`seen_at`).

### `webhook_events`

Registro bruto de todo webhook recebido, para auditoria e depuração **[D6]**.

| Campo          | Tipo            |
| -------------- | --------------- |
| `type`         | string          |
| `payload`      | jsonb           |
| `processed_at` | timestamp, nulo |
| `error`        | text, nulo      |

### `whatsapp_api_requests`

Registro de toda requisição HTTP real enviada à Cloud API, para depuração **[D6]**. O gateway _fake_ não registra nada, e o token de acesso nunca é guardado.

| Campo           | Tipo        | Observação                                                                  |
| --------------- | ----------- | --------------------------------------------------------------------------- |
| `operation`     | string      | `send_template`, `submit_template`, `template_status` ou `connection_check` |
| `method`        | string      | `GET` ou `POST`                                                             |
| `endpoint`      | string      | Caminho da Graph API, sem a URL base e a versão                             |
| `request_body`  | jsonb, nulo | Corpo enviado ou, numa consulta, os parâmetros                              |
| `status_code`   | int, nulo   | Nulo = sem resposta (falha de conexão)                                      |
| `response_body` | jsonb, nulo | Corpo da resposta. Resposta que não é JSON fica em `{"raw": "..."}`         |
| `duration_ms`   | int         |                                                                             |
| `error`         | text, nulo  | Mensagem de erro da Meta ou da conexão                                      |

## 4. Fluxo: criar e editar cobrança

1. Validar o contato, o valor, a data e o horário. O horário deve pertencer a `send_slots`, e `scheduled_for` deve estar no futuro (RN05).
2. Gerar o `txid` e o `pix_payload`, com a chave específica da cobrança, se houver, ou a chave padrão. Nome e cidade do recebedor vêm sempre das configurações (RN20, RN21).
3. Salvar com `financial_status = pendente`.
4. A edição só é permitida enquanto não houver tentativa de envio (RN06), e o Pix é regerado.

### Geração do Pix (BR Code estático)

O payload segue o padrão EMV do Banco Central: indicador de formato, conta (`br.gov.bcb.pix` + chave), MCC `0000`, moeda `986`, valor, país `BR`, nome, cidade, `txid` e CRC16 ao final. Pode ser implementado em uma classe pequena ou com uma biblioteca **[D7]**. A especificação deve ser coberta por testes com payloads de referência.

## 5. Fluxo: envio agendado

```mermaid
sequenceDiagram
    participant S as Agendador
    participant C as Comando
    participant Q as Fila
    participant J as Job de envio
    participant M as Cloud API
    S->>C: a cada hora (09h–18h)
    C->>C: busca cobranças pendentes, sem tentativa, com scheduled_for <= agora
    C->>Q: enfileira um job por cobrança
    Q->>J: executa
    J->>J: verifica template ativo aprovado (RN12) e trava a cobrança
    J->>M: POST /{phone_number_id}/messages (template + variáveis + token no botão)
    M-->>J: wamid ou erro
    J->>J: cria tentativa: enviada (com wamid) ou falhou
```

Pontos de projeto:

- **O comando roda de hora em hora, não em cada slot.** Ele envia tudo que estiver vencido (`scheduled_for <= agora`). Isso cobre os envios atrasados (RN15) sem lógica extra, e mudar os horários não exige novo deploy **[D8]**.
- **Envio único:** o job usa trava (lock) por cobrança e confere de novo o estado antes de chamar a API, para nunca enviar em duplicidade.
- **Erros:** falhas transitórias (timeout, 5xx, limite de taxa) têm um número pequeno de novas tentativas automáticas. Erros definitivos (4xx, template inválido) viram `falhou` na hora **[D9]**.
- **Fila:** driver `database` no próprio Postgres, com o worker como processo de fundo no cluster do app **[D10]**.
- **Horário:** o comando roda no minuto 0, das 09h às 18h no fuso de SP (cron `0 9-18 * * *`). A restrição fica no cron, que o Laravel Cloud lê para acordar o ambiente.
- **Canal e-mail:** o mesmo comando e o mesmo job atendem os dois canais. No e-mail, o job verifica se o contato tem e-mail (RN16), envia o Mailable e registra `enviada` ou `falhou` conforme a resposta do provedor (RN17), sem webhooks. Templates de WhatsApp não são exigidos. Erros do provedor viram `falhou` na hora, sem novas tentativas automáticas (a D9 vale só para a Meta), e o usuário pode reenviar. O assunto é "Cobrança: {descrição}".

## 6. Fluxo: webhooks

Endpoint único `/webhooks/whatsapp`:

- **GET:** verificação da assinatura do webhook pela Meta (`hub.verify_token` → retorna `hub.challenge`).
- **POST:**
    1. Valida o cabeçalho `X-Hub-Signature-256` com o `app_secret`. Se for inválido, rejeita.
    2. Grava em `webhook_events`.
    3. Responde **200** imediatamente.
    4. Processa em job na fila.

| Evento                                                     | Efeito                                                                                                                                            |
| ---------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| Status de mensagem (`sent`, `delivered`, `read`, `failed`) | Atualiza a tentativa pelo `wamid`. **Nunca regride** o status (um `delivered` atrasado não sobrescreve `read`), mas `failed` sempre é registrado. |
| Mensagem recebida                                          | Cria `inbound_messages` (idempotente pelo `wamid`) e associa ao contato ativo pelo telefone (§3). Mídia: só o tipo e a legenda.                   |
| Status de template                                         | Atualiza o status do template (aprovado, rejeitado com motivo, pausado).                                                                          |
| Mudança de categoria de template                           | Atualiza `meta_category` e exibe alerta se deixar de ser utilidade.                                                                               |

Ordem dos status de mensagem: `enviada` < `entregue` < `lida`. O status só avança, mas o horário de cada evento é guardado uma vez, mesmo se ele chegar atrasado. `failed` é terminal: depois dele, nenhum status o substitui, e a cobrança pode ser reenviada (RN08). Cada POST é um registro em `webhook_events`, e `wamid` ou template desconhecidos são ignorados sem erro.

## 7. Fluxo: templates

1. O usuário escreve o corpo usando só as variáveis da lista fechada (validado no backend).
2. Ao submeter, o Cobriva chama `POST /{waba_id}/message_templates` com categoria `UTILITY`, idioma `pt_BR`, o corpo, **valores de exemplo** para cada variável (exigidos pela Meta) e o **botão de URL** "Acessar cobrança", com URL `{APP_URL}/c/{{1}}` e um token de exemplo.
3. O status passa a `em_analise` e é atualizado pelos webhooks. Um botão "atualizar status" serve de alternativa à espera.
4. Só um template `aprovado` pode ser ativado. Ativar um desativa o anterior na mesma transação.
5. Editar um template aprovado cria uma nova versão, que passa pelos passos 1–4 (RN13).

### Formatação das variáveis

Os valores enviados ao contato (variáveis do template do WhatsApp e resumo do e-mail) são sempre formatados para leitura:

- `{{nome}}`: nome do contato como cadastrado;
- `{{descricao}}`: descrição da cobrança;
- `{{valor}}`: `R$ 1.234,56` (a partir de `amount_cents`);
- `{{vencimento}}`: `dd/mm/aaaa`, no fuso de SP.

## 7.1 Página pública da cobrança

- **Rota:** `GET /c/{token}`, única rota de interface fora da autenticação, com limite de acessos por minuto.
- **Busca:** pelo `public_token`. Se o token não existir, responde com uma página neutra (RN18).
- **Conteúdo conforme o estado financeiro:**
    - pendente ou vencida: dados de pagamento;
    - paga ou cancelada: apenas o aviso de estado.
- **QR code:** gerado no servidor em SVG a partir do `pix_payload`, sem JavaScript.
- **Privacidade:** nunca exibe telefone ou e-mail do contato. Cabeçalhos `X-Robots-Tag: noindex` e `Referrer-Policy: no-referrer`.
- **Layout:** página Inertia própria, sem o layout autenticado, com o logotipo e os tokens do styleguide.

## 8. Frontend

- Páginas Inertia + Vue, componentes PrimeVue com tema configurado a partir dos tokens do `docs/styleguide.md`.
- **Sem Tailwind:** os estilos vêm do tema do PrimeVue e de CSS próprio com variáveis CSS dos tokens do styleguide.
- **Ícones:** `@primeicons/vue`, a biblioteca oficial do PrimeVue, com ícones como componentes SVG importados individualmente.
- **Sem SSR:** o Inertia renderiza só no navegador (`INERTIA_SSR_ENABLED=false`). O tema do PrimeVue é injetado no navegador, então uma página renderizada no servidor apareceria sem estilo até o app carregar. Como o app fica atrás do login e a página pública é `noindex`, o SSR não traz ganho.
- **Licença do PrimeVue:** versão 5 sob a Community License gratuita. A chave de licença fica em variável de ambiente, fora do repositório, e é renovada anualmente.
- Páginas previstas: login, cobranças (lista e formulário), contatos, templates, caixa de entrada, log de webhooks (`/webhook-events`, somente leitura), log da Cloud API (`/whatsapp-requests`, somente leitura), integração com a Cloud API (`/integration/whatsapp`, guia, situação das credenciais sem os valores e teste de conexão sem envio), configurações, a página pública da cobrança e a política de privacidade (`/privacy`), as duas fora do login. Todas as páginas têm rodapé com razão social, CNPJ, e-mail de contato e link para a política de privacidade.
- O formato de valores, datas e telefones e as cores de estado serão definidos na implementação (`project.md`, seção 13).
- **Base do projeto:** o repositório foi criado com o starter kit Vue do Laravel. Ele será adaptado: remoção do shadcn-vue e do que estiver fora do escopo, e troca da camada visual para PrimeVue **[D11]**.

## 9. Ambientes e operação

|           | Local                                                      | Produção                                                                                                                                              |
| --------- | ---------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| Banco     | Postgres 17 via Docker (bancos `cobriva` e `cobriva_test`) | Neon                                                                                                                                                  |
| Fila      | Mesmo driver da produção                                   | Driver `database`, com worker como processo de fundo no cluster do app, ativo enquanto o ambiente está acordado **[D10]**                             |
| Agendador | `schedule:work`                                            | Agendador do Laravel Cloud com **scale to zero**: o ambiente acorda para as tarefas agendadas e requisições HTTP. Tempo de suspensão menor que 1 hora |
| Cloud API | Gateway _fake_ por padrão; real opcional                   | Real                                                                                                                                                  |
| Webhooks  | Túnel HTTPS (ngrok, Expose ou similar) para testes reais   | Endpoint público                                                                                                                                      |
| E-mail    | Driver `log` ou captura local (Mailpit/Herd)               | Provedor transacional com domínio autenticado (SPF/DKIM) e _Reply-To_ para o e-mail pessoal                                                           |

**Testes:** Pest, contra Postgres; chamadas à Meta simuladas (`Http::fake`); _fixtures_ reais de payloads de webhook; testes dedicados do gerador de Pix.

## 10. Decisões de arquitetura

Todas aprovadas em 14/12/2026.

| #    | Decisão               | Escolha                                                                                                                                                                                                   | A favor                                                                                   | Contra                                                                                                        |
| ---- | --------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| D1   | Fuso                  | Armazenar em UTC, exibir em SP                                                                                                                                                                            | Padrão seguro, sem ambiguidade                                                            | Conversões no cálculo de `scheduled_for` e na exibição                                                        |
| D2   | Configurações         | Tabela de registro único                                                                                                                                                                                  | Editável pela interface                                                                   | Mais uma tabela; poderia ser `.env`, mas sem edição pela UI                                                   |
| D3   | Credenciais Meta      | Variáveis de ambiente                                                                                                                                                                                     | Segredos fora do banco; padrão do Laravel Cloud                                           | Trocar o token exige alterar o ambiente, não a UI                                                             |
| D4 ✔ | Exclusão de contato   | **Aprovado:** soft delete, com unicidade de telefone só entre contatos ativos                                                                                                                             | Preserva o histórico de cobranças e mensagens; o telefone pode ser reaproveitado          | Restauração pode conflitar com contato ativo (bloqueada)                                                      |
| D5   | Versões de template   | Um registro e um template na Meta por versão                                                                                                                                                              | Simples, histórico claro, evita limites de edição da Meta                                 | Acumula templates antigos na conta Meta                                                                       |
| D6   | Log bruto de webhooks | Sim, com limpeza diária (09:00 SP) dos eventos com mais de 30 dias. **Ampliada na E9.2:** vale também para o log de requisições à Cloud API                                                               | Depuração e reprocessamento                                                               | Volume de dados (pequeno neste uso)                                                                           |
| D7   | Gerador Pix           | Implementação própria com testes                                                                                                                                                                          | Sem dependência; formato pequeno e estável                                                | Risco de erro no CRC ou nos campos, mitigado por testes                                                       |
| D8   | Agendamento           | Comando de hora em hora que envia o que venceu                                                                                                                                                            | Robusto a atrasos; horários mudam sem deploy                                              | Envio pode ocorrer até 1h após o slot se o comando falhar uma vez                                             |
| D9   | Novas tentativas      | Automáticas só para erros transitórios (até 3)                                                                                                                                                            | Evita falhas por instabilidade momentânea                                                 | Um pouco mais de lógica                                                                                       |
| D10  | Fila                  | **Revisada na E7:** driver `database` (Postgres) também em produção, com o worker como processo de fundo no cluster do app. O agendador acorda o ambiente, e o worker processa enquanto ele está acordado | Zero infraestrutura e dependência extras; mesmo driver local e em produção; volume mínimo | Um job ainda na fila quando o ambiente dorme (job enfileirado não o acorda) só roda na próxima acordada       |
| D11  | Base do projeto       | **Revisada:** starter kit Vue do Laravel (já criado), adaptado: sem shadcn-vue, autenticação reduzida ao escopo, PrimeVue como biblioteca de UI                                                           | Autenticação, Inertia e testes já prontos; Laravel Boost já configurado                   | Trabalho de remoção e reescrita visual; risco de sobrar código do starter kit, mitigado pelo inventário da E0 |

## 11. Riscos técnicos

| Risco                                                                                                           | Mitigação                                                                                                              |
| --------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| **Nono dígito de celulares brasileiros:** o identificador do WhatsApp (`wa_id`) de alguns números chega sem o 9 | Normalizar e comparar telefones considerando as duas formas ao associar mensagens e status                             |
| Status de webhook fora de ordem ou duplicados                                                                   | Idempotência por `wamid` e regra de não regressão                                                                      |
| Envio duplicado (job repetido, comando sobreposto)                                                              | Trava por cobrança, `withoutOverlapping` no agendador e checagem antes do envio                                        |
| Mudanças na Graph API                                                                                           | Versão da API fixada em configuração e revisada periodicamente                                                         |
| Payload Pix inválido                                                                                            | Testes com exemplos de referência e um pagamento real de teste antes de usar                                           |
| Cold start do Neon na primeira consulta                                                                         | Aceitável para o uso; timeouts de conexão adequados                                                                    |
| Ambiente impedido de dormir por tarefas frequentes                                                              | Todas as tarefas agendadas restritas a 09h–18h e com intervalo maior que o tempo de suspensão                          |
| Ambiente dorme com jobs ainda na fila                                                                           | Novas tentativas com intervalo curto (30 s e 2 min), dentro da janela acordada; o resto roda na próxima acordada (D10) |
| E-mail de cobrança em spam                                                                                      | Domínio autenticado e provedor transacional; teste real na E10                                                         |
| Enumeração de tokens da página pública                                                                          | Token longo e aleatório, limite de acessos e página neutra para token inválido                                         |
| Troca de domínio invalida links e template                                                                      | Domínio estável; nova versão de template se mudar                                                                      |
| Chave do PrimeVue ausente ou expirada                                                                           | Variável de ambiente conferida no deploy; renovação anual                                                              |

# Cobriva — Plano de Implementação

> Versão 1.4 · 16/12/2026 · Status: **aprovado**
> Baseado em `docs/project.md` v1.11 e `docs/architecture.md` v1.8.

## 1. Princípios

- **Entregas pequenas e verificáveis.** Cada entrega cabe numa branch ou PR, tem critério de pronto explícito e termina com testes passando.
- **Uma entrega por vez por agente.** O agente não antecipa funcionalidades de entregas futuras.
- **A Meta fica isolada.** Até a entrega E10, tudo funciona com o gateway _fake_, e nenhuma entrega depende do número real.
- **Deploy cedo.** O esqueleto vai para o Laravel Cloud na primeira entrega, para que os problemas de ambiente apareçam logo.
- **Os documentos mandam.** Na dúvida, vale o que estiver em `project.md` e `architecture.md`. Se algo estiver ambíguo ou em conflito, o agente para e pergunta.

## 2. Visão geral

```mermaid
flowchart LR
    E0[E0 Fundação] --> E1[E1 Configurações]
    E0 --> E2[E2 Contatos]
    E0 --> E3[E3 Gerador Pix]
    E1 --> E4[E4 Cobranças]
    E2 --> E4
    E3 --> E4
    E0 --> E5[E5 Gateway WhatsApp]
    E5 --> E6[E6 Templates]
    E4 --> E7[E7 Envio agendado]
    E6 --> E7
    E5 --> E8[E8 Webhooks]
    E7 --> E8
    E6 --> E8
    E8 --> E9[E9 Caixa de entrada]
    E8 --> E81[E8.1 Log de webhooks]
    E81 --> E10
    E2 --> E9
    E9 --> E91[E9.1 Ajustes de interface]
    E91 --> E92[E9.2 Log da Cloud API e teste de conexão]
    E92 --> E10[E10 Validação real e go-live]
    E4 --> E41[E4.1 Página pública]
    E41 --> E7
    E7 --> E71[E7.1 Envio por e-mail]
    E71 --> E10
    V2[V2 Configuração de e-mail] -.-> E10
    V1[V1 Validação manual da Meta] -.-> E10
```

E1, E2, E3 e E5 podem andar em paralelo depois da E0. **V1** é uma tarefa manual sua, sem código, que pode acontecer a qualquer momento antes da E10.

## 3. Entregas

### E0 — Fundação

**Objetivo:** adaptar o projeto existente (criado com o starter kit Vue do Laravel) ao escopo do Cobriva, rodando localmente e em produção, com login.

- **Inventário do starter kit:** listar rotas, páginas, componentes, controllers, testes e dependências que vieram com ele, classificando cada item como _manter_, _adaptar_ ou _remover_ conforme o escopo do `project.md`. O inventário é revisado por você antes das remoções.
- **Remover do starter kit o que está fora do escopo:** cadastro público, recuperação de senha por e-mail, verificação de e-mail, tela de aparência e tema escuro, além das páginas e testes correspondentes.
- **Manter do starter kit:** login, logout, troca de senha e autenticação em dois fatores, com as páginas reescritas em PrimeVue.
- **Remover o shadcn-vue:** dependências, componentes gerados, configuração (`components.json`) e imports. Reescrever com PrimeVue as páginas mantidas, como login, layout, troca de senha e dois fatores.
- **Remover o Tailwind:** dependências, configuração, diretivas e classes utilitárias. Os estilos vêm do tema do PrimeVue (preset com os tokens do styleguide) e de CSS próprio baseado em variáveis CSS desses mesmos tokens.
- **Ícones:** instalar `@primeicons/vue` e remover a biblioteca de ícones do starter kit, substituindo os usos.
- **Licença do PrimeVue:** configurar a chave da Community License por variável de ambiente (local e produção), sem commitá-la. A forma de configurar segue a documentação oficial (consultar o MCP do PrimeVue).
- **MCP do PrimeVue:** configurar o servidor `@primevue/mcp` para os agentes usados no projeto, seguindo o guia oficial (exige Node.js 22 ou superior). Não registrar o servidor duas vezes, manualmente e via plugin.
- Banco trocado para Postgres local e Pest configurado contra Postgres.
- Inertia + Vue + PrimeVue, com tema inicial derivado dos tokens do `docs/styleguide.md`.
- Autenticação do starter kit reduzida a login e logout, com limite de tentativas e sem cadastro público.
- Comando Artisan para gerenciar o único usuário: criar, redefinir a senha e desativar o 2FA (recuperação de acesso).
- Remover passkeys (rotas, tabela, componentes, pacote) e a página de perfil, incluindo a exclusão de conta. A migration de passkeys é apagada (nada foi implantado) e o banco local é recriado.
- Layout base autenticado com navegação para as áreas do MVP (as páginas podem estar vazias). `/` e o destino pós-login levam à lista de cobranças, vazia até a E4. Senha e 2FA ficam em `/settings/security`, e `/settings` fica reservado para a E1.
- Timezone configurado conforme a D1 (armazenar em UTC, exibir em SP).
- Tradução pt-BR com `lucascudo/laravel-pt-br-localization` (dev) e `APP_LOCALE=pt_BR`.
- Gerenciador de pacotes: npm. Remover `pnpm-workspace.yaml`.
- CI (`.github/workflows/tests.yml`) rodando os testes contra Postgres.
- Deploy no Laravel Cloud com Neon, **scale to zero** ativo (tempo de suspensão menor que 1 hora), agendador e worker de fila habilitados.
- **Laravel Boost** (já presente no projeto):
    - diretrizes do Cobriva em `.ai/guidelines/cobriva.md` (já redigidas no projeto, com a seção de comandos a completar nesta entrega);
    - nunca editar dentro do bloco `<laravel-boost-guidelines>` dos arquivos gerados (`AGENTS.md`, `CLAUDE.md`);
    - rodar `php artisan boost:update` **depois** de remover o shadcn-vue e o Tailwind e instalar o PrimeVue, para as diretrizes refletirem os pacotes realmente instalados;
    - se alguma diretriz do Boost conflitar com as decisões do projeto (por exemplo, sobre UI), sobrescrevê-la com um arquivo de mesmo caminho em `.ai/guidelines/`.

**Pronto quando:**

- o login funciona local e em produção;
- o comando de usuário cria, redefine a senha e desativa o 2FA, com testes;
- o CI passa contra Postgres;
- mensagens de autenticação e validação aparecem em pt-BR;
- os testes de autenticação passam;
- uma tarefa agendada de teste registra execução em produção com o ambiente em scale to zero, e o ambiente volta a dormir entre as execuções;
- não resta nenhuma referência ao shadcn-vue nem ao Tailwind no projeto (dependências, arquivos, classes ou imports), e o PrimeVue é a única biblioteca de componentes;
- troca de senha e autenticação em dois fatores funcionam e têm testes;
- `@primeicons/vue` é a única biblioteca de ícones, e o MCP do PrimeVue responde nos agentes configurados;
- os arquivos de diretrizes gerados pelo Boost contêm as instruções do Cobriva e nenhuma orientação sobre shadcn-vue ou Tailwind.

### E1 — Configurações

- Tabela `settings` (registro único): tipo e chave Pix, nome e cidade do recebedor, e `send_slots`.
- Tela de configurações com validação:
    - nome do recebedor com até 25 caracteres;
    - cidade com até 15 caracteres;
    - chave Pix validada e normalizada conforme o tipo (CPF, CNPJ, e-mail, telefone ou aleatória);
    - horários entre 09:00 e 18:00, sem repetição.
- Valores iniciais dos horários: 09:00, 12:00, 15:00 e 18:00.

**Pronto quando:** as configurações são salvas e validadas, e há testes para cada regra de validação.

### E2 — Contatos

- CRUD de contatos com telefone normalizado em E.164 e e-mail opcional, com validação.
- Soft delete conforme a D4:
    - unicidade do telefone só entre contatos ativos (índice parcial);
    - restauração bloqueada em caso de conflito.
- Utilitário de comparação de telefone que considera o **nono dígito** (será usado na E9).

**Pronto quando:** o CRUD funciona, há testes de normalização, unicidade, soft delete e restauração, e o utilitário do nono dígito tem testes próprios.

### E3 — Gerador Pix

- Classe isolada que gera o payload BR Code estático (D7): chave, nome, cidade, valor, `txid` e CRC16.
- Sem acesso a banco nem dependências do Laravel.

**Pronto quando:** os testes com payloads de referência válidos passam, incluindo casos de acentuação e limite de tamanho dos campos. O código gerado num teste deve ser lido corretamente por um app bancário. A verificação manual é sua.

### E4 — Cobranças

- Tabela `charges` e CRUD conforme a arquitetura:
    - valor em centavos;
    - `scheduled_for` calculado;
    - `txid` e `pix_payload` gerados ao salvar.
- Regras: RN01, RN03, RN05, RN06, RN07, RN09, RN10, RN20 e RN21. "Vencida" é um estado derivado.
- Ações: marcar como paga e cancelar.
- Lista com filtro pelos estados financeiro e de envio. O estado de envio é derivado e, nesta entrega, sempre "agendada".
- Exibição do código Pix com botão de copiar.
- Chave Pix padrão ou específica por cobrança (tipo e chave), reaproveitando a validação da E1, com indicação visual quando a chave específica estiver em uso.

**Pronto quando:** todas as regras listadas têm testes e o fluxo criar → editar → pagar/cancelar funciona na interface.

### E4.1 — Página pública da cobrança

- Campo `public_token` nas cobranças (RN19), com preenchimento das cobranças já existentes.
- Rota pública `GET /c/{token}` com limite de acessos, cabeçalhos `noindex` e `no-referrer`, e página neutra para token inválido.
- Página Inertia própria, sem o layout autenticado, com o logotipo e os tokens do styleguide: dados da cobrança, QR code em SVG e copia e cola com botão de copiar.
- Conteúdo por estado financeiro (RN18).
- Biblioteca PHP de QR code (dependência nova, justificada por gerar SVG no servidor sem JavaScript).
- Link "ver página pública" na tela da cobrança, para conferência.

**Pronto quando:** há testes para cada estado da RN18, token inválido, limite de acessos e ausência de telefone e e-mail na resposta, e o QR code gerado é lido corretamente por um app bancário (verificação manual sua).

### E5 — Gateway WhatsApp

- Interface `WhatsAppGateway` com operações para enviar mensagem de template, submeter template e consultar status de template.
- Implementação real com a Graph API, versão fixada em configuração e credenciais em variáveis de ambiente (D3).
- Implementação _fake_, usada por padrão local e em testes.

**Pronto quando:** a implementação real tem testes com `Http::fake`, cobrindo sucesso, erro 4xx, erro 5xx e timeout. A _fake_ registra as chamadas para inspeção nos testes.

### E6 — Templates

- Tabela `message_templates` com versões (D5) e no máximo um ativo (índice parcial).
- Editor do corpo com validação da lista fechada de variáveis.
- Submissão via gateway, com valores de exemplo, categoria `UTILITY`, idioma `pt_BR` e o botão de URL "Acessar cobrança" (`{APP_URL}/c/{{1}}`).
- Botão "atualizar status", que consulta a Meta.
- Ativação restrita a templates aprovados. Editar um template aprovado cria uma nova versão (RN12, RN13).

**Pronto quando:** o fluxo rascunho → submetido → aprovado (simulado) → ativo funciona com o gateway _fake_, e as regras RN12 e RN13 têm testes.

### E7 — Envio agendado

- Comando que roda de hora em hora (D8) e enfileira as cobranças vencidas para envio.
- Job de envio:
    - trava por cobrança;
    - checagem do template ativo;
    - montagem das variáveis formatadas (`architecture.md` §7) e do token do botão;
    - criação de `charge_dispatches`.
- Novas tentativas automáticas só para erros transitórios (D9).
- Reenvio manual após falha (RN08). Envios atrasados (RN15).
- O estado de envio passa a ser derivado das tentativas.
- **Decisão a tomar no início da entrega:** driver da fila em produção (D10) e horário do heartbeat, considerando o scale to zero do Laravel Cloud.

**Pronto quando:** há testes para:

- envio no horário;
- envio atrasado;
- ausência de envio duplicado (job repetido e comando sobreposto);
- falha sem template ativo;
- erro transitório e erro definitivo;
- reenvio.

### E7.1 — Envio por e-mail

- O campo `email` (opcional) dos contatos já existe desde a E2.
- Campo `channel` (WhatsApp ou e-mail) nas cobranças e nas tentativas de envio. Na interface, a opção e-mail só aparece se o contato tiver e-mail (RN16).
- Mailable com view Blade fixa: resumo da cobrança (nome do contato, descrição, valor e vencimento) e botão "Acessar cobrança" para a página pública, sem o código Pix, com _Reply-To_ configurável.
- O job de envio passa a escolher o canal. No e-mail, o estado fica `enviada` ou `falhou` (RN17), sem template de WhatsApp.
- Reenvio após falha também para o e-mail.

**Pronto quando:** há testes com `Mail::fake` para envio no horário, contato sem e-mail (falha), erro do provedor (falha), reenvio e conteúdo do e-mail (resumo formatado e link da página pública), e o fluxo de WhatsApp continua passando nos testes existentes.

### E8 — Webhooks

- `GET /webhooks/whatsapp` para verificação e `POST` com validação de `X-Hub-Signature-256`.
- Registro em `webhook_events`, resposta 200 imediata e processamento em fila.
- Status de mensagem: idempotência e regra de não regressão.
- Status e mudança de categoria de template (RN14).
- Limpeza periódica de `webhook_events` (D6).

**Pronto quando:** testes com _fixtures_ de payloads reais da Meta cobrem assinatura válida e inválida, status fora de ordem, duplicados, aprovação, rejeição, pausa e reclassificação de template.

### E8.1 — Log de webhooks

Tela somente leitura do `webhook_events` (D6), para depurar os webhooks reais na E10. Fora da especificação original e incluída por decisão sua em 15/12/2026.

- Página autenticada em `/webhook-events`, com item próprio no menu. Ficava em `/settings/webhooks` e saiu das configurações na E9.1.
- Lista dos eventos guardados (últimos 30 dias, conforme a retenção da E8), mais recentes primeiro, com paginação: recebimento (dd/mm/aaaa hh:mm, no fuso de SP), tipo e situação (processado, pendente ou com erro).
- Filtro pela situação.
- Detalhe do evento com o payload JSON formatado e a mensagem de erro, quando houver.
- Sem ações: nada de reprocessar, editar ou apagar. O reprocessamento de eventos com erro fica como evolução, se fizer falta na E10.
- Os payloads trazem telefones de contatos (e, a partir da E9, o texto das mensagens). Por isso, a tela fica só atrás do login e nunca aparece fora dele.

**Pronto quando:** há testes de acesso só com login, da lista (ordem e paginação), do filtro por situação e do detalhe com payload e erro.

### E9 — Caixa de entrada

- Processamento de mensagens recebidas no pipeline de webhooks:
    - idempotência por `wamid`;
    - associação ao contato ativo, considerando o nono dígito;
    - mídia registrada apenas como tipo e legenda.
- Tela agrupada por contato, com "não cadastrado" para desconhecidos.
- Contador de não lidas e marcação `seen_at`.

**Pronto quando:** há testes de associação (incluindo nono dígito e contato excluído), de mensagem de mídia e de idempotência, e a interface mostra o contador corretamente.

### E9.1 — Ajustes de interface

Ajustes de uso pedidos depois da E9, fora da especificação original e incluídos por decisão sua em 16/12/2026.

- **Log de webhooks separado das configurações:** item próprio no menu, em `/webhook-events`. A página de configurações fica só com o recebedor Pix e os horários.
- **Página de integração com a Cloud API** (`/integration/whatsapp`, item no menu):
    - passo a passo para conectar a Meta (app, WABA, número, token permanente, chave secreta, variáveis de ambiente, webhook e template);
    - URL do webhook pronta para copiar e campos a assinar;
    - situação do ambiente: modo de envio (`fake` ou `cloud`) e quais variáveis `WHATSAPP_*` estão preenchidas, sem nunca exibir os valores.
- **Ações na lista de cobranças:** marcar como paga e cancelar, com a mesma confirmação da tela da cobrança, só quando a cobrança permite. A lista e os filtros continuam depois da ação.
- **Voltar padronizado:** nas telas abertas a partir de uma lista (cobrança, formulário da cobrança, conversa da caixa de entrada e detalhe do webhook), um link com seta acima do título leva de volta.

**Pronto quando:** há testes de acesso só com login para as páginas novas e de que a página de integração informa a situação das credenciais sem expor os valores, e os testes existentes continuam passando.

### E9.2 — Log da Cloud API e teste de conexão

Ferramentas de depuração para a E10, fora da especificação original e incluídas por decisão sua em 16/12/2026.

- **Log de requisições à Cloud API** (`whatsapp_api_requests`): toda chamada HTTP real do gateway à Graph API é registrada com operação, método, endpoint, corpo da requisição (ou parâmetros da consulta), status HTTP, corpo da resposta, duração e erro. O token de acesso nunca é guardado. O gateway _fake_ não registra nada. Falha ao gravar o log nunca interrompe a chamada.
- Retenção de 30 dias, com a mesma limpeza diária do log de webhooks (D6).
- Página autenticada em `/whatsapp-requests`, com item próprio no menu: lista paginada, mais recentes primeiro, com filtro pela situação (sucesso, com erro, sem resposta), e detalhe com os dois corpos e o erro. Somente leitura.
- **Botão "Testar conexão"** na página de integração: consulta o número (`GET /{phone_number_id}`) e a WABA (`GET /{waba_id}`) e mostra o nome verificado, o número, a qualidade e o nome da conta. Nunca envia mensagem. Só fica disponível no modo `cloud` com token, ID do número e ID da WABA preenchidos. As duas consultas entram no log.
- Os corpos trazem telefones e dados de cobranças. Por isso, a tela fica só atrás do login.

**Pronto quando:** há testes do registro (sucesso, erro da Meta, falha de conexão, sem o token), de acesso só com login, da lista (ordem, paginação e filtro), do detalhe, da limpeza e do teste de conexão (sucesso, erro da Meta, credenciais faltando e modo de teste), sem chamadas reais à Meta.

### E9.3 — Enviar agora

Envio imediato de uma cobrança agendada (RN22), fora da especificação original e incluído por decisão sua em 18/12/2026.

- Botão "Enviar agora", com confirmação, na tela da cobrança e nas ações da lista, só para cobranças pendentes ainda sem tentativa de envio.
- A data e o horário de envio passam a ser o momento do pedido (no fuso de SP), mesmo fora dos horários fixos, e a cobrança entra na fila pelo mesmo job do envio agendado.
- Sem envio duplicado se o agendador também pegar a cobrança.
- O cadastro continua exigindo data e um dos horários fixos (RN05).

**Pronto quando:** há testes de acesso só com login, do envio agora (tentativa criada e data e horário atualizados), da recusa para cobranças já enviadas, com falha, pagas ou canceladas, e da ausência de envio duplicado pelo agendador.

### E10 — Validação real e go-live

**Depende de V1.**

- Configurar as credenciais reais em produção e registrar o webhook na Meta.
- Criar e submeter o template real pelo Cobriva e confirmar a aprovação como **utilidade**.
- Fazer uma cobrança real de ponta a ponta para um número seu: envio, entrega, leitura, resposta na caixa de entrada e pagamento Pix de valor simbólico.
- Enviar uma cobrança real por e-mail e confirmar que ela chega à caixa de entrada, não ao spam (depende de V2).
- Abrir a página pública pelo botão nos dois canais e pagar pelo QR code ou pelo copia e cola.
- Revisar todos os critérios de aceite da seção 12 do `project.md`.

**Pronto quando:** todos os critérios de aceite estiverem verificados em produção.

### V1 — Validação manual da Meta (você)

1. Criar o app na Meta, a WABA e testar envio e webhook com o número de teste gratuito, se disponível.
2. Comprar e registrar o número dedicado.
3. Guardar _payloads_ reais de webhook para usar como _fixtures_ nas entregas E8 e E9. As _fixtures_ da E8 (`tests/Fixtures/whatsapp/`) foram montadas a partir dos exemplos da documentação da Meta e devem ser trocadas pelas reais antes da E10.

### V2 — Configuração de e-mail (você)

**Concluída em 16/12/2026:** envio pela Zoho e _Reply-To_ no e-mail pessoal.

1. Escolher o provedor de e-mail transacional e o domínio remetente.
2. Configurar SPF e DKIM (e, de preferência, DMARC) no DNS do domínio.
3. Definir o endereço de _Reply-To_ (seu e-mail pessoal).

## 4. Definição de pronto (todas as entregas)

- Critério de pronto da entrega atendido.
- Testes novos e existentes passando contra Postgres.
- Nenhuma chamada real à Meta nos testes.
- Migrations novas, sem alterar migrations de entregas já concluídas.
- Nenhuma funcionalidade fora da entrega e nenhuma dependência nova sem justificativa.
- Documentos atualizados se a entrega revelar algo que contradiga ou complete `project.md` ou `architecture.md`, com sua aprovação.

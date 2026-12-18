# Cobriva — Definição do Projeto

> Versão 1.11 · 16/12/2026 · Status: **aprovada**
> Documento derivado de `docs/idea.md`, que permanece como registro da concepção original.

## 1. Visão geral

O **Cobriva** é uma aplicação pessoal, de usuário único, para cadastrar cobranças avulsas e enviá-las automaticamente, na data e hora programadas, por WhatsApp ou, opcionalmente, por e-mail. O WhatsApp usa a API oficial da Meta, a partir de um número dedicado, e cada mensagem leva um botão "Acessar cobrança" para uma página pública com QR code e Pix Copia e Cola estático. A confirmação do pagamento é manual. As mensagens recebidas dos contatos ficam disponíveis numa caixa de entrada somente leitura.

**Tagline:** Cobranças no automático.

## 2. Problema

Cobrar alguém manualmente exige lembrar a data, redigir a mensagem, gerar o código Pix e enviá-lo no momento certo. O Cobriva elimina esse trabalho repetitivo. O usuário registra a cobrança uma vez, e o envio acontece sozinho no horário definido.

## 3. Público e contexto de uso

- **Usuário:** uma única pessoa, o próprio autor, para uso pessoal.
- **Destinatários:** contatos pessoais cobrados ocasionalmente, em baixo volume.
- **Sem pretensão comercial** nesta fase. A possibilidade de virar SaaS fica registrada apenas como evolução, sem influenciar as decisões do MVP.

## 4. Objetivos do MVP

1. Programar uma cobrança e ter a mensagem com o link de pagamento enviada automaticamente, sem intervenção no momento do envio.
2. Saber se cada mensagem foi enviada, entregue, lida ou falhou (no e-mail, apenas enviada ou falhou).
3. Controlar manualmente quais cobranças foram pagas.
4. Ver o que os contatos responderam sem precisar de outro aplicativo.

## 5. Escopo do MVP

### 5.1 Acesso

- Login de um único usuário, com troca de senha e autenticação em dois fatores (herdadas do starter kit).
- Não há cadastro público, recuperação de senha por e-mail, passkeys, edição de perfil, exclusão de conta nem múltiplos usuários.
- Criação do usuário e recuperação de acesso (redefinir senha, desativar 2FA) são feitas por comando Artisan.
- Após o login, o usuário vai para a lista de cobranças.

### 5.2 Configuração

- Dados do recebedor Pix: tipo e chave Pix, nome e cidade.
- Credenciais da API do WhatsApp (WABA, número, token), do provedor de e-mail e da licença do PrimeVue, além do endereço de _Reply-To_, ficam em **variáveis de ambiente**, não na interface.
- **Horários de envio:** lista de horários fixos do dia em que os envios são processados, sempre dentro do horário comercial (9h às 18h). Valores iniciais: 09h, 12h, 15h e 18h.
- **Log de webhooks (somente leitura):** consulta dos webhooks recebidos da Meta nos últimos 30 dias, com situação (processado, pendente ou com erro) e conteúdo, para depuração. Tem item próprio no menu, separado das configurações, e não tem ações (reprocessar, editar ou apagar).

### 5.3 Contatos

- Cadastro, edição e exclusão de contatos, com **nome**, **telefone** (WhatsApp) e **e-mail** (opcional).

### 5.4 Cobranças

- Campos: **contato** (um único), **canal** (WhatsApp ou e-mail), **valor**, **descrição**, **vencimento**, **data de envio** e **horário de envio**.
- O horário de envio é escolhido entre os horários fixos da configuração. Não existe hora livre. O formulário pode sugerir a data de vencimento como data de envio, sempre editável.
- Cada cobrança gera um **Pix Copia e Cola estático** com o valor, a partir dos dados do recebedor, e um **link público** com token próprio (seção 5.9).
- **Chave Pix da cobrança:** a chave padrão das configurações ou uma **chave específica** (tipo e chave), sempre do próprio usuário, usada só naquela cobrança (RN20).
- Ações:
    - editar ou cancelar antes do envio;
    - reenviar após falha;
    - marcar como paga;
    - cancelar a qualquer momento antes do pagamento.
- Lista de cobranças com filtro por estado.

### 5.5 Envio via WhatsApp

- Uma mensagem por cobrança, enviada automaticamente no horário programado.
- O envio usa o **template ativo** cadastrado no Cobriva (seção 5.6), com os dados da cobrança no corpo e o botão "Acessar cobrança", que leva à página pública.
- Os envios são processados pelo agendador nos horários fixos configurados.
- Os eventos de entrega, leitura e falha são recebidos por webhook.

### 5.6 Templates de mensagem

- Os templates são criados no Cobriva e submetidos à Meta pela API para aprovação.
- Formato fixo e enxuto:
    - categoria sempre **utilidade**;
    - idioma sempre **pt_BR**;
    - corpo de texto e **um botão de URL "Acessar cobrança"**, sem cabeçalho nem mídia. O domínio e o texto do botão são fixos; só o token da cobrança varia.
- Variáveis do corpo (lista fechada): nome do contato, descrição, valor e vencimento. O código Pix não vai na mensagem, apenas na página pública.
- Status acompanhado por webhook: **em análise**, **aprovado**, **rejeitado** e **pausado**, mostrando o motivo quando a Meta informar.
- Um único **template ativo** é usado em todas as cobranças.
- Para alterar o texto de um template aprovado, cria-se uma nova versão, que passa por nova aprovação.

### 5.7 Caixa de entrada (somente leitura)

- Exibe as mensagens de **texto** recebidas no número dedicado.
- Mídias (imagens, PDFs etc.) **não são baixadas nem armazenadas**. Aparecem apenas como indicação do tipo recebido (por exemplo, "Imagem recebida"), com a legenda, se houver.
- Agrupamento por contato, associado pelo telefone. Remetentes não cadastrados aparecem como "não cadastrado".
- Contador de mensagens não lidas.
- Não há resposta pelo aplicativo.

### 5.8 Envio por e-mail

- Canal opcional, escolhido em cada cobrança e disponível só quando o contato tem e-mail.
- O conteúdo vem de um **template Blade fixo no código**, com um **resumo da cobrança** (nome do contato, descrição, valor e vencimento) e o botão "Acessar cobrança" para a página pública. O código Pix não vai no e-mail, apenas na página. Não há cadastro nem aprovação de template para o e-mail.
- Usa o mesmo agendador e os mesmos horários fixos do WhatsApp.
- Sem rastreamento de entrega ou leitura: o estado é só **enviada** ou **falhou**, conforme a resposta do provedor.
- As respostas vão para o e-mail pessoal do usuário (_Reply-To_) e não aparecem na caixa de entrada do Cobriva.

### 5.9 Página pública da cobrança

- Página acessível sem login, pelo link enviado ao contato (por exemplo, `/c/{token}`), com a identidade visual do Cobriva.
- Exibe: nome do recebedor, descrição, valor, vencimento, estado financeiro, **QR code** e **Pix Copia e Cola** com botão de copiar.
- Não exibe telefone nem e-mail do contato.
- O conteúdo varia conforme o estado financeiro (RN18).

## 6. Regras de negócio

**RN01 — Relação 1:1.** Cada cobrança pertence a exatamente um contato. Não há rateio (divisão de uma cobrança entre vários contatos).

**RN02 — Estados independentes.** O estado financeiro e o estado de envio são independentes. Uma mensagem enviada, entregue ou lida não significa que a cobrança foi paga.

**RN03 — Estados financeiros:**

| Estado    | Quando se aplica                                     |
| --------- | ---------------------------------------------------- |
| Pendente  | Estado inicial                                       |
| Vencida   | Pendente após a data de vencimento (estado derivado) |
| Paga      | Marcada manualmente pelo usuário                     |
| Cancelada | Cancelada pelo usuário                               |

**RN04 — Estados de envio:**

| Estado   | Quando se aplica                             |
| -------- | -------------------------------------------- |
| Agendada | Aguardando o horário de envio                |
| Enviada  | Aceita pela API                              |
| Entregue | Confirmada por webhook                       |
| Lida     | Confirmada por webhook                       |
| Falhou   | Recusa da API ou falha informada por webhook |

No canal e-mail, apenas Agendada, Enviada e Falhou se aplicam (RN17).

**RN05 — Envio no futuro.** A combinação de data e horário de envio deve estar no futuro no momento do agendamento. O horário precisa ser um dos horários fixos da configuração. A exceção é o envio imediato (RN22).

**RN06 — Edição.** Uma cobrança só pode ser editada enquanto o envio estiver agendado. Depois do envio, apenas o estado financeiro pode mudar.

**RN07 — Cancelamento.** Cancelar uma cobrança agendada impede o envio. Cancelar uma cobrança já enviada não gera nova mensagem ao contato.

**RN08 — Reenvio.** O reenvio só está disponível para envios com falha e não pode ser feito em cobranças pagas ou canceladas.

**RN09 — Valor.** O valor deve ser maior que zero.

**RN10 — Fuso horário.** Datas e horários são tratados no fuso America/Sao_Paulo.

**RN11 — Associação de mensagens.** Mensagens recebidas são associadas ao contato pelo número de telefone normalizado.

**RN12 — Template ativo.** Existe no máximo um template ativo, e só um template aprovado pode ser ativado. Sem template ativo aprovado, nenhuma cobrança é enviada: a execução registra a falha e o envio pode ser refeito depois.

**RN13 — Versões de template.** Um template aprovado não é editado. Qualquer alteração gera uma nova versão, submetida à Meta, e a versão anterior continua ativa até a nova ser aprovada e ativada.

**RN14 — Template pausado ou reclassificado.** Se a Meta pausar o template ativo ou mudar sua categoria, o status é exibido. Envios com template pausado falham conforme a RN12.

**RN15 — Envios atrasados.** Uma cobrança agendada que não foi processada no horário previsto (por indisponibilidade) é enviada na execução seguinte do agendador.

**RN16 — Canal.** Cada cobrança tem um único canal, WhatsApp ou e-mail, escolhido no cadastro e editável enquanto o envio estiver agendado. O canal e-mail exige que o contato tenha e-mail no momento do agendamento e do envio. Se não tiver, o envio falha.

**RN17 — Estados no e-mail.** No canal e-mail, o envio passa de Agendada para Enviada (aceito pelo provedor) ou Falhou. Não há Entregue nem Lida. O template de WhatsApp (RN12) não se aplica ao e-mail.

**RN18 — Página pública por estado.**

- **Pendente ou vencida:** exibe os dados de pagamento (QR code e copia e cola). Cobranças vencidas continuam pagáveis.
- **Paga:** exibe "Cobrança paga", sem dados de pagamento.
- **Cancelada:** exibe "Cobrança cancelada", sem dados de pagamento.
- **Token inválido:** página neutra, sem revelar se a cobrança existe.

**RN19 — Token público.** Cada cobrança tem um token aleatório, longo e impossível de adivinhar, gerado na criação e nunca alterado. A página pública não é indexada por buscadores e tem limite de acessos por minuto.

**RN20 — Chave específica.** A chave específica passa pela mesma validação e normalização por tipo da chave padrão. O nome e a cidade do recebedor vêm sempre das configurações, porque a chave específica é sempre do próprio usuário. A tela da cobrança indica claramente quando uma chave específica está em uso.

**RN21 — Payload fixo.** O código Pix é gerado ao salvar a cobrança e não muda depois. Alterar a chave padrão ou os dados do recebedor nas configurações não afeta cobranças existentes. Só a edição da própria cobrança, permitida enquanto o envio estiver agendado (RN06), gera um novo código.

**RN22 — Envio imediato.** Uma cobrança agendada (pendente e sem tentativas de envio) pode ser enviada na hora, sem esperar o horário previsto. A data e o horário de envio passam a ser o momento do pedido, sem exigir um dos horários fixos nem a janela do agendador. Depois disso, valem as mesmas regras do envio agendado (RN12, RN16 e RN17).

## 7. Fora do escopo do MVP (evoluções possíveis)

São possibilidades, não compromissos:

- Cobranças recorrentes.
- Lembretes antes e depois do vencimento.
- Responder mensagens pela caixa de entrada.
- Notificação de mensagem nova (e-mail ou push).
- Coexistência do número com o WhatsApp Business app.
- Visualização ou armazenamento de mídias recebidas.
- Escolha de template por cobrança.
- Templates com cabeçalho, mídia, botões adicionais ou outras categorias e idiomas.
- Registro de visualização da página pública.
- Lista de chaves Pix salvas para escolher na cobrança, incluindo chaves de outros titulares.
- Envio em hora livre (fora dos horários fixos).
- Dashboard financeiro e indicadores.
- Outros canais além de WhatsApp e e-mail.
- Rastreamento de entrega e leitura de e-mail, e respostas de e-mail na caixa de entrada.
- Edição do texto do e-mail pela interface.
- Multiusuário / SaaS.

## 8. Descartado nesta fase

- Integração com PSP ou banco.
- Pix dinâmico e o botão nativo de pagamento Pix do WhatsApp, que exige Pix dinâmico.
- Confirmação automática de pagamento.
- Bibliotecas e serviços não oficiais de WhatsApp (Baileys, Evolution API, WasenderAPI e similares). A Wasender foi reavaliada como alternativa sem templates e descartada por risco de banimento, estabilidade e acesso de terceiros às mensagens. A API oficial também é preferida pela experiência de integração.

## 9. Premissas

- O uso é pessoal, de um único usuário e com baixo volume.
- O número de WhatsApp é dedicado ao Cobriva e não será usado em nenhum app de WhatsApp a princípio.
- A conciliação do pagamento é manual (por exemplo, conferindo o extrato).
- A simplicidade e a utilidade prática têm prioridade sobre a abrangência.
- A implementação será majoritariamente delegada a agentes de IA. As referências para esse trabalho são este documento, `docs/architecture.md`, `docs/implementation-plan.md`, `docs/styleguide.md` e `.ai/guidelines/cobriva.md`.

## 10. Dependências

- Conta Meta Business com WhatsApp Business Account (WABA) e número dedicado.
- Template criado no Cobriva e aprovado pela Meta na categoria **utilidade**.
- Laravel Cloud com agendador nativo e **scale to zero**: o ambiente dorme quando ocioso e acorda sozinho para as tarefas agendadas, para a fila e para requisições HTTP (webhooks e página pública). O tempo de suspensão precisa ser menor que o intervalo entre execuções do agendador.
- Endpoint HTTPS público para receber webhooks (status de mensagens, status de templates e mensagens recebidas).
- Banco Postgres gerenciado (Neon).
- Provedor de envio de e-mail transacional e domínio com SPF e DKIM configurados.
- Domínio próprio e estável para o link da página pública (o domínio fica fixo no template aprovado pela Meta).
- Licença Community gratuita do PrimeVue (chave renovada anualmente).

## 11. Riscos

| Risco                                                    | Impacto                                                           | Mitigação                                                                                                                |
| -------------------------------------------------------- | ----------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| Template reclassificado como marketing                   | Custo por mensagem cerca de 9 vezes maior                         | Texto neutro e transacional, sem tom promocional                                                                         |
| Rejeição, pausa ou reclassificação do template pela Meta | Envios bloqueados ou mais caros                                   | Status do template visível no Cobriva; nova versão submetida; reenvio manual                                             |
| Ambiente que não dorme (tarefas frequentes demais)       | Custo maior que o esperado                                        | Tarefas agendadas só no horário comercial; tempo de suspensão menor que o intervalo entre elas                           |
| Latência ao acordar o ambiente                           | Primeira requisição (página pública, webhook) um pouco mais lenta | Aceitável para o uso; a Meta reenvia webhooks que falharem                                                               |
| Mudanças de preço ou de regras da Meta                   | Custo ou comportamento inesperado                                 | Volume baixo; revisar as regras antes da implantação                                                                     |
| Indisponibilidade do servidor ou do agendador            | Cobrança não enviada no horário                                   | Envios atrasados processados na execução seguinte (RN15); estado visível                                                 |
| Pix estático sem identificação automática                | Conciliação apenas manual                                         | Aceito por premissa; a descrição ajuda a identificar o pagamento                                                         |
| Chave específica digitada errado                         | Pagamento vai para outra pessoa                                   | Validação por tipo; indicação clara da chave específica; conferência do titular pelo QR da página pública antes do envio |
| E-mail de cobrança classificado como spam                | Contato não vê a cobrança                                         | Domínio autenticado (SPF/DKIM), provedor transacional e texto neutro                                                     |
| Link de pagamento visto como golpe                       | Contato não abre a cobrança                                       | Aviso prévio ao contato; domínio próprio; mensagem com os dados da cobrança no corpo                                     |
| Exposição de dados pela página pública                   | Terceiros com o link veem valor e descrição                       | Token impossível de adivinhar, sem dados de contato, `noindex` e limite de acessos                                       |
| Mudança de domínio                                       | Links e template param de funcionar                               | Domínio estável; trocar o domínio exige nova versão do template                                                          |
| Licença do PrimeVue expirada                             | Aviso de licença na interface                                     | Renovação anual da Community License registrada como tarefa recorrente                                                   |
| Dados pessoais de terceiros                              | Exposição de nome e telefone                                      | Acesso autenticado; ponto crítico (LGPD) se houver evolução para SaaS                                                    |

## 12. Critérios de aceite do MVP

1. Um template criado no Cobriva é submetido à Meta, tem o status atualizado e, depois de aprovado, pode ser ativado.
2. Uma cobrança agendada é enviada automaticamente no horário fixo escolhido, usando o template ativo, com valor, descrição, vencimento e o botão "Acessar cobrança".
3. Pagar pelo QR code ou pelo copia e cola da página pública credita o valor correto na chave configurada.
4. Os estados de envio são atualizados conforme os webhooks.
5. O usuário consegue marcar a cobrança como paga, cancelar, editar antes do envio e reenviar após falha.
6. Mensagens de texto enviadas por contatos aparecem na caixa de entrada. Mídias aparecem como indicação do tipo recebido.
7. Uma cobrança com canal e-mail é enviada no horário fixo escolhido, chega na caixa de entrada do contato (não no spam) e tem o estado Enviada ou Falhou.
8. A página pública exibe o conteúdo correto para cada estado financeiro e para token inválido (RN18).

## 13. Decisões técnicas

| Tema              | Decisão                                                                                                      |
| ----------------- | ------------------------------------------------------------------------------------------------------------ |
| Backend           | Laravel                                                                                                      |
| Frontend          | Inertia.js + Vue                                                                                             |
| Componentes de UI | PrimeVue 5 (Community License gratuita), com tema derivado dos tokens do `docs/styleguide.md` (sem Tailwind) |
| E-mail            | Mailable do Laravel com template Blade e provedor transacional                                               |
| QR code           | Gerado no servidor como SVG (biblioteca PHP)                                                                 |
| Hospedagem        | Laravel Cloud                                                                                                |
| Banco de dados    | Postgres: Neon em produção e Postgres local em desenvolvimento                                               |
| Agendamento       | Agendador nativo do Laravel Cloud, com scale to zero (o ambiente acorda para as tarefas)                     |

- **Diretrizes de interface** (cores de estado, componentes, tom e formatos): definidas durante a implementação, não em documento prévio.

### Decisões em aberto

- Validação prática da Cloud API (número, template de utilidade, envio e webhook).

A arquitetura e o modelo de dados estão aprovados em `docs/architecture.md`.

## 14. Documentos relacionados

- `docs/idea.md`: concepção original (registro histórico, não alterar).
- `docs/styleguide.md`: fundamentos visuais (marca, cores, tipografia e espaçamento). Não define telas nem escopo.
- `docs/architecture.md`: arquitetura e modelo de dados.
- `docs/implementation-plan.md`: entregas e critérios de pronto.
- `.ai/guidelines/cobriva.md`: diretrizes do projeto para agentes de IA, incluídas pelo Laravel Boost no `AGENTS.md` gerado.

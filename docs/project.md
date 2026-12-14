# Cobriva — Definição do Projeto

> Versão 1.4 · 14/12/2026 · Status: **aprovada**
> Documento derivado de `docs/idea.md`, que permanece como registro da concepção original.

## 1. Visão geral

O **Cobriva** é uma aplicação pessoal, de usuário único, para cadastrar cobranças avulsas e enviá-las automaticamente, na data e hora programadas, por WhatsApp. O envio usa a API oficial da Meta, a partir de um número dedicado, e cada mensagem leva um código Pix Copia e Cola estático. A confirmação do pagamento é manual. As mensagens recebidas dos contatos ficam disponíveis numa caixa de entrada somente leitura.

**Tagline:** Cobranças no automático.

## 2. Problema

Cobrar alguém manualmente exige lembrar a data, redigir a mensagem, gerar o código Pix e enviá-lo no momento certo. O Cobriva elimina esse trabalho repetitivo. O usuário registra a cobrança uma vez, e o envio acontece sozinho no horário definido.

## 3. Público e contexto de uso

- **Usuário:** uma única pessoa, o próprio autor, para uso pessoal.
- **Destinatários:** contatos pessoais cobrados ocasionalmente, em baixo volume.
- **Sem pretensão comercial** nesta fase. A possibilidade de virar SaaS fica registrada apenas como evolução, sem influenciar as decisões do MVP.

## 4. Objetivos do MVP

1. Programar uma cobrança e ter a mensagem com Pix enviada automaticamente, sem intervenção no momento do envio.
2. Saber se cada mensagem foi enviada, entregue, lida ou falhou.
3. Controlar manualmente quais cobranças foram pagas.
4. Ver o que os contatos responderam sem precisar de outro aplicativo.

## 5. Escopo do MVP

### 5.1 Acesso

- Login de um único usuário, com troca de senha e autenticação em dois fatores (herdadas do starter kit).
- Não há cadastro público, recuperação de senha por e-mail, passkeys, edição de perfil, exclusão de conta nem múltiplos usuários.
- Criação do usuário e recuperação de acesso (redefinir senha, desativar 2FA) são feitas por comando Artisan.
- Após o login, o usuário vai para a lista de cobranças.

### 5.2 Configuração

- Dados do recebedor Pix: chave Pix, nome e cidade.
- Credenciais e identificadores da API do WhatsApp (WABA, número, token).
- **Horários de envio:** lista de horários fixos do dia em que os envios são processados, sempre dentro do horário comercial (9h às 18h). Valores iniciais: 09h, 12h, 15h e 18h.

### 5.3 Contatos

- Cadastro, edição e exclusão de contatos, com **nome** e **telefone** (WhatsApp).

### 5.4 Cobranças

- Campos: **contato** (um único), **valor**, **descrição**, **vencimento**, **data de envio** e **horário de envio**.
- O horário de envio é escolhido entre os horários fixos da configuração. Não existe hora livre. O formulário pode sugerir a data de vencimento como data de envio, sempre editável.
- Cada cobrança gera um **Pix Copia e Cola estático** com o valor, a partir dos dados do recebedor.
- Ações:
    - editar ou cancelar antes do envio;
    - reenviar após falha;
    - marcar como paga;
    - cancelar a qualquer momento antes do pagamento.
- Lista de cobranças com filtro por estado.

### 5.5 Envio via WhatsApp

- Uma mensagem por cobrança, enviada automaticamente no horário programado.
- O envio usa o **template ativo** cadastrado no Cobriva (seção 5.6), com o código Pix no corpo da mensagem.
- Os envios são processados pelo agendador nos horários fixos configurados.
- Os eventos de entrega, leitura e falha são recebidos por webhook.

### 5.6 Templates de mensagem

- Os templates são criados no Cobriva e submetidos à Meta pela API para aprovação.
- Formato fixo e enxuto:
    - categoria sempre **utilidade**;
    - idioma sempre **pt_BR**;
    - apenas corpo de texto, sem cabeçalho, botões ou mídia.
- Variáveis disponíveis (lista fechada): nome do contato, descrição, valor, vencimento e código Pix.
- Status acompanhado por webhook: **em análise**, **aprovado**, **rejeitado** e **pausado**, mostrando o motivo quando a Meta informar.
- Um único **template ativo** é usado em todas as cobranças.
- Para alterar o texto de um template aprovado, cria-se uma nova versão, que passa por nova aprovação.

### 5.7 Caixa de entrada (somente leitura)

- Exibe as mensagens de **texto** recebidas no número dedicado.
- Mídias (imagens, PDFs etc.) **não são baixadas nem armazenadas**. Aparecem apenas como indicação do tipo recebido (por exemplo, "Imagem recebida"), com a legenda, se houver.
- Agrupamento por contato, associado pelo telefone. Remetentes não cadastrados aparecem como "não cadastrado".
- Contador de mensagens não lidas.
- Não há resposta pelo aplicativo.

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

**RN05 — Envio no futuro.** A combinação de data e horário de envio deve estar no futuro no momento do agendamento. O horário precisa ser um dos horários fixos da configuração.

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

## 7. Fora do escopo do MVP (evoluções possíveis)

São possibilidades, não compromissos:

- Cobranças recorrentes.
- Lembretes antes e depois do vencimento.
- Responder mensagens pela caixa de entrada.
- Notificação de mensagem nova (e-mail ou push).
- Coexistência do número com o WhatsApp Business app.
- Visualização ou armazenamento de mídias recebidas.
- Escolha de template por cobrança.
- Templates com cabeçalho, botões, mídia ou outras categorias e idiomas.
- Envio em hora livre (fora dos horários fixos).
- Dashboard financeiro e indicadores.
- Outros canais de comunicação.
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
- A implementação será majoritariamente delegada a agentes de IA. Este documento e o styleguide são as referências para esse trabalho.

## 10. Dependências

- Conta Meta Business com WhatsApp Business Account (WABA) e número dedicado.
- Template criado no Cobriva e aprovado pela Meta na categoria **utilidade**.
- Laravel Cloud com agendador nativo e **hibernação desligada**, já que com ela ligada o agendador e os workers não executam.
- Endpoint HTTPS público para receber webhooks (status de mensagens, status de templates e mensagens recebidas).
- Banco Postgres gerenciado (Neon).

## 11. Riscos

| Risco                                                    | Impacto                                       | Mitigação                                                                                               |
| -------------------------------------------------------- | --------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| Template reclassificado como marketing                   | Custo por mensagem cerca de 9 vezes maior     | Texto neutro e transacional, sem tom promocional                                                        |
| Rejeição, pausa ou reclassificação do template pela Meta | Envios bloqueados ou mais caros               | Status do template visível no Cobriva; nova versão submetida; reenvio manual                            |
| Custo contínuo do ambiente sempre ativo                  | Gasto mensal fixo, mesmo com poucas cobranças | Conferir o plano; alternativa: hibernação com gatilho externo protegido por token nos horários de envio |
| Mudanças de preço ou de regras da Meta                   | Custo ou comportamento inesperado             | Volume baixo; revisar as regras antes da implantação                                                    |
| Indisponibilidade do servidor ou do agendador            | Cobrança não enviada no horário               | Envios atrasados processados na execução seguinte (RN15); estado visível                                |
| Pix estático sem identificação automática                | Conciliação apenas manual                     | Aceito por premissa; a descrição ajuda a identificar o pagamento                                        |
| Dados pessoais de terceiros                              | Exposição de nome e telefone                  | Acesso autenticado; ponto crítico (LGPD) se houver evolução para SaaS                                   |

## 12. Critérios de aceite do MVP

1. Um template criado no Cobriva é submetido à Meta, tem o status atualizado e, depois de aprovado, pode ser ativado.
2. Uma cobrança agendada é enviada automaticamente no horário fixo escolhido, usando o template ativo, com valor, descrição, vencimento e um Pix Copia e Cola válido.
3. Pagar o código Pix enviado credita o valor correto na chave configurada.
4. Os estados de envio são atualizados conforme os webhooks.
5. O usuário consegue marcar a cobrança como paga, cancelar, editar antes do envio e reenviar após falha.
6. Mensagens de texto enviadas por contatos aparecem na caixa de entrada. Mídias aparecem como indicação do tipo recebido.

## 13. Decisões técnicas

| Tema              | Decisão                                                                       |
| ----------------- | ----------------------------------------------------------------------------- |
| Backend           | Laravel                                                                       |
| Frontend          | Inertia.js + Vue                                                              |
| Componentes de UI | PrimeVue, com tema derivado dos tokens do `docs/styleguide.md` (sem Tailwind) |
| Hospedagem        | Laravel Cloud                                                                 |
| Banco de dados    | Postgres: Neon em produção e Postgres local em desenvolvimento                |
| Agendamento       | Agendador nativo do Laravel Cloud, com hibernação desligada                   |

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

# Cobriva — Style Guide

> Versão 2.1 · 14/12/2026 · Fundamentos visuais

Este guia define apenas os **fundamentos visuais**: marca, cores, tipografia, espaçamento e forma. Ele não define telas, funcionalidades, componentes nem regras de produto. O escopo está em `docs/project.md`.

## 1. Marca

**Nome:** Cobriva (provisório)

**Tagline:** Cobranças no automático.

**Mensagem complementar:** Organize. Automatize. Receba.

**Personalidade:** moderna, confiável, objetiva, acessível e tecnológica.

A marca não deve parecer uma instituição bancária, uma empresa de recuperação de dívidas ou uma extensão do WhatsApp.

**Direção visual:** minimalista, limpa, com aparência de produto digital financeiro. A identidade é independente dos canais de comunicação e dos meios de pagamento.

## 2. Logotipo

### Conceito

Uma letra **C** estilizada, combinada com um balão de mensagem e uma indicação sutil de movimento ou avanço. A silhueta deve ser simples, reconhecível e legível em tamanhos pequenos. O símbolo não pode ter semelhança direta com a marca do WhatsApp.

### Variações

| Variação                         | Uso                                              |
| -------------------------------- | ------------------------------------------------ |
| Horizontal (símbolo + `Cobriva`) | Quando houver largura disponível                 |
| Símbolo isolado                  | Espaços reduzidos, favicon e ícone do aplicativo |
| Positiva                         | Fundos claros                                    |
| Negativa                         | Fundos escuros                                   |
| Monocromática                    | Contextos com restrição de cores                 |

### Regras

- Wordmark em Manrope, peso 700, com a grafia `Cobriva`.
- Símbolo em `brand.primary`. Em fundo escuro, usar `brand.light` ou branco, conforme o contraste.
- Área de proteção mínima: 25% da altura do símbolo em cada lado.
- Altura mínima: 24 px para o logotipo horizontal e 16 px para o símbolo, desde que legível.
- Não distorcer, rotacionar nem aplicar sombras, gradientes ou efeitos.
- Entregar em SVG, mais favicon em SVG/ICO. PNG de 192 e 512 px só se houver suporte a PWA.

**Estado:** o conceito é uma proposta de trabalho e o desenho vetorial definitivo ainda precisa ser produzido. A referência anterior com o nome _CobraZap_ não deve ser usada.

## 3. Cores

### 3.1 Identidade

| Token           | HEX       | Uso                                 |
| --------------- | --------- | ----------------------------------- |
| `brand.primary` | `#0F766E` | Cor principal da marca (tema claro) |
| `brand.light`   | `#14B8A6` | Destaques e elementos gráficos      |
| `brand.dark`    | `#134E4A` | Marca em superfícies escuras        |
| `brand.accent`  | `#5EEAD4` | Destaques pontuais (tema escuro)    |
| `brand.tint`    | `#F0FDFA` | Superfícies suaves de destaque      |
| `brand.ink`     | `#0F172A` | Texto principal                     |
| `brand.canvas`  | `#F8FAFC` | Fundo geral (tema claro)            |

### 3.2 Escala primária

| Tom | HEX       |
| --- | --------- |
| 50  | `#F0FDFA` |
| 100 | `#CCFBF1` |
| 200 | `#99F6E4` |
| 300 | `#5EEAD4` |
| 400 | `#2DD4BF` |
| 500 | `#14B8A6` |
| 600 | `#0D9488` |
| 700 | `#0F766E` |
| 800 | `#115E59` |
| 900 | `#134E4A` |
| 950 | `#042F2E` |

### 3.3 Tokens semânticos

O tema claro é o padrão. O tema escuro fica definido para uso futuro.

| Token           | Claro     | Escuro    |
| --------------- | --------- | --------- |
| `background`    | `#F8FAFC` | `#0F172A` |
| `surface`       | `#FFFFFF` | `#1E293B` |
| `surface-muted` | `#F1F5F9` | `#273449` |
| `border`        | `#E2E8F0` | `#334155` |
| `input-border`  | `#64748B` | `#64748B` |
| `text`          | `#0F172A` | `#F8FAFC` |
| `text-muted`    | `#475569` | `#CBD5E1` |
| `primary`       | `#0F766E` | `#5EEAD4` |
| `primary-hover` | `#115E59` | `#99F6E4` |
| `on-primary`    | `#FFFFFF` | `#042F2E` |
| `focus`         | `#0F766E` | `#5EEAD4` |

### 3.4 Cores de feedback

Texto e fundo de cada família:

| Família    | Referência | Claro                 | Escuro                |
| ---------- | ---------- | --------------------- | --------------------- |
| Sucesso    | `#16A34A`  | `#166534` / `#DCFCE7` | `#86EFAC` / `#14532D` |
| Atenção    | `#D97706`  | `#92400E` / `#FEF3C7` | `#FCD34D` / `#451A03` |
| Erro       | `#DC2626`  | `#991B1B` / `#FEE2E2` | `#FCA5A5` / `#450A0A` |
| Neutro     | `#64748B`  | `#334155` / `#E2E8F0` | `#CBD5E1` / `#334155` |
| Informação | `#2563EB`  | `#1E40AF` / `#DBEAFE` | `#93C5FD` / `#172554` |

As combinações de texto e fundo devem atender ao contraste mínimo WCAG AA: 4,5:1 para texto normal e 3:1 para texto grande.

## 4. Tipografia

- **Manrope:** marca e títulos, pesos 600 e 700.
- **Inter:** textos de interface, pesos 400, 500 e 600.
- **Monoespaçada do sistema** (`ui-monospace, monospace`): códigos técnicos.
- Fallback: `system-ui, sans-serif`.
- Números (valores, datas, colunas) usam `font-variant-numeric: tabular-nums`.

| Papel              | Tamanho / entrelinha | Peso    |
| ------------------ | -------------------- | ------- |
| Título principal   | 28 / 36 px           | 700     |
| Título de seção    | 20 / 28 px           | 600     |
| Título de bloco    | 16 / 24 px           | 600     |
| Número em destaque | 28 / 36 px           | 700     |
| Texto padrão       | 14 / 20 px           | 400     |
| Label e botão      | 14 / 20 px           | 500–600 |
| Texto auxiliar     | 12 / 16 px           | 400     |

Na implementação, usar unidades relativas (`rem`).

## 5. Espaçamento e forma

- **Grid de 4 px:** 4, 8, 12, 16, 20, 24, 32, 40 e 48.
- **Margem da área de conteúdo:** 24–32 px no desktop e 16 px no mobile.
- **Blocos agrupados:** padding de 16–24 px e espaçamento de 16–24 px entre eles.
- **Bordas:** 1 px, discretas. Sombras leves apenas quando forem necessárias para a hierarquia.
- **Raio:** 6 px (elementos pequenos), 8 px (controles), 12 px (cards) e 16 px (diálogos).
- **Breakpoints de referência:** 640, 768, 1024 e 1280 px.

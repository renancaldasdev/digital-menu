# Cardápio Digital

Design system do cardápio digital para delivery: as telas que o cliente usa no celular e o painel que o lojista usa no computador. A direção visual é "clássica e apetitosa": fundo creme, texto marrom escuro, uma única cor de marca vermelho-tijolo e muito espaço para foto de comida.

## Princípios

- **Comida primeiro.** A foto do produto é o elemento mais importante da tela. Quando a loja não tem foto, o espaço mostra `sand` com a legenda "Foto".
- **Um toque, um objetivo.** Todo controle tocável tem pelo menos 44px (`touch-min`). A ação principal da tela fica na base, na barra do carrinho (`control-lg`, 56px).
- **A loja troca só a cor da marca.** `brand` é o único token que cada loja personaliza. Todo o resto é fixo, para que qualquer cardápio pareça familiar.
- **Lido no sol, com uma mão.** Contraste mínimo de 4,5:1 em todo texto e fontes a partir de 13px.

## Conteúdo

- Português do Brasil, tratamento direto por "você", frases curtas.
- Botões começam com verbo: "Adicionar", "Ver carrinho", "Finalizar pedido", "Aceitar".
- Preço sempre como `R$ 42,00`, com vírgula. Use "a partir de" quando o produto tem tamanhos ou opções.
- Status do pedido, nesta ordem: Novo pedido, Em preparo, Saiu para entrega, Entregue. Fora do fluxo: Cancelado.
- Mensagens de erro e de vazio dizem o que aconteceu e o que fazer: "Loja fechada agora. Abre às 18h."
- Sem emoji e sem pontos de exclamação em mensagens de erro.

## Cor

Uma cor de marca sobre neutros quentes. Os tokens estão em `tokens.json`; as regras de uso:

| Papel           | Tokens                                                                            |
| --------------- | --------------------------------------------------------------------------------- |
| Fundo da tela   | `canvas`                                                                          |
| Cards, campos   | `surface` com borda `line`                                                        |
| Texto           | `ink`; secundário `ink-muted`; sobre chip `ink-chip`                              |
| Ação e destaque | `brand` com texto `on-brand`; fundo suave `brand-tint` com texto `brand-tint-ink` |
| Estados         | `success-*`, `warning-*`, `info-*`, `danger-*`, sempre o par `-bg` com `-ink`     |
| Foco            | `focus`, anel de 3px com 2px de distância                                         |

`brand` aparece em no máximo uma ação principal por tela, mais a categoria ativa. Nunca use cor sozinha para indicar status: o chip sempre leva texto.

## Tipografia

Plus Jakarta Sans, nos pesos 400 a 800, carregada pelo Google Fonts. Estilos em `type.groups`: `display` (28px), `title-lg` (20px, nome da loja), `title` (18px, seções), `product-name` (16px), `body` e `body-strong` (14px), `caption` (13px, descrições), `label` (12.5px, chips) e `micro` (11px, legendas de foto). Títulos usam peso 800, preços e botões 700.

## Espaçamento, raios e sombras

Escala de 4px (`space-1` a `space-12`). A margem lateral das telas do cliente é `space-4`. Raios: `radius-pill` para botões, chips e categorias; `radius-lg` para foto e logo; `radius-xl` para cards; `radius-full` para o botão redondo de adicionar. Sombras são raras: `shadow-card` só no painel do lojista, `shadow-sheet` só na folha de produto.

## Imagens

Foto de produto em miniatura quadrada de 92px (`radius-lg`) nas listas e em 4:3 nas grades. Capa da loja com 150px de altura no celular. Fotos sempre com texto alternativo curto ("Pizza Margherita"). Logo em quadrado de 56px com `radius-lg`.

## Ícones

SVG inline, traço de 2 a 2,5px, pontas arredondadas, 18 a 20px, cor `currentColor`. Botões só com ícone levam `aria-label`. Não use emoji.

## Componentes

| Componente   | Para que serve                                                                     |
| ------------ | ---------------------------------------------------------------------------------- |
| `Button`     | Botão primário, secundário, de texto, o redondo de adicionar e a barra do carrinho |
| `Chip`       | Informação rápida (tempo, taxa) e status do pedido                                 |
| `Selectors`  | Seletor Entrega/Retirada e pílulas de categoria                                    |
| `ProductRow` | Linha de produto com descrição, preço, foto e botão de adicionar                   |
| `OrderCard`  | Card de pedido do painel do lojista                                                |

Cada um tem guia em `components/<Nome>/README.md` e prévia ao vivo.

## Como usar

Carregue `tokens.css` e depois `components/bundle.css`, mais a fonte:

```html
<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
/>
<button class="cd-btn cd-btn--primary">Finalizar pedido</button>
```

Para trocar a cor de uma loja, sobrescreva só `--brand` (e `--brand-tint`, `--brand-tint-ink` se usar). Confira que `on-brand` continue com 4,5:1 sobre a nova cor.

## Acessibilidade

- Texto com 4,5:1 de contraste (3:1 a partir de 24px) sobre o fundo em que aparece.
- Controles com no mínimo 44px e anel de foco visível.
- Use `<button>`, `<a>` e `<input>` reais, com `<label>`.
- Status nunca depende só de cor.

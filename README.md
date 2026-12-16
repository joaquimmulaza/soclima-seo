# Soclima SEO

Plugin WordPress do soclima.com para as correções de SEO que dependem do tema Constructo.
Funciona em PHP 7.4 e atualiza-se a partir deste repositório (Plugin Update Checker, ramo `main`).

## Um H1 por página

Problema (Dez 2026): 59 das 186 URLs do sitemap tinham vários H1 e a página inicial não tinha nenhum.

- O tema põe sempre o título num `<h1>` dentro do banner `.page-heading`, mas esse banner está
  escondido pelo CSS Adicional (`body .page-heading h1 { display:none !important }`).
- Nas listagens, o tema usa `<h1>` no título de cada cartão.

O que o plugin faz ao HTML final:

| Tipo de página | H1 que fica | O que muda |
|---|---|---|
| Listagens (categorias, tags, portfólio, /ennews/) | o do banner (escondido); se estiver vazio, recebe o nome do arquivo | títulos dos cartões passam a `h2.sc-was-h1` |
| Páginas, posts, obras, 404 com H1 no conteúdo | o primeiro H1 visível do conteúdo | o do banner passa a `div.sc-banner-title` (continua escondido); os outros H1 passam a `h2.sc-was-h1` |
| Páginas sem H1 no conteúdo | o do banner | nada |

Para o aspeto não mudar, o plugin copia todas as regras CSS escritas para `h1` (tema, Elementor,
WPBakery, CSS Adicional, `<style>` na página) para `h2.sc-was-h1` e põe a cópia logo a seguir à
folha original. Os ficheiros locais são lidos do disco e a cópia fica em cache até o ficheiro mudar.
Scripts, estilos e comentários não são alterados.

Modos (Ferramentas → Soclima SEO): **Desligado**, **Pré-visualização** (só administradores
com sessão iniciada) e **Ligado**. Ao mudar de modo, a cache do WP Rocket é limpa.

A página inicial (PT e EN) não depende do plugin: o título "Soclima - empresa líder no sector de
climatização em Angola." passou de H2 a H1 no Elementor.

## Sitemap

Tira do `marcas-sitemap.xml` os 4 termos antigos da taxonomia "Marca" que dão 404
(IDs 36, 52, 53, 54). `/marcas/toshiba/` abre e fica.

## Testes

`php tests/test-h1.php <pasta com páginas .html guardadas>` conta os H1 antes e depois.

## Redirecionamentos 301 de duplicados

Lista aprovada em Dez 2026 em `includes/class-soclima-seo-redirects.php`: artigos copiados (Torre BAI,
Seminário VRF Toshiba, Encontro Carrier), páginas inglesas de 2015 marcadas como PT, `/toshiba-2/`,
`/home-2/`, `/kaimann/`, a obra Kianda antiga e as 7 obras inglesas que passaram para `/en/portfolio/`.
Tem modo próprio (Desligado / Pré-visualização / Ligado). As versões retiradas ficam em rascunho, não no lixo.

### URLs novos (Dez 2026, versão 0.4.0)

- `/soclima-service/` → `/soclima-manutencao/` (a página Soclima Serviços passou a Soclima Manutenção)
- `/en/soclima-service/` → `/en/soclima-maintenance/`
- `/faq/` → `/perguntas-frequentes/`

Só se publica esta versão depois de as páginas novas estarem publicadas com esses URLs; antes disso,
os URLs antigos iam dar a uma página 404.

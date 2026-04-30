# exame-core

Plugin "core" do projeto **Exame** para uso como CMS headless (WordPress + ACF + REST + Webhooks + Search).

Organiza o código em **infraestrutura reutilizável** e **módulos por CPT**, mantendo o tema limpo e sem dependência de snippets (ex.: WPCode).

---

## Dependências

- [ACF Pro](https://www.advancedcustomfields.com/pro/) — campos customizados e Local JSON
- [Scry Search](https://wordpress.org/plugins/scry-search/) — indexação no Meilisearch
- [Rank Math SEO](https://rankmath.com/) — metadados SEO (opcional, integração via `infra/rank-math-seo.php`)

---

## Estrutura

```
exame-core/
  exame-core.php             # Bootstrap do plugin
  includes/
    loader.php               # Orquestrador de carregamento

    infra/
      constants.php          # Constantes globais
      utils.php              # Helpers genéricos
      http.php               # Cliente HTTP / webhook sender
      rest.php               # Helpers de resposta REST
      rank-math-seo.php      # Integração Rank Math
      algolia.php            # Integração Algolia
      meilisearch.php        # Integração Meilisearch (Scry Search)
      webhooks-store.php     # CRUD de webhooks no banco

    acf/
      json.php               # ACF Local JSON (save/load path)
      groups/
        portfolio.php        # Grupo de campos do CPT Portfolio

    admin/
      editor.php             # Customizações do editor
      webhooks-pages.php     # Página de admin de webhooks
      webhooks-ajax.php      # Handlers AJAX de webhooks
      webhooks-actions.php   # Actions WordPress de webhooks

    cpts/
      portfolio/
        config.php           # Metadados do CPT
        register.php         # Registro do post type
        taxonomies.php       # Registro de taxonomias
        payload.php          # Montagem do payload de indexação/webhook
        rest/
          handlers.php       # Callbacks REST
          routes.php         # Registro de rotas REST
        webhooks/
          handlers.php       # Envio de webhooks
          hooks.php          # Eventos WordPress → handler

    assets/
      admin/
        webhooks-admin.js
        webhooks-dialog.css
        webhooks-dialog.js
```

---

## Infra

### `exame-core.php`
Bootstrap do plugin. Define constantes base (`EXAME_CORE_PATH`, `EXAME_CORE_URL`, `EXAME_CORE_VERSION`), carrega o loader e registra os hooks de ativação/desativação.

Não contém regra de negócio — só "liga o plugin".

### `includes/loader.php`
Orquestrador de carregamento. Inclui a infra na ordem correta, os ACF groups e auto-descobre módulos em `includes/cpts/*`.

### `infra/constants.php`
Constantes globais reutilizáveis (ex.: `EXAME_REST_URL_PREFIX`).

Configurações de ambiente (URLs, tokens) devem ficar no `wp-config.php`.

### `infra/utils.php`
Helpers genéricos sem acoplamento a CPT específico.

### `infra/http.php`
Centraliza o envio de requisições HTTP. Evita duplicar `wp_remote_post()` em cada módulo.

### `infra/rest.php`
Helpers de resposta e paginação para as rotas REST.

### `infra/algolia.php`
Integração com Algolia — filtros e customizações de indexação.

### `infra/meilisearch.php`
Integração com Meilisearch via Scry Search. Usa o filtro `scry_ms_index_prepare_document` para adicionar dados de taxonomias ao índice (o Scry Search não indexa taxonomias automaticamente). Garante que o campo `taxonomy_names` entre nos `searchableAttributes` do índice via hooks do Scry Search.

### `infra/webhooks-store.php`
CRUD de webhooks persistidos no banco (custom table ou options).

### `admin/webhooks-*.php`
Interface de administração de webhooks: página no menu do WordPress, handlers AJAX e actions que disparam o envio.

---

## Módulos CPT

Cada CPT vive em `includes/cpts/{nome}/` e é auto-descoberto pelo loader.

### `config.php`
Retorna um array com os metadados do CPT (post type, slug, labels, flags de REST e webhook).

### `register.php`
Registra o post type via `register_post_type()` no hook `init`.

### `taxonomies.php`
Registra as taxonomias do CPT via `register_taxonomy()`.

### `payload.php`
Monta o payload padronizado usado tanto pelo webhook quanto pela indexação no search.

### `rest/handlers.php`
Callbacks que executam a lógica das rotas REST (query, mapeamento de campos, resposta).

### `rest/routes.php`
Registra as rotas REST via `register_rest_route()` no hook `rest_api_init`. Aponta para os handlers.

### `webhooks/handlers.php`
Monta e envia o webhook usando `infra/http.php`.

### `webhooks/hooks.php`
Escuta eventos do WordPress (`save_post`, `before_delete_post`, etc.) e aciona o handler.

---

## Regra de ouro

- `routes.php` e `hooks.php` — **só registram** rotas/eventos.
- `handlers.php` — **só lógica** (resposta/payload).
- `infra/*` — **reutilizável**, sem conhecimento específico de um CPT.
# FinanceApp — Fatia 2: Pluggy Bridge

- **Documento:** Design / Spec
- **Fatia:** 2 de 10
- **Data:** 2026-05-25
- **Autor:** Leonardo Silva (em colaboração com Claude)
- **Status:** Em revisão
- **Substitui:** o esboço anterior "Pluggy walking-skeleton" mencionado no spec da Fatia 1

---

## 1. Contexto e motivação

A Fatia 1 entregou a fundação do FinanceApp (auth + layout base). A Fatia 2 deveria, segundo o roadmap inicial, integrar a **API pública da Pluggy** (`api.pluggy.ai`) usando `clientId` + `clientSecret`. Esse caminho foi descartado: a Pluggy não tem plano gratuito permanente — apenas 15 dias de teste, depois cobra R$ centenas/mês.

Como o objetivo é uso pessoal/família, a Fatia 2 pivota para o que chamamos de **Pluggy Bridge**: a aplicação consome a **API interna do portal `meu.pluggy.ai`** (`my-api.pluggy.ai`) usando o **Bearer JWT pessoal do Auth0** que o usuário já obtém ao logar no portal. Uma **extensão Chrome dedicada** captura esse Bearer automaticamente e o repassa ao FinanceApp local.

### 1.1 Trade-offs assumidos

| Item | Realidade |
|---|---|
| Custo R$ | 0 |
| Esforço diário | ~0s (extensão captura sozinha quando você passa por `meu.pluggy.ai`) |
| Sustentabilidade técnica | Quebra quando Pluggy mudar a API interna (sem aviso). |
| Termos de uso | Uso programático de API interna **provavelmente viola TOS**. Worst case: conta no portal fechada. Não é furto nem fraude — é uso não-autorizado. |
| Expiração do token | ~24h. Sem refresh automático. Requer passar por `meu.pluggy.ai` uma vez por dia (passar por é suficiente — não precisa "fazer login" manual se a sessão estiver viva). |
| Caminho de saída | Quando esse caminho não servir mais, migrar para `api.pluggy.ai` (paga) ou implementar import de OFX/CSV (Fatia futura). |

Estes trade-offs estão documentados de forma honesta neste spec para que decisões futuras sejam tomadas com contexto.

---

## 2. Escopo da Fatia 2

### 2.1 Inclui

- Extensão Chrome (Manifest V3) em `browser-extension/` dentro do repositório
- Migrations das 4 tabelas novas + coluna `pluggy_bridge_secret_hash` em `users`
- `PluggyBridgeService` (wrapper Guzzle 7 para `my-api.pluggy.ai`)
- `SyncService` orquestrando refresh de items → accounts → transactions
- Endpoint público `POST /api/pluggy-bridge/token` (autenticado por shared secret)
- Endpoints web protegidos: `/settings/pluggy-bridge`, `/accounts`, `/transactions`, `POST /api/pluggy/sync`
- View composer para banner de status do token no `Layout`
- Telas Blade: `accounts.blade.php`, `transactions.blade.php`, `settings/pluggy-bridge.blade.php`
- Documentação: `browser-extension/README.md` e atualização do `README.md` raiz

### 2.2 NÃO inclui (entra em fatias futuras)

- Dashboard com gráficos (Fatia 3)
- Design polido — cards de métrica, transições suaves (Fatia 4)
- Filtros e busca em transações (Fatia 5)
- Edição de transações ou lançamentos manuais (Fatia 5)
- Categorização custom (Fatia 5)
- Orçamentos e valores a receber (Fatias 6 e 7)
- Sync em background (cron / queue worker)
- Suporte a Firefox / Edge / Safari na extensão
- Migração para `api.pluggy.ai` paga
- Importação OFX/CSV (possível fatia paralela ou futura)
- Testes automatizados (adiados conforme decisão da Fatia 1)

---

## 3. Decisões arquiteturais consolidadas

| Decisão | Escolha | Motivo |
|---|---|---|
| Fonte de dados | `my-api.pluggy.ai` (API interna) | Pluggy não tem plano free permanente; API interna funciona com Bearer pessoal. |
| Captura do Bearer | Extensão Chrome MV3 dedicada | Zero esforço diário depois de pareada. Bookmarklet e cola manual descartados por UX inferior. |
| Auth extensão → app | Pairing secret de 32 chars (bcrypt no banco) + CORS restrito a `chrome-extension://*` | Impede que qualquer site/extensão envenene o endpoint. Secret rotacionável. |
| Storage do Bearer | SQLite, `Crypt::encryptString` | Bearer é credencial sensível com PII (email, sub do Auth0). Encrypted at rest. |
| HTTP client | Guzzle 7 | Padrão Laravel. Suporta middlewares, retry, logging. |
| Decoder JWT | `firebase/php-jwt` | Decoda payload sem validar assinatura (não temos a chave pública da Auth0). Usamos apenas `exp`, `email`, `sub`. |
| Sync strategy | Manual (botão "Sincronizar agora") | Sem worker. Cron pode entrar em fatia futura. |
| Banco | SQLite (continua) | Suficiente para volume pessoal. |
| Histórico de transações | Últimos 30 dias por sync (configurável via `PLUGGY_BRIDGE_TX_DAYS_BACK`) | Reduz tempo de sync; cobre uso típico. |
| Localização | pt-BR acentuado em toda UI e mensagens de erro | Conforme regra global do projeto. |

---

## 4. Schema das 4 tabelas novas

> Ainda SQLite. Eloquent migrations garantem compatibilidade futura se mudarmos para MySQL/PostgreSQL.

### 4.1 `pluggy_bridge_tokens`

```sql
CREATE TABLE pluggy_bridge_tokens (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id           BIGINT UNSIGNED NOT NULL,
  encrypted_token   TEXT             NOT NULL,
  pluggy_email      VARCHAR(190)     NOT NULL,
  pluggy_sub        VARCHAR(100)     NOT NULL,
  expires_at        TIMESTAMP        NOT NULL,
  captured_at       TIMESTAMP        NOT NULL,
  last_used_at      TIMESTAMP        NULL,
  created_at        TIMESTAMP        NOT NULL,
  updated_at        TIMESTAMP        NOT NULL,

  UNIQUE (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

**Notas:**

- `encrypted_token` armazena o Bearer **criptografado at rest** com `Crypt::encryptString` (usa `APP_KEY`).
- `pluggy_email` e `pluggy_sub` extraídos do payload JWT para cross-check.
- `expires_at` permite checagem rápida sem decodificar JWT.
- UNIQUE em `user_id` → 1 token por usuário, UPSERT em cada captura.

### 4.2 `pluggy_items`

```sql
CREATE TABLE pluggy_items (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             BIGINT UNSIGNED NOT NULL,
  pluggy_item_id      VARCHAR(50)      NOT NULL,
  connector_id        INT              NULL,
  connector_name      VARCHAR(120)     NOT NULL,
  connector_logo_url  VARCHAR(500)     NULL,
  status              VARCHAR(40)      NOT NULL,
  pluggy_updated_at   TIMESTAMP        NULL,
  last_synced_at      TIMESTAMP        NULL,
  created_at          TIMESTAMP        NOT NULL,
  updated_at          TIMESTAMP        NOT NULL,

  UNIQUE (pluggy_item_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_status (user_id, status)
);
```

### 4.3 `cached_accounts`

```sql
CREATE TABLE cached_accounts (
  id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id               BIGINT UNSIGNED NOT NULL,
  pluggy_item_id_local  BIGINT UNSIGNED NOT NULL,
  pluggy_account_id     VARCHAR(50)      NOT NULL,
  name                  VARCHAR(190)     NOT NULL,
  type                  VARCHAR(20)      NOT NULL,
  subtype               VARCHAR(40)      NULL,
  number                VARCHAR(50)      NULL,
  balance               DECIMAL(15,2)    NOT NULL DEFAULT 0,
  currency              CHAR(3)          NOT NULL DEFAULT 'BRL',
  is_visible            BOOLEAN          NOT NULL DEFAULT TRUE,
  last_synced_at        TIMESTAMP        NULL,
  created_at            TIMESTAMP        NOT NULL,
  updated_at            TIMESTAMP        NOT NULL,

  UNIQUE (pluggy_account_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (pluggy_item_id_local) REFERENCES pluggy_items(id) ON DELETE CASCADE,
  INDEX idx_user_visible (user_id, is_visible)
);
```

### 4.4 `cached_transactions`

```sql
CREATE TABLE cached_transactions (
  id                       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id                  BIGINT UNSIGNED NOT NULL,
  cached_account_id_local  BIGINT UNSIGNED NOT NULL,
  pluggy_transaction_id    VARCHAR(50)      NOT NULL,
  pluggy_account_id        VARCHAR(50)      NOT NULL,
  description              VARCHAR(500)     NOT NULL,
  amount                   DECIMAL(15,2)    NOT NULL,
  date                     DATE             NOT NULL,
  type                     VARCHAR(10)      NOT NULL,
  category                 VARCHAR(120)     NULL,
  balance_after            DECIMAL(15,2)    NULL,
  is_ignored               BOOLEAN          NOT NULL DEFAULT FALSE,
  last_synced_at           TIMESTAMP        NOT NULL,
  created_at               TIMESTAMP        NOT NULL,
  updated_at               TIMESTAMP        NOT NULL,

  UNIQUE (pluggy_transaction_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (cached_account_id_local) REFERENCES cached_accounts(id) ON DELETE CASCADE,
  INDEX idx_user_date (user_id, date DESC),
  INDEX idx_account_date (cached_account_id_local, date DESC)
);
```

### 4.5 Coluna adicional em `users`

```sql
ALTER TABLE users
  ADD COLUMN pluggy_bridge_secret_hash VARCHAR(255) NULL AFTER remember_token;
```

### 4.6 Migrations

```
database/migrations/
├── 2026_05_25_010001_create_pluggy_bridge_tokens_table.php
├── 2026_05_25_010002_create_pluggy_items_table.php
├── 2026_05_25_010003_create_cached_accounts_table.php
├── 2026_05_25_010004_create_cached_transactions_table.php
└── 2026_05_25_010005_add_pluggy_bridge_secret_to_users_table.php
```

> Timestamps `01xxxx` ficam após as `00xxxx` da Fatia 1.

---

## 5. Extensão Chrome (Manifest V3)

### 5.1 Estrutura

```
finance-app/
└── browser-extension/
    ├── manifest.json
    ├── content-main.js          MAIN world: intercepta window.fetch
    ├── content-bridge.js        ISOLATED world: ponte para chrome.runtime
    ├── background.js            service worker: POST ao FinanceApp
    ├── popup.html               UI do popup
    ├── popup.js
    ├── popup.css
    ├── icon-48.png
    ├── icon-128.png
    └── README.md                instruções de instalação
```

### 5.2 Estratégia de captura — interceptar `window.fetch`

Em vez de procurar o token em localStorage (frágil), monkey-patch `window.fetch`:

1. Página `meu.pluggy.ai` carrega
2. `content-main.js` (MAIN world, `document_start`) patcha `window.fetch`
3. Toda chamada para `my-api.pluggy.ai` é interceptada, lendo `Authorization: Bearer ...`
4. Se Bearer for novo (hash diferente do último), dispara `CustomEvent('financeapp-token-captured', { detail: { bearer, capturedAt } })`
5. `content-bridge.js` (ISOLATED world) escuta o evento → `chrome.runtime.sendMessage`
6. `background.js` (service worker) → POST para `http://localhost:8000/api/pluggy-bridge/token`

**Por que 3 camadas:** MV3 separa MAIN world (acesso a `window.fetch`) e ISOLATED world (acesso a `chrome.*`). Precisamos das duas → bridge via DOM event.

`XMLHttpRequest` também é patchado, cobrindo libs antigas.

### 5.3 `manifest.json`

```json
{
    "manifest_version": 3,
    "name": "FinanceApp Pluggy Bridge",
    "version": "1.0.0",
    "description": "Captura o Bearer JWT do meu.pluggy.ai e envia ao FinanceApp local.",
    "permissions": ["storage"],
    "host_permissions": [
        "https://meu.pluggy.ai/*",
        "https://my-api.pluggy.ai/*",
        "http://localhost:8000/*",
        "http://127.0.0.1:8000/*"
    ],
    "content_scripts": [
        {
            "matches": ["https://meu.pluggy.ai/*"],
            "js": ["content-main.js"],
            "run_at": "document_start",
            "world": "MAIN"
        },
        {
            "matches": ["https://meu.pluggy.ai/*"],
            "js": ["content-bridge.js"],
            "run_at": "document_start"
        }
    ],
    "background": {
        "service_worker": "background.js"
    },
    "action": {
        "default_popup": "popup.html",
        "default_icon": { "48": "icon-48.png" }
    },
    "icons": {
        "48": "icon-48.png",
        "128": "icon-128.png"
    }
}
```

### 5.4 Popup da extensão

```
┌──────────────────────────────────────┐
│  FinanceApp Pluggy Bridge            │
├──────────────────────────────────────┤
│  Status: ✓ Conectado                 │
│  Última captura: há 12 minutos       │
│                                       │
│  URL do FinanceApp:                  │
│  [http://localhost:8000_________]    │
│                                       │
│  Pairing secret:                     │
│  [••••••••••••••••••__________]      │
│                                       │
│  [   Salvar configuração   ]         │
└──────────────────────────────────────┘
```

`popup.js` lê/grava em `chrome.storage.local` (`financeapp_url`, `pairing_secret`).

### 5.5 Badge da extensão

| Estado | Badge | Cor |
|---|---|---|
| Capturado e enviado com sucesso | `✓` | verde |
| Erro (401, sem URL/secret, etc.) | `!` | vermelho |
| Sem captura ainda | sem badge | — |

### 5.6 Throttle

- Extensão só envia tokens novos (hash diferente do último, em `chrome.storage.local`).
- Backend faz UPSERT por `user_id` — duplicatas atualizam apenas `last_used_at`.

---

## 6. Backend

### 6.1 `PluggyBridgeService` (contrato)

```php
class PluggyBridgeService
{
    public function __construct(private Client $http, private User $user) {}

    /** @return string|null Bearer decryptado, ou null se ausente/expirado */
    public function getCurrentToken(): ?string;

    /** GET /items?only_my_items=true */
    public function listItems(): array;

    /** GET /items/{itemId} */
    public function getItem(string $pluggyItemId): array;

    /** Lista contas de um item */
    public function listAccounts(string $pluggyItemId): array;

    /** Lista transações com paginação cursor-based */
    public function listTransactions(
        string $pluggyAccountId,
        Carbon $from,
        Carbon $to,
        int $page = 1
    ): array;
}
```

**Comportamentos:**

- Lança `PluggyTokenMissingException` se não há token salvo
- Lança `PluggyTokenExpiredException` se `expires_at < now()`
- Decryptografa Bearer antes de cada request via `Crypt::decryptString`
- Adiciona headers `Origin: https://meu.pluggy.ai` + `Referer: https://meu.pluggy.ai/` para imitar tráfego legítimo
- Timeout configurável: `PLUGGY_BRIDGE_REQUEST_TIMEOUT` (default 15s)
- Log estruturado de erros 4xx/5xx, **sem** logar o Bearer
- Em sucesso, atualiza `pluggy_bridge_tokens.last_used_at`

### 6.2 `SyncService::syncAll(User $user): SyncResult`

```
1. items = pluggyBridge->listItems()
2. Para cada item:
     a. pluggy_items.upsert($item)  (chave: pluggy_item_id)
     b. accounts = pluggyBridge->listAccounts($item['id'])
     c. Para cada account:
          - cached_accounts.upsert($account)
          - transactions = pluggyBridge->listTransactions(
              $account['id'],
              now()->subDays(PLUGGY_BRIDGE_TX_DAYS_BACK),
              now()
            )
          - Para cada transaction:
              cached_transactions.upsert($tx)
3. Retorna SyncResult {
     items, accounts, transactions, duration_ms, errors[]
   }
```

**Idempotência:** todos os UPSERT usam chave única `pluggy_*_id`. Sync 2× não duplica.

**Resiliência:** erro em uma conta específica não aborta — continua nas demais e registra em `errors[]`.

### 6.3 Endpoints

| Método | URI | Auth | Body / Query | Retorno |
|---|---|---|---|---|
| POST | `/api/pluggy-bridge/token` | `X-Pluggy-Bridge-Secret` | `{bearer, captured_at}` | 200 ok / 401 / 403 |
| GET | `/settings/pluggy-bridge` | session | — | view |
| POST | `/settings/pluggy-bridge/secret` | session | — | view com novo secret |
| GET | `/accounts` | session + password.changed | — | view |
| GET | `/transactions` | session + password.changed | `?page=N` | view |
| POST | `/api/pluggy/sync` | session | — | JSON `SyncResult` |
| POST | `/accounts/{id}/visibility` | session | `{is_visible: bool}` | JSON |

### 6.4 `ValidatePluggyBridgeSecret` middleware

```php
public function handle(Request $request, Closure $next)
{
    $secret = $request->header('X-Pluggy-Bridge-Secret');
    if (! $secret) {
        return response()->json(['error' => 'Pairing secret obrigatório.'], 401);
    }

    $user = User::whereNotNull('pluggy_bridge_secret_hash')->get()
        ->first(fn ($u) => Hash::check($secret, $u->pluggy_bridge_secret_hash));

    if (! $user) {
        return response()->json(['error' => 'Pairing secret inválido.'], 401);
    }

    $request->merge(['_bridge_user' => $user]);
    return $next($request);
}
```

**Por que iteração + bcrypt em vez de query:** bcrypt não é determinístico, impossível `WHERE hash = ?`. Para 1-10 usuários (família restrita), iterar é trivial. Se escalar, migrar para HMAC determinístico.

### 6.5 CORS

`config/cors.php`:

```php
'paths' => ['api/pluggy-bridge/*'],
'allowed_origins_patterns' => ['#^chrome-extension://.*#'],
'allowed_methods' => ['POST', 'OPTIONS'],
'allowed_headers' => ['Content-Type', 'X-Pluggy-Bridge-Secret'],
'exposed_headers' => [],
'max_age' => 3600,
'supports_credentials' => false,
```

### 6.6 Models

- `PluggyBridgeToken` — relationships `belongsTo(User::class)`; cast `encrypted_token` em accessor que decryptografa
- `PluggyItem` — `belongsTo(User)`, `hasMany(CachedAccount, 'pluggy_item_id_local')`
- `CachedAccount` — `belongsTo(User)`, `belongsTo(PluggyItem, 'pluggy_item_id_local')`, `hasMany(CachedTransaction, 'cached_account_id_local')`
- `CachedTransaction` — `belongsTo(User)`, `belongsTo(CachedAccount, 'cached_account_id_local')`

### 6.7 Estrutura de arquivos do backend

```
app/
├── Services/
│   ├── PluggyBridgeService.php
│   ├── SyncService.php
│   └── Pluggy/
│       └── PluggyTransformer.php
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   ├── PluggyBridgeTokenController.php
│   │   │   └── PluggySyncController.php
│   │   ├── AccountController.php
│   │   ├── TransactionController.php
│   │   └── Settings/
│   │       └── PluggyBridgeController.php
│   ├── Middleware/
│   │   └── ValidatePluggyBridgeSecret.php
│   └── Requests/
│       ├── StorePluggyBridgeTokenRequest.php
│       └── ToggleAccountVisibilityRequest.php
├── Models/
│   ├── PluggyBridgeToken.php
│   ├── PluggyItem.php
│   ├── CachedAccount.php
│   └── CachedTransaction.php
├── Exceptions/
│   ├── PluggyTokenMissingException.php
│   ├── PluggyTokenExpiredException.php
│   └── PluggyApiException.php
└── View/
    └── Composers/
        └── PluggyStatusComposer.php
```

### 6.8 Dependências novas (composer.json)

```json
"require": {
    "guzzlehttp/guzzle": "^7.8",
    "firebase/php-jwt": "^6.10"
}
```

### 6.9 Variáveis novas no `.env` e `.env.example`

```env
PLUGGY_BRIDGE_API_BASE=https://my-api.pluggy.ai
PLUGGY_BRIDGE_REQUEST_TIMEOUT=15
PLUGGY_BRIDGE_TX_DAYS_BACK=30
```

---

## 7. UI

### 7.1 `/settings/pluggy-bridge`

Tela onde o usuário gera/regenera o pairing secret. Após gerar, mostra o secret **uma única vez** com botão Copiar. Aviso claro de que regenerar invalida o anterior.

### 7.2 `/accounts`

- Saldo total das contas visíveis no topo
- Última sincronização (tempo relativo)
- Contas agrupadas por item (banco)
- Cada conta: nome, número mascarado, saldo formatado em pt-BR (`R$ X.XXX,XX`)
- Toggle `is_visible` (AJAX, sem reload)
- Botão "Sincronizar agora" com loading state

### 7.3 `/transactions`

- Tabela: Data, Descrição, Conta, Valor
- Valor com cor (vermelho débito, verde crédito)
- Paginação `paginate(25)`
- Ordem: data desc, id desc
- Sem filtros nesta fatia

### 7.4 Banner de status no `Layout`

Via `PluggyStatusComposer`:

- `valid` → sem banner
- `expired` → warning "Token expirou. Acesse meu.pluggy.ai..."
- `missing` → info "Configure em /settings/pluggy-bridge"

---

## 8. Segurança

| Vetor | Mitigação |
|---|---|
| Site malicioso envia token forjado ao endpoint | Pairing secret bcrypt validado em todo POST. 401 sem leak. |
| Token vazado em logs | Bearer **nunca** loggado. `error_log` removido. Apenas `pluggy_email` e `pluggy_sub`. |
| Token em repouso | `Crypt::encryptString` com `APP_KEY` no `encrypted_token`. |
| Token em response JSON | Nunca retornado em API. `PluggyBridgeToken::$hidden = ['encrypted_token']`. |
| Roubo de token via cross-user | Pairing secret bcrypt único por usuário. (Cross-check de email do JWT removido — ver critério 12 revisado, JWT da Pluggy vem de login Auth0 independente do user do FinanceApp.) |
| CSRF na rota da extensão | Rota fora do middleware `web`. Auth via shared secret no header. |
| Replay attack do token expirado | `expires_at` checado antes de cada uso. Expirado → exception → banner. |

---

## 9. Critérios de aceitação

A Fatia 2 está pronta quando todos os itens abaixo passam.

### 9.1 Funcionais

1. Migrations rodam: `php artisan migrate` cria as 4 tabelas + altera `users`.
2. `/settings/pluggy-bridge` gera secret de 32 chars, salva bcrypt em `users.pluggy_bridge_secret_hash`, exibe em claro uma única vez.
3. POST `/api/pluggy-bridge/token` sem header ou com header errado → 401 sem leak.
4. POST com secret correto + Bearer válido salva criptografado em `pluggy_bridge_tokens`. Resposta 200.
5. Idempotência do token: 2× mesmo Bearer → UPSERT por `user_id`, sem duplicar.
6. Extensão carrega em `chrome://extensions` (developer mode), popup abre.
7. Ao acessar `meu.pluggy.ai` logado com extensão pareada, badge fica verde em até 5s e backend persiste o Bearer.
8. POST `/api/pluggy/sync` lista items via `my-api.pluggy.ai/items?only_my_items=true`, depois accounts e transações (últimos 30d). UPSERT idempotente.
9. Tela `/accounts`: saldo total, contas agrupadas por banco, valores em pt-BR, toggle de visibilidade funcional.
10. Tela `/transactions`: tabela com data DD/MM/YYYY, valor colorido, paginação 25/página.
11. Banner aparece quando `expires_at < now()`. Some quando novo token chega.
12. ~~Cross-check do JWT: token de outro email → 403, log entry.~~ **Revisado em 2026-05-25:** removido. O JWT da Pluggy vem do login Auth0/GitHub no portal, com email potencialmente diferente do user do FinanceApp (caso típico do dono do projeto). A autenticação real é o pairing secret. Email/sub continuam extraídos e persistidos para auditoria, e discrepância gera log info (não rejeita).

### 9.2 Não-funcionais

13. Pairing secret bcrypt cost 12.
14. Bearer encrypted at rest com `Crypt::encryptString`.
15. Bearer nunca em logs / response / git.
16. Headers `Origin`/`Referer` setados em chamadas à `my-api.pluggy.ai`.
17. CORS restrito a `/api/pluggy-bridge/*` com origens `chrome-extension://*`.
18. Telas navegáveis por teclado, focus rings visíveis.
19. Mensagens em pt-BR acentuado.
20. Telas funcionais em viewport 375px.
21. Sync de 1 item + 2 accounts + 30 dias de transações conclui em < 8s.
22. Erro 4xx/5xx em uma conta não aborta o sync — registra em `errors[]`.
23. Erro 401 da Pluggy → marca token como expirado e mostra banner.

### 9.3 Documentação

24. `browser-extension/README.md` cobre pré-requisitos, instalação em developer mode, pareamento, uso diário e troubleshooting.
25. `README.md` raiz atualizado com seção "Sincronizar dados Pluggy".

### 9.4 Disclaimer técnico

26. Este spec documenta explicitamente: uso de API interna não-pública, possível violação de TOS, possibilidade de quebra sem aviso, expiração ~24h, recomendação de migração futura.

### 9.5 Demo aceitável

27. Em ~5 min é possível: gerar secret → parear extensão → acessar `meu.pluggy.ai` → badge verde → voltar ao FinanceApp → sincronizar → ver contas e transações reais.

---

## 10. Riscos e premissas

### 10.1 Premissas

- Leonardo tem conta na Pluggy via Auth0/GitHub e já tem items conectados em `meu.pluggy.ai`.
- A API interna `my-api.pluggy.ai` continua funcionando como hoje pelo menos pelos próximos meses.
- Leonardo aceita atualizar o token (passando por `meu.pluggy.ai`) regularmente — em fluxo natural ao usar o portal.
- Ambiente local Windows 11 sem direitos de admin (memória do projeto).

### 10.2 Riscos identificados

| Risco | Mitigação |
|---|---|
| Pluggy fechar a conta do Leonardo por uso programático | Limitar volume (sem polling agressivo). Manter sync manual. |
| Pluggy mudar a API interna sem aviso | Service isolado (`PluggyBridgeService`). Migração para outra fonte requer trocar 1 classe. |
| Bearer vazar (commit acidental, log) | `.env`, criptografia at rest, `$hidden` no model, audit de logs. |
| Secret roubado | Regenerar em `/settings/pluggy-bridge` invalida o anterior. |
| Token expira em meio a sync | Sync trata `PluggyTokenExpiredException` em qualquer ponto, persiste o que conseguiu e retorna `errors[]`. |

---

## 11. Próximas fatias (preview)

- **Fatia 3** — Dashboard com dados reais: gráficos de evolução, saldo total, lista de transações estilizada
- **Fatia 4** — Design system completo + polish
- **Fatia 5** — Transações: filtros, edição, lançamentos manuais, categorias customizadas
- **Fatias 6-10** — Orçamentos, valores a receber, gastos fixos, relatórios, configurações

---

## 12. Aprovações

| Quem | O que aprovou | Data |
|---|---|---|
| Leonardo | Visão geral e decisões | 2026-05-25 |
| Leonardo | Schema das 4 tabelas | 2026-05-25 |
| Leonardo | Extensão Chrome (MV3, captura por interceptação de fetch) | 2026-05-25 |
| Leonardo | Backend (PluggyBridgeService, endpoints, UI) | 2026-05-25 |
| Leonardo | Critérios de aceitação | 2026-05-25 |
| Leonardo | **Spec consolidado** | _Pendente — em revisão_ |

# FinanceApp — Fatia 1: Fundação + Auth

- **Documento:** Design / Spec
- **Fatia:** 1 de 10
- **Data:** 2026-05-25
- **Autor:** Leonardo Silva (em colaboração com Claude)
- **Status:** Em revisão

---

## 1. Contexto e objetivo do produto

O **FinanceApp** é um aplicativo web de gestão financeira pessoal que sincroniza contas bancárias via Open Finance (API Pluggy) e oferece dashboards, transações categorizadas, orçamentos, valores a receber e relatórios. Inspirado visualmente e em UX pelo Pierre Finance (pierre.finance) — interface dark, ultra-limpa, sem jargões.

Este documento define **apenas a Fatia 1**: a fundação do projeto Laravel e o sistema de autenticação. As demais fatias terão seus próprios specs.

### 1.1 Audiência do produto

Multi-user restrito (você + família/amigos). Sem registro público aberto. Novos usuários são criados via comando Artisan executado pelo admin.

### 1.2 Critério de sucesso global do produto

O produto está "completo" quando o usuário consegue: conectar um banco real via widget Pluggy, ver saldos e transações em dashboard responsivo, lançar transações manuais, gerenciar orçamentos e valores a receber, e gerar relatórios exportáveis em PDF.

---

## 2. Decomposição em fatias verticais

O produto foi decomposto em 10 fatias verticais. Cada fatia tem seu próprio ciclo `brainstorm → spec → plano → implementação → testes` e entrega valor incremental verificável.

| # | Fatia | Entrega tangível |
|---|-------|------------------|
| **1** | **Fundação + Auth** | Laravel rodando, login funcional, layout base, dashboard "Bem-vindo". |
| 2 | Pluggy walking-skeleton | Conectar 1 banco real via widget, listar contas e transações brutas (UI mínima). |
| 3 | Dashboard com dados reais | Saldo total, gráfico de evolução, lista de transações estilizadas. |
| 4 | Design system completo + polish | Paleta dark-finance refinada, componentes reutilizáveis, micro-interações. |
| 5 | Transações (filtros, edição, manual) | CRUD completo + categorias customizadas. |
| 6 | Orçamentos | CRUD + progress bars + alertas. |
| 7 | Valores a receber | CRUD + status + alertas de vencimento. |
| 8 | Gastos fixos + categorização | Marcar fixos, dashboard de fixos. |
| 9 | Relatórios | Charts + export PDF. |
| 10 | Configurações + perfil | Edição de perfil, gerenciar conexões Pluggy e categorias. |

> **Premissa:** começamos com a Fatia 1 agora. Apenas após sua conclusão e estabilização passamos para a Fatia 2. Cada fatia é estabilizada antes da próxima.

---

## 3. Escopo da Fatia 1

### 3.1 Inclui

- Projeto Laravel 11 inicializado com Composer, Vite, Tailwind CSS v3 e Alpine.js v3.
- Configurações `pt_BR`, timezone `America/Sao_Paulo`, moeda padrão `BRL`.
- Migrations: `users`, `sessions`, `cache` (esta última é exigida pelo Laravel 11 quando `CACHE_STORE=database`).
- Comando Artisan `user:create` para o admin criar usuários.
- Telas: `/login`, `/password/change`, `/dashboard` (mínimo).
- Logout (POST `/logout`).
- Middleware `auth` (nativo do Laravel) e custom `PasswordChangedMiddleware`.
- Middleware `SecurityHeadersMiddleware` aplicado globalmente.
- Layout base Blade com sidebar (desktop) + bottom nav (mobile) + topbar.
- Design system mínimo: paleta dark-finance via CSS variables + Tailwind tokens, tipografia, componentes Blade reutilizáveis (button, input, card, alert, icon, layouts, sidebar, topbar).
- Testes PHPUnit cobrindo o fluxo de auth, rate limit, comando Artisan e acesso ao dashboard.
- `.env.example` completo para a fatia.
- `README.md` com setup local passo a passo.

### 3.2 NÃO inclui (entra em fatias futuras)

- Integração com Pluggy API (Fatia 2).
- Migrations de `pluggy_items`, `cached_accounts`, `cached_transactions`, `manual_transactions`, `categories`, `budgets`, `receivables`.
- Telas funcionais de contas, transações, orçamentos, valores a receber, relatórios e configurações (apenas slots no menu, desabilitados com tooltip "Em breve").
- Design system completo: cards de métrica, transaction rows, gráficos, gradientes e variações secundárias (Fatia 4).
- Recuperação de senha por email.
- Email de boas-vindas (o admin envia a senha temporária por canal seguro manualmente).
- 2FA / TOTP.
- "Deslogar outros dispositivos".
- Verificação de email (`MustVerifyEmail`).
- OAuth social.
- Captcha (não é necessário porque não há registro público).

---

## 4. Decisões arquiteturais

| Decisão | Escolha | Motivo |
|---|---|---|
| Framework backend | **Laravel 11** | Ecossistema completo, Eloquent, Blade, validação, Artisan, migrations. |
| Frontend | **Blade + Alpine.js v3 + Tailwind v3 + Vite** | Server-rendered + interatividade leve, menor build complexity. |
| Banco | **SQLite na Fatia 1** (revisado 2026-05-25 — ambiente sem admin para instalar MySQL); migrar para MySQL/MariaDB em fatia futura se necessário | PHP do winget já tem `pdo_sqlite` e `sqlite3`. Zero servidor, schema das 3 tabelas da Fatia 1 funciona idêntico via Eloquent migrations. |
| Auth | **Sessions nativas do Laravel** (HttpOnly cookie + CSRF nativo) | Mais simples e seguro para app server-rendered. JWT manual seria overhead sem ganho. |
| Driver de sessão | **database** | Permite listar/revogar sessões em fatia futura; sobrevive a múltiplos workers. |
| Audiência | **Multi-user restrito** (sem registro público) | Família/amigos. Schema multi-user já preparado. |
| Cadastro | **`php artisan user:create`** | Zero superfície de ataque na Fatia 1; pode evoluir para tela admin depois. |
| Charts (próximas fatias) | Chart.js v4 | Mantido do spec original. |
| HTTP client (próximas fatias) | Guzzle 7 | Para chamadas Pluggy no backend. |
| Locale | `pt_BR`, timezone `America/Sao_Paulo`, moeda `BRL` | Acentuação plena em toda UI. |
| Code style | `laravel/pint` (PSR-12 + tweaks Laravel) | Padrão da comunidade Laravel moderna. |
| Testes | PHPUnit (Feature + Unit) | Padrão Laravel. Sem Pest nesta fatia. |
| Heroicons | Inline SVG via Blade components | Sem fonte externa, controle total, leve. |

---

## 5. Schema MySQL — Fatia 1

> Apenas as tabelas estritamente necessárias para auth funcionar. As demais entram nas suas respectivas fatias.

### 5.1 Tabela `users`

```sql
CREATE TABLE users (
  id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name                  VARCHAR(120)  NOT NULL,
  email                 VARCHAR(190)  NOT NULL UNIQUE,
  password              VARCHAR(255)  NOT NULL,
  avatar                VARCHAR(255)  NULL,
  currency              CHAR(3)       NOT NULL DEFAULT 'BRL',
  must_change_password  BOOLEAN       NOT NULL DEFAULT FALSE,
  last_login_at         TIMESTAMP     NULL,
  last_login_ip         VARCHAR(45)   NULL,
  remember_token        VARCHAR(100)  NULL,
  created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                        ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email)
) ENGINE=InnoDB CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Mudanças em relação ao spec original:**

- `refresh_token TEXT` removido — não usamos JWT.
- `remember_token` adicionado — padrão Laravel para "Lembrar de mim".
- `must_change_password` adicionado — força troca após criação via Artisan.
- `last_login_at` e `last_login_ip` adicionados — auditoria mínima.
- `currency` virou `CHAR(3)` (ISO 4217 sempre 3 caracteres).
- `email` limitado a 190 para caber em índice `utf8mb4` no MySQL 8 (limite de 767 bytes em índice convencional).

### 5.2 Tabela `sessions` (Laravel database driver)

```sql
CREATE TABLE sessions (
  id            VARCHAR(255) PRIMARY KEY,
  user_id       BIGINT UNSIGNED NULL,
  ip_address    VARCHAR(45)  NULL,
  user_agent    TEXT         NULL,
  payload       LONGTEXT     NOT NULL,
  last_activity INT          NOT NULL,
  INDEX idx_user_id (user_id),
  INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

> Gerada via `php artisan session:table` para garantir formato canônico do Laravel 11.

### 5.3 Tabela `cache` (exigida pelo Laravel 11 com `CACHE_STORE=database`)

```sql
CREATE TABLE cache (
  `key`      VARCHAR(255) PRIMARY KEY,
  value      MEDIUMTEXT NOT NULL,
  expiration INT NOT NULL
) ENGINE=InnoDB CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

> Gerada via `php artisan cache:table`. Usada nesta fatia apenas pelo rate limiter do throttle middleware.

### 5.4 Migrations

```
database/migrations/
├── 2026_05_25_000001_create_users_table.php
├── 2026_05_25_000002_create_sessions_table.php
└── 2026_05_25_000003_create_cache_table.php
```

### 5.5 Não entra no schema da Fatia 1

- `password_reset_tokens` — recuperação por email não está no escopo.
- `personal_access_tokens` (Sanctum) — não usamos.
- Tabelas financeiras (`pluggy_items`, `cached_accounts`, `cached_transactions`, etc.) — fatias seguintes.
- `cache_locks` — não precisamos.

---

## 6. Fluxo de autenticação

### 6.1 Ciclo completo

```
1. Admin: php artisan user:create email "Nome"
2. Sistema gera senha aleatória, salva bcrypt + must_change_password=true
3. Admin compartilha senha por canal seguro
4. Usuário acessa /login → preenche → POST /login
5. Servidor valida, cria sessão, seta cookie HttpOnly
6. Se must_change_password=true → redirect /password/change
7. Senão → redirect /dashboard
8. Cada request protegida → middleware auth valida sessão
9. POST /logout → invalida sessão + cookie
```

### 6.2 Comando Artisan `user:create`

```bash
php artisan user:create joao@email.com "João Silva"
```

**Lógica:**

- Valida formato do email (RFC) e unicidade no banco.
- Valida nome (1–120 chars, não vazio após trim).
- Gera senha aleatória de 12 caracteres alfanuméricos via `Str::random(12)`.
- Hash com `Hash::make()` (bcrypt cost 12).
- Define `must_change_password = true`.
- Imprime a senha **uma única vez** no terminal; nunca persiste em claro.
- Sem flag `--password=` nesta fatia (admin não escolhe senha).

**Saída esperada:**

```
Usuário criado:
  ID: 2
  Email: joao@email.com
  Senha temporária: Kx7p9Mqn4R2v
  Trocar no primeiro login: SIM
```

### 6.3 Rotas da Fatia 1

| Método | URI | Controller@método | Middleware |
|---|---|---|---|
| GET | `/` | redirect para `/login` ou `/dashboard` | — |
| GET | `/login` | `Auth\LoginController@show` | `guest` |
| POST | `/login` | `Auth\LoginController@store` | `guest`, `throttle:5,1` |
| POST | `/logout` | `Auth\LoginController@destroy` | `auth` |
| GET | `/password/change` | `Auth\PasswordController@show` | `auth` |
| POST | `/password/change` | `Auth\PasswordController@update` | `auth` |
| GET | `/dashboard` | `DashboardController@index` | `auth`, `password.changed` |

### 6.4 POST `/login` — lógica

```php
public function store(LoginRequest $request)
{
    $credentials = $request->validated();
    $remember    = $request->boolean('remember');

    if (! Auth::attempt($credentials, $remember)) {
        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Credenciais inválidas.']);
    }

    $request->session()->regenerate();

    $user = Auth::user();
    $user->update([
        'last_login_at' => now(),
        'last_login_ip' => $request->ip(),
    ]);

    if ($user->must_change_password) {
        return redirect()->route('password.change');
    }

    return redirect()->intended(route('dashboard'));
}
```

### 6.5 Middleware `PasswordChangedMiddleware`

Bloqueia acesso ao dashboard (e a rotas futuras) enquanto `must_change_password = true`. Redireciona para `/password/change` com mensagem de aviso.

### 6.6 Validações (Form Requests)

**`LoginRequest`:**

```php
public function rules(): array
{
    return [
        'email'    => ['required', 'email:rfc', 'max:190'],
        'password' => ['required', 'string', 'max:255'],
        'remember' => ['sometimes', 'boolean'],
    ];
}

public function messages(): array
{
    return [
        'email.required'    => 'Informe seu e-mail.',
        'email.email'       => 'Informe um e-mail válido.',
        'password.required' => 'Informe sua senha.',
    ];
}
```

**`ChangePasswordRequest`:**

- `current_password`: obrigatório, deve bater com o hash atual.
- `password`: obrigatório, mínimo 10 caracteres, confirmação (`password_confirmation`).
- `password` não pode ser igual ao `current_password` — regra customizada com mensagem: "A nova senha deve ser diferente da temporária."

### 6.7 Rate limiting

- `POST /login`: 5 tentativas / minuto / IP (`throttle:5,1`).
- Após exceder → 429 com mensagem: "Muitas tentativas. Tente novamente em alguns instantes."
- Sem captcha nesta fatia.

### 6.8 Política de senha (troca forçada)

- Mínimo 10 caracteres.
- Não pode ser igual à senha temporária.
- Sem requisitos rígidos de complexidade (ASCII printable, sem espaços nas extremidades).
- Validação via `Password::min(10)` nativa do Laravel.

### 6.9 Segurança aplicada nesta fatia

| Item | Implementação |
|---|---|
| CSRF | Token nativo do Laravel em todo formulário (`@csrf`). |
| Session fixation | `$request->session()->regenerate()` no login. |
| Cookie de sessão | HttpOnly, SameSite=Lax, Secure=true em produção. |
| Bcrypt cost | 12 (padrão Laravel). |
| Headers globais | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`. |
| Rate limit | `throttle:5,1` no POST `/login`. |
| Sem leak de existência | Mensagem genérica "Credenciais inválidas" (não revela se o e-mail existe). |
| Auditoria mínima | `last_login_at` + `last_login_ip` em DB; falhas no log padrão Laravel. |

---

## 7. Layout base e design system mínimo

> Apenas o necessário para a Fatia 1. O design system completo "Dark Finance" entra na Fatia 4.

### 7.1 Wireframe — Desktop (≥1024px)

```
┌─────────────────────────────────────────────────────────────────────┐
│ ┌──────────────┐  ┌─────────────────────────────────────────────┐  │
│ │ 🏦 FinanceApp│  │  Dashboard               [Avatar ▾ Leonardo] │  │
│ ├──────────────┤  ├─────────────────────────────────────────────┤  │
│ │ ▣ Dashboard  │  │   ┌────────────────────────────────────┐   │  │
│ │   Contas     │  │   │  Bem-vindo, Leonardo               │   │  │
│ │   Transações│  │   │  Próximo: conectar um banco.       │   │  │
│ │   Orçamentos │  │   └────────────────────────────────────┘   │  │
│ │   Receber    │  │                                              │  │
│ │   Relatórios │  │                                              │  │
│ │   Config     │  │                                              │  │
│ │ ──────────   │  │                                              │  │
│ │ ↩ Sair       │  │                                              │  │
│ └──────────────┘  └─────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────────┘
   260px sidebar         flex-1 área de conteúdo
```

### 7.2 Wireframe — Mobile (<768px)

```
┌─────────────────────────────┐
│ ☰  FinanceApp      [Avatar] │
├─────────────────────────────┤
│  ┌─────────────────────┐    │
│  │ Bem-vindo, Leonardo │    │
│  └─────────────────────┘    │
├─────────────────────────────┤
│  [▣]  [💳]  [📊]  [⚙]      │
└─────────────────────────────┘
```

> Itens do menu sem tela própria ainda aparecem **desabilitados/cinza** com tooltip "Em breve". O slot existe desde já para evitar refactor de layout depois.

### 7.3 Paleta — versão minimalista da Fatia 1

```css
:root {
  /* Backgrounds */
  --bg-primary:   #0f1117;
  --bg-secondary: #1a1d2e;
  --bg-card:      #1e2133;
  --bg-tertiary:  #252840;

  /* Accent */
  --accent-primary: #00d4a8;
  --accent-danger:  #ff4757;
  --accent-success: #2ed573;

  /* Texto */
  --text-primary:   #f0f2ff;
  --text-secondary: #8892b0;
  --text-muted:     #4a5568;

  /* Bordas e sombras */
  --border-subtle: rgba(255,255,255,0.06);
  --border-accent: rgba(0,212,168,0.3);
  --shadow-card:   0 4px 24px rgba(0,0,0,0.4);
}
```

> Cores `--accent-warning`, gradientes e variações secundárias ficam para a Fatia 4.

### 7.4 Tipografia

```css
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap');

:root {
  --font-display: 'DM Sans', system-ui, sans-serif;
  --font-body:    'Inter', system-ui, sans-serif;
  --font-mono:    'JetBrains Mono', monospace;
}
```

### 7.5 Tokens Tailwind

```js
// tailwind.config.js (extrato)
theme: {
  extend: {
    colors: {
      bg: {
        primary:   'var(--bg-primary)',
        secondary: 'var(--bg-secondary)',
        card:      'var(--bg-card)',
        tertiary:  'var(--bg-tertiary)',
      },
      accent: {
        DEFAULT: 'var(--accent-primary)',
        danger:  'var(--accent-danger)',
        success: 'var(--accent-success)',
      },
      text: {
        primary:   'var(--text-primary)',
        secondary: 'var(--text-secondary)',
        muted:     'var(--text-muted)',
      },
    },
    fontFamily: {
      display: ['var(--font-display)'],
      body:    ['var(--font-body)'],
      mono:    ['var(--font-mono)'],
    },
    borderRadius: { card: '16px' },
    boxShadow:    { card: 'var(--shadow-card)' },
  },
},
```

### 7.6 Componentes Blade reutilizáveis (Fatia 1)

```
resources/views/components/
├── layout.blade.php           layout principal (sidebar + topbar)
├── auth-layout.blade.php      layout centrado para login e troca de senha
├── sidebar.blade.php          navegação lateral
├── topbar.blade.php           barra superior
├── button.blade.php           <x-button variant="primary|secondary|danger">
├── input.blade.php            <x-input name="email" type="email" label="E-mail">
├── card.blade.php             <x-card> container padronizado
├── alert.blade.php            <x-alert type="error|success|warning">
└── icon.blade.php             <x-icon name="dashboard" /> (Heroicons inline SVG)
```

### 7.7 Interatividade Alpine na Fatia 1

Três usos apenas:

- Toggle da sidebar (mobile).
- Dropdown do avatar (logout, futuras opções).
- Toggle mostrar/esconder senha nos campos de senha.

### 7.8 Acessibilidade (WCAG AA mínimo)

- Contraste do texto principal: ~17:1 (AAA).
- Contraste do texto secundário: ~6.5:1 (AA).
- `aria-label` em botões só com ícone.
- Focus ring visível em links/botões/inputs (`outline` em `var(--accent-primary)`).
- Forms com `<label>` associado via `for`/`id` (sem placeholder-só).
- Skip-link "Pular para conteúdo" no topo do layout.

### 7.9 Mensagens de UI em pt-BR — acentuação plena

| Contexto | String |
|---|---|
| Título login | "Entrar no FinanceApp" |
| Label email | "E-mail" |
| Label senha | "Senha" |
| Checkbox | "Lembrar de mim neste dispositivo" |
| Botão login | "Entrar" |
| Erro genérico | "Credenciais inválidas." |
| Erro campo email | "Informe seu e-mail." / "Informe um e-mail válido." |
| Erro campo senha | "Informe sua senha." |
| Rate limit | "Muitas tentativas. Tente novamente em alguns instantes." |
| Aviso troca obrigatória | "Troque sua senha temporária antes de continuar." |
| Sucesso troca | "Senha alterada com sucesso." |
| Erro nova senha curta | "A nova senha deve ter pelo menos 10 caracteres." |
| Erro nova senha igual | "A nova senha deve ser diferente da temporária." |
| Erro senha atual | "A senha atual está incorreta." |
| Menu — Sair | "Sair" |
| Dashboard — boas-vindas | "Bem-vindo, {nome}." |
| Dashboard — próximo passo | "Próximo: conectar um banco." |
| Tooltip menu desabilitado | "Em breve" |

### 7.10 Responsividade

| Breakpoint | Comportamento |
|---|---|
| default (<640px) | Sidebar oculta, bottom nav visível, forms em 1 coluna. |
| sm (≥640px) | 2 colunas em forms quando aplicável. |
| md (≥768px) | Sidebar começa a aparecer (modo hover). |
| lg (≥1024px) | Sidebar fixa 260px, bottom nav some. |

---

## 8. Estrutura de arquivos

### 8.1 Layout do projeto

```
finance-app/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       └── CreateUserCommand.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   └── PasswordController.php
│   │   │   └── DashboardController.php
│   │   ├── Middleware/
│   │   │   ├── PasswordChangedMiddleware.php
│   │   │   └── SecurityHeadersMiddleware.php
│   │   └── Requests/
│   │       ├── LoginRequest.php
│   │       └── ChangePasswordRequest.php
│   ├── Models/
│   │   └── User.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── AuthServiceProvider.php
│   └── View/
│       └── Components/
│           ├── Button.php
│           ├── Card.php
│           ├── Input.php
│           ├── Alert.php
│           ├── Icon.php
│           ├── Layout.php
│           ├── AuthLayout.php
│           ├── Sidebar.php
│           └── Topbar.php
├── bootstrap/
│   ├── app.php
│   └── providers.php
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── database.php
│   ├── session.php
│   ├── logging.php
│   └── view.php
├── database/
│   ├── factories/
│   │   └── UserFactory.php
│   ├── migrations/
│   │   ├── 2026_05_25_000001_create_users_table.php
│   │   ├── 2026_05_25_000002_create_sessions_table.php
│   │   └── 2026_05_25_000003_create_cache_table.php
│   └── seeders/
│       └── DatabaseSeeder.php
├── public/
│   ├── index.php
│   ├── .htaccess
│   ├── favicon.ico
│   └── robots.txt
├── resources/
│   ├── css/
│   │   └── app.css
│   ├── js/
│   │   └── app.js
│   └── views/
│       ├── components/
│       │   ├── layout.blade.php
│       │   ├── auth-layout.blade.php
│       │   ├── sidebar.blade.php
│       │   ├── topbar.blade.php
│       │   ├── button.blade.php
│       │   ├── card.blade.php
│       │   ├── input.blade.php
│       │   ├── alert.blade.php
│       │   └── icon.blade.php
│       ├── auth/
│       │   ├── login.blade.php
│       │   └── change-password.blade.php
│       └── dashboard.blade.php
├── routes/
│   ├── web.php
│   └── console.php
├── storage/
├── tests/
│   ├── Feature/
│   │   ├── Auth/
│   │   │   ├── LoginTest.php
│   │   │   ├── LogoutTest.php
│   │   │   ├── ChangePasswordTest.php
│   │   │   └── RateLimitTest.php
│   │   ├── DashboardAccessTest.php
│   │   └── CreateUserCommandTest.php
│   └── Unit/
│       └── UserModelTest.php
├── .env.example
├── .gitattributes
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── phpunit.xml
├── postcss.config.js
├── tailwind.config.js
├── vite.config.js
└── README.md
```

### 8.2 `composer.json` — dependências da Fatia 1

```json
{
  "require": {
    "php": "^8.2",
    "laravel/framework": "^11.0"
  },
  "require-dev": {
    "fakerphp/faker": "^1.23",
    "laravel/pint": "^1.13",
    "mockery/mockery": "^1.6",
    "phpunit/phpunit": "^11.0",
    "spatie/laravel-ignition": "^2.4"
  }
}
```

> **Não** entram nesta fatia: `firebase/php-jwt`, `guzzlehttp/guzzle`, `dompdf/dompdf`. Cada um chega na sua respectiva fatia.

### 8.3 `package.json` — dependências frontend

```json
{
  "engines": {
    "node": ">=20"
  },
  "devDependencies": {
    "@tailwindcss/forms": "^0.5.7",
    "autoprefixer": "^10.4.16",
    "axios": "^1.6.5",
    "laravel-vite-plugin": "^1.0",
    "postcss": "^8.4.32",
    "tailwindcss": "^3.4.1",
    "vite": "^5.0"
  },
  "dependencies": {
    "alpinejs": "^3.13.5"
  }
}
```

> **Não** entram nesta fatia: `chart.js`, `vue`, `@vueuse/core`.

### 8.4 `.env.example` — apenas o relevante na Fatia 1

```env
APP_NAME=FinanceApp
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=America/Sao_Paulo
APP_URL=http://localhost:8000
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR
APP_FAKER_LOCALE=pt_BR

LOG_CHANNEL=daily
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=finance_app
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=false

CACHE_STORE=database
QUEUE_CONNECTION=sync
```

### 8.5 Convenções

| Convenção | Decisão |
|---|---|
| Namespacing | PSR-4 padrão Laravel. |
| Form Requests | Toda rota POST com input do usuário tem seu `FormRequest`. |
| Mensagens de validação | Sempre em pt-BR diretamente no `messages()` do Request. |
| Componentes Blade | Class-based (`app/View/Components/` + view). |
| Testes | PHPUnit Feature tests para fluxo HTTP; Unit só onde fizer sentido. |
| Code style | `laravel/pint` rodado antes de commit. |
| Acentuação | Diacríticos plenos em toda string de UI/erro/log voltado ao usuário. |

### 8.6 `.gitignore`

Padrão Laravel + adições:

```
/node_modules
/public/build
/public/hot
/public/storage
/storage/*.key
/vendor
.env
.env.backup
.env.production
.phpactor.json
.phpunit.result.cache
Homestead.json
Homestead.yaml
npm-debug.log
yarn-error.log
/.idea
/.vscode
```

### 8.7 Total de arquivos novos

Aproximadamente **48 arquivos novos** ao final da Fatia 1 (incluindo migrations, controllers, models, requests, middleware, command, view components PHP, Blade views, CSS/JS, testes e arquivos de root).

---

## 9. Critérios de aceitação

A Fatia 1 está "pronta" quando todos os itens abaixo passam.

### 9.1 Funcionais

1. **Setup local funciona end-to-end:** `composer install && npm install && npm run build` sem erro; `php artisan migrate` cria as 3 tabelas; `php artisan serve` sobe app acessível em `http://localhost:8000`; GET `/` redireciona para `/login`.
2. **`user:create` cria usuário corretamente:** registro persistido, senha temporária impressa uma única vez, bcrypt aplicado, `must_change_password=true`. Falha com mensagem em pt-BR nos casos: email duplicado, email inválido (RFC), nome vazio após trim, nome com mais de 120 caracteres.
3. **Login funciona:** credenciais corretas criam sessão e cookie HttpOnly; credenciais erradas voltam ao form com "Credenciais inválidas."; mensagens de campo em pt-BR; `session()->regenerate()` chamado; `last_login_at` e `last_login_ip` populados.
4. **Troca forçada de senha:** usuário com `must_change_password=true` é redirecionado para `/password/change`; não consegue acessar `/dashboard` antes de trocar; validações de tamanho mínimo, igual à temporária e confirmação funcionam; após sucesso, flag é zerada e usuário vai ao dashboard.
5. **Dashboard:** GET `/dashboard` exige sessão autenticada; sem sessão redireciona para `/login`; com sessão renderiza "Bem-vindo, {nome}." dentro do layout completo; itens da sidebar futuros aparecem desabilitados com tooltip "Em breve".
6. **Logout:** POST `/logout` (CSRF protegido) invalida sessão; cookie eliminado; redirect para `/login`; acesso posterior a `/dashboard` redireciona para `/login`.
7. **Rate limit no login:** 5 falhas seguidas no POST `/login` (mesmo IP) → 6ª retorna 429 com mensagem amigável.

### 9.2 Não-funcionais

8. **Segurança:** CSRF em todos POSTs; cookie HttpOnly + SameSite=Lax (+ Secure em produção); headers `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` em toda resposta; senha nunca em logs nem em response.
9. **Acessibilidade:** login navegável só com teclado; focus ring visível; labels associadas a inputs; `aria-label` em botões só com ícone; contraste WCAG AA validado.
10. **Responsividade:** login funcional em viewport 375px (iPhone SE); dashboard com sidebar oculta + bottom nav em <768px; sidebar fixa 260px em ≥1024px.
11. **Localização:** todas as mensagens visíveis em pt-BR com acentuação plena; `APP_TIMEZONE=America/Sao_Paulo` aplicado; helper JS `formatCurrency` registrado (mesmo sem uso ativo nesta fatia).

### 9.3 Testes automatizados (PHPUnit)

12. **Todos os testes passam (`php artisan test`):**
    - `LoginTest::test_redirects_to_login_when_unauthenticated`
    - `LoginTest::test_logs_in_with_valid_credentials`
    - `LoginTest::test_rejects_invalid_credentials`
    - `LoginTest::test_validation_messages_are_in_portuguese`
    - `LoginTest::test_regenerates_session_id_on_login`
    - `LoginTest::test_updates_last_login_metadata`
    - `LoginTest::test_redirects_to_change_password_when_flag_is_set`
    - `LogoutTest::test_invalidates_session_and_redirects_to_login`
    - `ChangePasswordTest::test_rejects_short_password`
    - `ChangePasswordTest::test_rejects_same_as_temporary`
    - `ChangePasswordTest::test_clears_must_change_flag_on_success`
    - `RateLimitTest::test_blocks_after_5_failed_attempts`
    - `DashboardAccessTest::test_requires_authentication`
    - `DashboardAccessTest::test_blocks_when_password_must_change`
    - `CreateUserCommandTest::test_creates_user_with_temporary_password`
    - `CreateUserCommandTest::test_rejects_duplicate_email`

### 9.4 Documentação

13. **README.md cobre:** pré-requisitos (PHP 8.2, Composer, Node 20+, MySQL 8); setup passo a passo; como rodar testes; como rodar em dev com hot reload; resumo da estrutura; menção às próximas fatias (sem compromisso de prazo).

### 9.5 Demo aceitável

14. Em uma demo de 5 minutos, é possível: criar usuário via CLI; logar com senha temporária; trocar a senha; ver dashboard com "Bem-vindo, {nome}."; fazer logout; ser barrado ao tentar `/dashboard` direto; ver a app em mobile (DevTools 375px) e desktop sem layout quebrado.

---

## 10. Riscos e premissas

### 10.1 Premissas

- O usuário tem PHP 8.2+, Composer, Node 20+ e MySQL 8 instalados localmente (a forma — XAMPP, Laragon, WSL, Docker — é decisão do usuário e não afeta o design).
- O ambiente final de produção será também Apache 2.4 + PHP-FPM + MySQL 8 (conforme spec original), mas a Fatia 1 não toca em configuração de produção.
- O usuário aceita o overhead mínimo de uma fatia de fundação que ainda não tem valor financeiro visível (login + dashboard "Bem-vindo"). Esse investimento se paga nas fatias seguintes.

### 10.2 Riscos identificados

| Risco | Mitigação |
|---|---|
| Subestimar a complexidade do design system "Dark Finance" da Fatia 4 e querer adiantar muita coisa visual aqui. | Fatia 1 entrega apenas componentes Blade base; refinamento visual fica para a Fatia 4. |
| `must_change_password` virar atrito desnecessário. | Pode ser desativado por flag em `.env` em uma fatia futura se a UX incomodar. |
| Tabela `sessions` crescer sem rotina de limpeza. | Laravel limpa sessões expiradas automaticamente via probabilidade configurável; suficiente para o volume esperado. |
| Senha temporária no terminal ser vista por terceiros. | Documentar no README que o admin deve executar o comando em ambiente privado. |

---

## 11. Próximas fatias (preview, sem compromisso de prazo)

- **Fatia 2** — Pluggy walking-skeleton: `PluggyService`, proxy backend, widget integration, conectar 1 banco e ver dados brutos.
- **Fatia 3** — Dashboard com dados reais: saldo total, gráficos de evolução, lista de transações.
- **Fatia 4** — Design system completo + polish.
- **Fatias 5–10** — Funcionalidades de negócio (transações, orçamentos, valores a receber, gastos fixos, relatórios, configurações).

---

## 12. Aprovações

| Quem | O que aprovou | Data |
|---|---|---|
| Leonardo | Decomposição em 10 fatias verticais | 2026-05-25 |
| Leonardo | Decisões arquiteturais (Laravel 11, Blade+Alpine, Sessions, multi-user restrito, Artisan CLI) | 2026-05-25 |
| Leonardo | Schema da Fatia 1 (`users`, `sessions`, `cache`) | 2026-05-25 |
| Leonardo | Fluxo de autenticação (Sessions + middleware + rate limit) | 2026-05-25 |
| Leonardo | Layout base + design system mínimo | 2026-05-25 |
| Leonardo | Estrutura de arquivos | 2026-05-25 |
| Leonardo | Critérios de aceitação | 2026-05-25 |
| Leonardo | **Spec consolidado** | _Pendente — em revisão_ |

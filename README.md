# FinanceApp

Aplicativo web de gestão financeira pessoal com sincronização bancária via Pluggy (Open Finance).

> **Status atual:** Fatia 1 (Fundação + Auth) implementada. Sem integração Pluggy ainda. Testes automatizados serão adicionados em fase separada. Veja `docs/superpowers/specs/` e `docs/superpowers/plans/` para detalhes da decomposição em fatias.

---

## Pré-requisitos

- **PHP 8.2+** com as extensões `openssl`, `pdo_sqlite`, `mbstring`, `fileinfo`, `curl`, `zip`
- **Composer 2.x**
- **Node.js 20+** e npm
- **Git**

> A Fatia 1 usa SQLite embarcado no PHP. Sem necessidade de servidor MySQL/MariaDB local. Esta decisão está documentada em `docs/superpowers/specs/2026-05-25-fatia1-fundacao-auth-design.md`.

### Instalação local sem direitos de administrador

Se a máquina não tiver PHP/Composer pré-instalados:

```powershell
# PHP via winget (instala em AppData, sem UAC)
winget install --id PHP.PHP.8.2 --silent --accept-package-agreements

# Composer (download do phar oficial)
$composerDir = "$env:LOCALAPPDATA\Composer"
New-Item -ItemType Directory -Path $composerDir -Force | Out-Null
Invoke-WebRequest -Uri "https://getcomposer.org/installer" -OutFile "$composerDir\composer-setup.php"
php "$composerDir\composer-setup.php" --install-dir="$composerDir" --filename=composer.phar
Set-Content -Path "$composerDir\composer.bat" -Value "@echo off`r`nphp `"%~dp0composer.phar`" %*" -Encoding ASCII

# Adicionar ao PATH do usuário (uma vez)
$phpDir = "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe"
[Environment]::SetEnvironmentVariable("Path", "$phpDir;$composerDir;" + [Environment]::GetEnvironmentVariable("Path","User"), "User")
```

Reabrir o terminal e validar:

```powershell
php -v          # 8.2.x
composer -V     # 2.x
node -v         # >= 20
```

---

## Setup do projeto

```powershell
# Clonar
git clone <url-do-repo> finance
cd finance

# Configurar ambiente
Copy-Item .env.example .env
php artisan key:generate

# Dependências
composer install
npm install

# Banco e migrations
php artisan migrate

# Build dos assets de frontend
npm run build

# Criar o primeiro usuário (anotar a senha temporária impressa)
php artisan user:create seu@email.com "Seu Nome"

# Subir o servidor
php artisan serve
```

Acessar `http://localhost:8000`. Logar com a senha temporária e, no primeiro acesso, o sistema obrigará a troca.

---

## Desenvolvimento (com hot reload)

Em dois terminais:

```powershell
# Terminal 1 — Vite
npm run dev
```

```powershell
# Terminal 2 — PHP
php artisan serve
```

---

## Comandos úteis

| Comando | O que faz |
|---|---|
| `php artisan user:create <email> "<Nome>"` | Cria um usuário com senha temporária |
| `php artisan migrate:fresh` | Recria todas as tabelas do zero |
| `php artisan route:list` | Lista as rotas registradas |
| `php artisan view:clear` | Limpa cache das views Blade |
| `npm run build` | Compila assets para produção |
| `npm run dev` | Vite em modo watch para desenvolvimento |

---

## Estrutura do projeto

```
finance/
├── app/
│   ├── Console/Commands/CreateUserCommand.php   php artisan user:create
│   ├── Http/
│   │   ├── Controllers/Auth/                    LoginController, PasswordController
│   │   ├── Controllers/DashboardController.php
│   │   ├── Middleware/                          PasswordChanged, SecurityHeaders
│   │   └── Requests/                            LoginRequest, ChangePasswordRequest
│   ├── Models/User.php
│   └── View/Components/                         Button, Input, Card, Alert, Icon,
│                                                AuthLayout, Layout, Sidebar, Topbar
├── database/
│   └── migrations/                              users, sessions, cache
├── resources/
│   ├── css/app.css                              Variáveis CSS do tema dark-finance
│   ├── js/app.js                                Bootstrap Alpine + formatCurrency
│   └── views/                                   Componentes e páginas Blade
├── routes/web.php                               7 rotas da Fatia 1
└── docs/superpowers/
    ├── specs/                                   Specs por fatia
    └── plans/                                   Planos de implementação
```

---

## Padrões adotados

- **Acentuação pt-BR plena** em toda string de UI, mensagem de erro e log voltado ao usuário.
- **Timezone** `America/Sao_Paulo` e **moeda** `BRL` por padrão.
- **Sessions nativas do Laravel** com cookie HttpOnly + CSRF (sem JWT).
- **Cadastro fechado:** sem rota pública de registro. Admin cria usuários via `php artisan user:create`.
- **Senha temporária** obrigatoriamente trocada no primeiro login.
- **Conventional Commits** em português acentuado.

---

## Próximas fatias

1. ✓ **Fatia 1 — Fundação + Auth** (esta entrega)
2. **Fatia 2 — Pluggy walking-skeleton:** conectar 1 banco real via widget Pluggy e ver dados brutos
3. **Fatia 3 — Dashboard com dados reais:** saldo total, gráfico de evolução, lista de transações
4. **Fatia 4 — Design system completo + polish**
5. **Fatias 5–10 — Funcionalidades de negócio:** transações, orçamentos, valores a receber, gastos fixos, relatórios, configurações

Cada fatia tem seu próprio spec e plano em `docs/superpowers/`.

---

## Testes

Os testes automatizados da Fatia 1 estão planejados em `docs/superpowers/plans/2026-05-25-fatia1-fundacao-auth.md` (Tasks 5, 6, 8, 9, 10, 11, 19) mas foram **adiados intencionalmente** para uma fase de validação dedicada após a implementação inicial.

Quando ativados, rodar com:

```powershell
php artisan test
```

---

## Suporte

Issues internas: anotar no histórico do projeto. Sem repositório remoto público nesta fase.

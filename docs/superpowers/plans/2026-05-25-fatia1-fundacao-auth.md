# Plano de Implementação — FinanceApp Fatia 1 (Fundação + Auth)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Bootstrap de um projeto Laravel 11 com autenticação por sessão funcional, layout Blade base e dashboard mínimo, em conformidade com o spec `docs/superpowers/specs/2026-05-25-fatia1-fundacao-auth-design.md`.

**Architecture:** Laravel 11 server-rendered com Blade + Alpine.js para interatividade leve. Sessions nativas em driver database. Multi-user restrito com criação via comando Artisan. CSS via Tailwind v3 + variáveis CSS para o tema dark-finance. Cada feature segue TDD (failing test → mínima implementação → passing → commit).

**Tech Stack:**
- PHP 8.2 + Laravel 11 + Composer 2.x
- MySQL 8 com InnoDB + utf8mb4
- Blade + Alpine.js 3 + Tailwind CSS 3 + Vite 5
- PHPUnit 11 para testes
- laravel/pint para code style

**Spec de referência:** `docs/superpowers/specs/2026-05-25-fatia1-fundacao-auth-design.md`

---

## Pré-requisitos e verificação de ambiente

Antes de iniciar a Task 1, validar:

```powershell
php -v        # esperado: PHP 8.2.x ou superior
composer -V   # esperado: Composer 2.x
node -v       # esperado: v20.x ou superior
npm -v        # esperado: 10.x ou superior
mysql --version  # esperado: 8.x
git --version
```

Se Node não estiver em 20+, alternar via:

```powershell
# Conforme item 14 das diretrizes globais do Leonardo
cd C:\Users\leonardo.silva\Software\Nodejs\
.\setPath.bat 20.x.x   # substituir x.x pela versão instalada
```

Banco MySQL: deve haver um servidor MySQL 8 rodando local. Criar o database:

```powershell
mysql -u root -p
# No prompt do MySQL:
CREATE DATABASE finance_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

> Se o usuário ainda não autorizou `git init` no diretório do projeto, parar e perguntar antes da Task 1.

---

## Convenções deste plano

### Commits

- **Formato:** Conventional Commits em português acentuado.
- **Tipos usados:** `feat`, `chore`, `test`, `style`, `docs`, `refactor`.
- **Sem rodapés Claude/IA** (item 1 do CLAUDE.md global do Leonardo).
- **Sem emojis** em mensagens de commit.
- **Push apenas com autorização explícita** (item 2 do CLAUDE.md global). Este plano NÃO inclui pushes.

Exemplo:
```
feat: cria comando user:create para gerar contas iniciais via CLI

Permite ao administrador criar usuários multi-user restritos sem
expor um formulário público de registro. A senha temporária é
impressa uma única vez no terminal.
```

### TDD

Cada task que produz código de negócio segue:
1. Escrever teste que falha
2. Rodar e confirmar a falha
3. Implementar o mínimo para passar
4. Rodar e confirmar que passa
5. Commit

### Acentuação

Toda string visível ao usuário e mensagens de validação em pt-BR com diacríticos plenos (item 3 do CLAUDE.md global).

---

## Mapa de arquivos (File Structure)

Arquivos a criar/modificar ao longo do plano. Cada um tem responsabilidade única.

### Migrations
- `database/migrations/2026_05_25_000001_create_users_table.php` — schema da tabela `users`
- `database/migrations/2026_05_25_000002_create_sessions_table.php` — schema da tabela `sessions` (driver database)
- `database/migrations/2026_05_25_000003_create_cache_table.php` — schema da tabela `cache`

### Models e Factories
- `app/Models/User.php` — model Eloquent com fillable, casts, hidden e mutators
- `database/factories/UserFactory.php` — factory para testes

### Commands
- `app/Console/Commands/CreateUserCommand.php` — `php artisan user:create email "Nome"`

### Form Requests
- `app/Http/Requests/LoginRequest.php` — validação do POST /login
- `app/Http/Requests/ChangePasswordRequest.php` — validação do POST /password/change

### Controllers
- `app/Http/Controllers/Auth/LoginController.php` — show/store/destroy
- `app/Http/Controllers/Auth/PasswordController.php` — show/update
- `app/Http/Controllers/DashboardController.php` — index

### Middleware
- `app/Http/Middleware/PasswordChangedMiddleware.php` — bloqueia se must_change_password=true
- `app/Http/Middleware/SecurityHeadersMiddleware.php` — adiciona headers de segurança

### View Components (PHP + Blade)
- `app/View/Components/Button.php` + `resources/views/components/button.blade.php`
- `app/View/Components/Input.php` + `resources/views/components/input.blade.php`
- `app/View/Components/Card.php` + `resources/views/components/card.blade.php`
- `app/View/Components/Alert.php` + `resources/views/components/alert.blade.php`
- `app/View/Components/Icon.php` + `resources/views/components/icon.blade.php`
- `app/View/Components/AuthLayout.php` + `resources/views/components/auth-layout.blade.php`
- `app/View/Components/Layout.php` + `resources/views/components/layout.blade.php`
- `app/View/Components/Sidebar.php` + `resources/views/components/sidebar.blade.php`
- `app/View/Components/Topbar.php` + `resources/views/components/topbar.blade.php`

### Páginas Blade
- `resources/views/auth/login.blade.php`
- `resources/views/auth/change-password.blade.php`
- `resources/views/dashboard.blade.php`

### Frontend assets
- `resources/css/app.css` — variáveis CSS + diretivas Tailwind
- `resources/js/app.js` — bootstrap Alpine
- `tailwind.config.js` — tokens espelhando variáveis CSS
- `vite.config.js` — Laravel Vite plugin
- `postcss.config.js`

### Rotas
- `routes/web.php` — todas as 7 rotas da Fatia 1
- `bootstrap/app.php` — registro dos middlewares custom

### Testes
- `tests/Feature/Auth/LoginTest.php` (7 testes)
- `tests/Feature/Auth/LogoutTest.php` (1 teste)
- `tests/Feature/Auth/ChangePasswordTest.php` (3 testes)
- `tests/Feature/Auth/RateLimitTest.php` (1 teste)
- `tests/Feature/DashboardAccessTest.php` (2 testes)
- `tests/Feature/CreateUserCommandTest.php` (2 testes)
- `tests/Unit/UserModelTest.php`

### Configuração e raiz
- `.env.example`
- `.gitignore` (gerado pelo Laravel + ajustes)
- `README.md`

---

## Task 1: Bootstrap do projeto Laravel 11 e Git

**Files:**
- Create: estrutura inteira do Laravel via Composer
- Create: `.gitignore` (vem do Laravel; conferir)
- Modify: nenhum

- [ ] **Step 1.1: Confirmar autorização de `git init`**

Verificar com o usuário se pode rodar `git init` no diretório do projeto. Sem isso, não há como fazer commits.

- [ ] **Step 1.2: Criar projeto Laravel 11**

Rodar a partir do diretório do projeto (já é o CWD):

```powershell
composer create-project laravel/laravel:^11.0 . --no-interaction
```

Expected: pasta povoada com a estrutura padrão do Laravel 11 (`app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, `vendor/`, `composer.json`, `.env.example`, etc.).

- [ ] **Step 1.3: Inicializar repositório Git**

```powershell
git init
git add .
git status
```

Expected: vários arquivos staged. `.env` NÃO deve aparecer (está no `.gitignore` padrão do Laravel).

- [ ] **Step 1.4: Primeiro commit (scaffold)**

```powershell
git commit -m @'
chore: inicializa scaffold do Laravel 11

Cria a estrutura base do projeto via `composer create-project`.
Sem nenhuma customização; commits seguintes adicionam configuração,
schema e a Fatia 1 de auth.
'@
```

Expected: commit criado com hash, ~70-80 arquivos do Laravel.

- [ ] **Step 1.5: Verificar versões instaladas**

```powershell
php artisan --version
```

Expected: `Laravel Framework 11.x.x`.

```powershell
composer show laravel/framework | findstr versions
```

Expected: versão 11.x confirmada.

---

## Task 2: Configuração de locale, timezone, .env e database

**Files:**
- Modify: `config/app.php` (locale, timezone, faker locale)
- Modify: `config/session.php` (driver database)
- Modify: `config/cache.php` (store database)
- Modify: `.env.example`
- Modify: `.env` (gerado a partir do exemplo)

- [ ] **Step 2.1: Atualizar `.env.example`**

Sobrescrever `.env.example` com:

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

BCRYPT_ROUNDS=12
```

- [ ] **Step 2.2: Copiar `.env.example` para `.env` e gerar APP_KEY**

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Expected: `Application key set successfully.`

- [ ] **Step 2.3: Confirmar `config/app.php`**

Em `config/app.php`, garantir que estes valores leem do `.env`:

```php
'timezone' => env('APP_TIMEZONE', 'America/Sao_Paulo'),
'locale'   => env('APP_LOCALE', 'pt_BR'),
'fallback_locale' => env('APP_FALLBACK_LOCALE', 'pt_BR'),
'faker_locale' => env('APP_FAKER_LOCALE', 'pt_BR'),
```

> No Laravel 11 esses valores já vêm prontos. Apenas verificar que estão lendo do `env()`.

- [ ] **Step 2.4: Testar conexão com o banco**

```powershell
php artisan db:show
```

Expected: tabela com conexão `mysql`, host `127.0.0.1`, database `finance_app`. Se der erro, ajustar credenciais no `.env`.

- [ ] **Step 2.5: Commit**

```powershell
git add .env.example config/
git commit -m @'
chore: configura locale pt_BR, timezone America/Sao_Paulo e banco MySQL

Define os defaults do FinanceApp: idioma e formatação em pt-BR,
fuso de São Paulo, sessões e cache em driver database, bcrypt cost 12.
'@
```

---

## Task 3: Migration de `users`

**Files:**
- Create: `database/migrations/2026_05_25_000001_create_users_table.php`
- Delete: migrations padrão do Laravel para users/password_reset/sessions (se conflitarem)

- [ ] **Step 3.1: Remover migrations padrão conflitantes**

Laravel 11 vem com migrations padrão de `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`. Vamos manter apenas o que precisamos e recriar `users` com nosso schema.

```powershell
Get-ChildItem database\migrations\
```

Expected: 4 ou 5 arquivos. Identificar quais existem e remover os que conflitam:

```powershell
Remove-Item database\migrations\0001_01_01_000000_create_users_table.php
Remove-Item database\migrations\0001_01_01_000001_create_cache_table.php
Remove-Item database\migrations\0001_01_01_000002_create_jobs_table.php
```

> O nome exato dos arquivos pode variar entre minor versions; remover os que correspondem a `users`, `cache`, e `jobs`. Manter qualquer migration de `sessions` que já exista (vamos sobrescrever no Step 4).

- [ ] **Step 3.2: Criar migration de `users` com timestamp correto**

```powershell
php artisan make:migration create_users_table --create=users
```

Expected: arquivo `database/migrations/<timestamp>_create_users_table.php` criado.

Renomear o arquivo para começar com `2026_05_25_000001_` (timestamp determinístico para ordem dos seeders e testes):

```powershell
Get-ChildItem database\migrations\*create_users_table.php | Rename-Item -NewName "2026_05_25_000001_create_users_table.php"
```

- [ ] **Step 3.3: Implementar o schema da migration**

Substituir o conteúdo do arquivo `database/migrations/2026_05_25_000001_create_users_table.php` por:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190)->unique();
            $table->string('password', 255);
            $table->string('avatar', 255)->nullable();
            $table->char('currency', 3)->default('BRL');
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamps();

            $table->index('email', 'idx_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
```

- [ ] **Step 3.4: Rodar a migration**

```powershell
php artisan migrate
```

Expected: `Migrating: 2026_05_25_000001_create_users_table` seguido de `Migrated`.

- [ ] **Step 3.5: Verificar schema no banco**

```powershell
php artisan db:table users
```

Expected: tabela `users` com as 12 colunas definidas, incluindo `must_change_password`, `last_login_at`, `last_login_ip`.

- [ ] **Step 3.6: Commit**

```powershell
git add database/migrations/
git commit -m @'
feat: cria tabela users com campos para auth e auditoria mínima

Schema multi-user com bcrypt password, flag must_change_password para
forçar troca após geração via CLI, e last_login_at/ip para auditoria.
Limita email a 190 caracteres por compatibilidade com utf8mb4 em índice.
'@
```

---

## Task 4: Migrations de `sessions` e `cache`

**Files:**
- Create: `database/migrations/2026_05_25_000002_create_sessions_table.php`
- Create: `database/migrations/2026_05_25_000003_create_cache_table.php`

- [ ] **Step 4.1: Gerar migration canônica de `sessions`**

```powershell
php artisan session:table
```

Expected: cria `database/migrations/<timestamp>_create_sessions_table.php`.

Renomear para timestamp determinístico:

```powershell
Get-ChildItem database\migrations\*create_sessions_table.php | Rename-Item -NewName "2026_05_25_000002_create_sessions_table.php"
```

> O conteúdo gerado pelo Laravel já está correto. Conferir que tem colunas `id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`.

- [ ] **Step 4.2: Gerar migration canônica de `cache`**

```powershell
php artisan cache:table
```

Renomear:

```powershell
Get-ChildItem database\migrations\*create_cache_table.php | Rename-Item -NewName "2026_05_25_000003_create_cache_table.php"
```

- [ ] **Step 4.3: Rodar migrations**

```powershell
php artisan migrate
```

Expected: as duas migrations rodando com sucesso.

- [ ] **Step 4.4: Verificar tabelas criadas**

```powershell
php artisan db:show
```

Expected: 4 tabelas — `migrations`, `users`, `sessions`, `cache` (e possivelmente `cache_locks`).

- [ ] **Step 4.5: Commit**

```powershell
git add database/migrations/
git commit -m @'
feat: cria tabelas sessions e cache em driver database

Usa o gerador canônico do Laravel (session:table, cache:table).
Sessions em banco permite revogação futura por dispositivo; cache em
banco é exigido por SESSION_DRIVER=database e suporta o rate limiter.
'@
```

---

## Task 5: Model User com cast de senha e factory

**Files:**
- Create/Modify: `app/Models/User.php`
- Create/Modify: `database/factories/UserFactory.php`
- Create: `tests/Unit/UserModelTest.php`

- [ ] **Step 5.1: Escrever teste do model**

Criar `tests/Unit/UserModelTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_is_hashed_when_set(): void
    {
        $user = User::factory()->create(['password' => 'senha-teste-123']);

        $this->assertNotEquals('senha-teste-123', $user->password);
        $this->assertTrue(password_verify('senha-teste-123', $user->password));
    }

    public function test_password_is_hidden_in_array_and_json(): void
    {
        $user = User::factory()->create();

        $array = $user->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }

    public function test_must_change_password_is_cast_to_boolean(): void
    {
        $user = User::factory()->create(['must_change_password' => 1]);

        $this->assertIsBool($user->must_change_password);
        $this->assertTrue($user->must_change_password);
    }

    public function test_last_login_at_is_cast_to_datetime(): void
    {
        $user = User::factory()->create(['last_login_at' => now()]);

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $user->last_login_at);
    }
}
```

- [ ] **Step 5.2: Rodar teste e confirmar a falha**

```powershell
php artisan test --filter UserModelTest
```

Expected: testes falham porque o model ainda não tem os casts e hidden corretos.

- [ ] **Step 5.3: Implementar o model `User`**

Substituir `app/Models/User.php` por:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'currency',
        'must_change_password',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'last_login_at'        => 'datetime',
            'must_change_password' => 'boolean',
            'password'             => 'hashed',
        ];
    }
}
```

- [ ] **Step 5.4: Atualizar factory**

Substituir `database/factories/UserFactory.php` por:

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name'                 => fake()->name(),
            'email'                => fake()->unique()->safeEmail(),
            'password'             => static::$password ??= 'senha-padrao-123',
            'currency'             => 'BRL',
            'must_change_password' => false,
            'remember_token'       => Str::random(10),
        ];
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn () => ['must_change_password' => true]);
    }
}
```

- [ ] **Step 5.5: Rodar testes e confirmar verde**

```powershell
php artisan test --filter UserModelTest
```

Expected: 4 testes passando.

- [ ] **Step 5.6: Commit**

```powershell
git add app/Models/User.php database/factories/UserFactory.php tests/Unit/UserModelTest.php
git commit -m @'
feat: implementa model User com casts e factory para testes

Configura fillable, hidden (password, remember_token) e casts (password
hasheada, must_change_password boolean, last_login_at datetime). Factory
expõe estado mustChangePassword() para testes de troca forçada.
'@
```

---

## Task 6: Comando Artisan `user:create`

**Files:**
- Create: `app/Console/Commands/CreateUserCommand.php`
- Create: `tests/Feature/CreateUserCommandTest.php`

- [ ] **Step 6.1: Escrever testes do comando**

Criar `tests/Feature/CreateUserCommandTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_user_with_temporary_password(): void
    {
        $this->artisan('user:create', [
            'email' => 'joao@email.com',
            'name'  => 'João Silva',
        ])
            ->expectsOutputToContain('Usuário criado')
            ->expectsOutputToContain('joao@email.com')
            ->expectsOutputToContain('Senha temporária:')
            ->assertExitCode(0);

        $user = User::where('email', 'joao@email.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('João Silva', $user->name);
        $this->assertTrue($user->must_change_password);
        $this->assertNotSame('', $user->password);
    }

    public function test_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'existente@email.com']);

        $this->artisan('user:create', [
            'email' => 'existente@email.com',
            'name'  => 'Outro',
        ])
            ->expectsOutputToContain('já está em uso')
            ->assertExitCode(1);
    }

    public function test_rejects_invalid_email(): void
    {
        $this->artisan('user:create', [
            'email' => 'nao-eh-email',
            'name'  => 'Nome',
        ])
            ->expectsOutputToContain('e-mail válido')
            ->assertExitCode(1);
    }

    public function test_rejects_blank_name(): void
    {
        $this->artisan('user:create', [
            'email' => 'novo@email.com',
            'name'  => '   ',
        ])
            ->expectsOutputToContain('nome é obrigatório')
            ->assertExitCode(1);
    }
}
```

- [ ] **Step 6.2: Rodar testes e confirmar falha**

```powershell
php artisan test --filter CreateUserCommandTest
```

Expected: 4 testes falhando (`Command "user:create" is not defined.`).

- [ ] **Step 6.3: Criar o comando**

```powershell
php artisan make:command CreateUserCommand
```

Substituir `app/Console/Commands/CreateUserCommand.php` por:

```php
<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateUserCommand extends Command
{
    protected $signature = 'user:create {email : E-mail do novo usuário} {name : Nome do usuário}';

    protected $description = 'Cria um novo usuário com senha temporária.';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $name  = trim((string) $this->argument('name'));

        $validator = Validator::make(
            ['email' => $email, 'name' => $name],
            [
                'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
                'name'  => ['required', 'string', 'min:1', 'max:120'],
            ],
            [
                'email.required' => 'O e-mail é obrigatório.',
                'email.email'    => 'Informe um e-mail válido.',
                'email.max'      => 'O e-mail deve ter no máximo 190 caracteres.',
                'email.unique'   => 'Este e-mail já está em uso.',
                'name.required'  => 'O nome é obrigatório.',
                'name.max'       => 'O nome deve ter no máximo 120 caracteres.',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $temporaryPassword = Str::random(12);

        $user = User::create([
            'email'                => $email,
            'name'                 => $name,
            'password'             => $temporaryPassword,
            'must_change_password' => true,
        ]);

        $this->newLine();
        $this->info('Usuário criado:');
        $this->line("  ID: {$user->id}");
        $this->line("  Email: {$user->email}");
        $this->line("  Senha temporária: {$temporaryPassword}");
        $this->line('  Trocar no primeiro login: SIM');
        $this->newLine();
        $this->comment('Compartilhe a senha por canal seguro. Ela não será mostrada novamente.');

        return self::SUCCESS;
    }
}
```

- [ ] **Step 6.4: Rodar testes e confirmar verde**

```powershell
php artisan test --filter CreateUserCommandTest
```

Expected: 4 testes passando.

- [ ] **Step 6.5: Testar comando manualmente**

```powershell
php artisan user:create leonardo@email.com "Leonardo"
```

Expected: saída em pt-BR com a senha temporária e marcação para trocar no primeiro login.

```powershell
php artisan user:create leonardo@email.com "Leonardo"
```

Expected: erro "Este e-mail já está em uso." (segunda tentativa com mesmo email).

- [ ] **Step 6.6: Commit**

```powershell
git add app/Console/Commands/CreateUserCommand.php tests/Feature/CreateUserCommandTest.php
git commit -m @'
feat: adiciona comando user:create para o admin gerar contas iniciais

Sem registro público nesta fatia, o admin cria usuários via CLI.
Comando valida e-mail (RFC, máx. 190, único) e nome (1-120 após trim),
gera senha temporária de 12 caracteres impressa uma única vez no
terminal e marca must_change_password=true para forçar troca.
'@
```

---

## Task 7: Form Request `LoginRequest`

**Files:**
- Create: `app/Http/Requests/LoginRequest.php`

> Os testes desta classe rodam junto com os do `LoginController` na Task 8. Criamos a Request primeiro porque o Controller depende dela.

- [ ] **Step 7.1: Gerar a Request**

```powershell
php artisan make:request LoginRequest
```

Substituir `app/Http/Requests/LoginRequest.php` por:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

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
            'email.max'         => 'O e-mail deve ter no máximo 190 caracteres.',
            'password.required' => 'Informe sua senha.',
            'password.max'      => 'A senha deve ter no máximo 255 caracteres.',
        ];
    }
}
```

- [ ] **Step 7.2: Commit parcial (será fechado com o controller)**

> Não commit ainda — vamos commitar Request + Controller juntos na Task 8.

---

## Task 8: LoginController + testes de login e logout

**Files:**
- Create: `app/Http/Controllers/Auth/LoginController.php`
- Create: `tests/Feature/Auth/LoginTest.php`
- Create: `tests/Feature/Auth/LogoutTest.php`
- Modify: `routes/web.php` (adicionar rotas)

- [ ] **Step 8.1: Adicionar rotas no `routes/web.php`**

Substituir `routes/web.php` por:

```php
<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/password/change', [PasswordController::class, 'show'])->name('password.change');
    Route::post('/password/change', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('password.changed')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });
});
```

- [ ] **Step 8.2: Escrever testes do LoginController**

Criar `tests/Feature/Auth/LoginTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirects_to_login_when_unauthenticated(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_logs_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email'    => 'leonardo@email.com',
            'password' => 'senha-correta-123',
        ]);

        $response = $this->post('/login', [
            'email'    => 'leonardo@email.com',
            'password' => 'senha-correta-123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email'    => 'leonardo@email.com',
            'password' => 'senha-correta-123',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email'    => 'leonardo@email.com',
            'password' => 'senha-errada',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => 'Credenciais inválidas.']);
        $this->assertGuest();
    }

    public function test_validation_messages_are_in_portuguese(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email'    => '',
            'password' => '',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email'    => 'Informe seu e-mail.',
            'password' => 'Informe sua senha.',
        ]);
    }

    public function test_rejects_malformed_email(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email'    => 'nao-eh-email',
            'password' => 'qualquer',
        ]);

        $response->assertSessionHasErrors(['email' => 'Informe um e-mail válido.']);
    }

    public function test_regenerates_session_id_on_login(): void
    {
        $user = User::factory()->create(['password' => 'senha-correta-123']);

        $previousSessionId = session()->getId();

        $this->post('/login', [
            'email'    => $user->email,
            'password' => 'senha-correta-123',
        ]);

        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_updates_last_login_metadata(): void
    {
        $user = User::factory()->create(['password' => 'senha-correta-123']);

        $this->post('/login', [
            'email'    => $user->email,
            'password' => 'senha-correta-123',
        ]);

        $user->refresh();

        $this->assertNotNull($user->last_login_at);
        $this->assertNotNull($user->last_login_ip);
    }

    public function test_redirects_to_change_password_when_flag_is_set(): void
    {
        $user = User::factory()->mustChangePassword()->create([
            'password' => 'senha-temporaria-123',
        ]);

        $response = $this->post('/login', [
            'email'    => $user->email,
            'password' => 'senha-temporaria-123',
        ]);

        $response->assertRedirect('/password/change');
    }
}
```

- [ ] **Step 8.3: Escrever testes de logout**

Criar `tests/Feature/Auth/LogoutTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalidates_session_and_redirects_to_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->assertAuthenticated();

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
```

- [ ] **Step 8.4: Rodar testes e confirmar falha**

```powershell
php artisan test --filter "LoginTest|LogoutTest"
```

Expected: testes falhando porque `LoginController` ainda não existe.

- [ ] **Step 8.5: Implementar `LoginController`**

```powershell
mkdir app\Http\Controllers\Auth
```

Criar `app/Http/Controllers/Auth/LoginController.php`:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $remember    = $request->boolean('remember');

        if (! Auth::attempt(
            ['email' => $credentials['email'], 'password' => $credentials['password']],
            $remember
        )) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Credenciais inválidas.']);
        }

        $request->session()->regenerate();

        $user = Auth::user();
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
```

- [ ] **Step 8.6: Rodar testes — alguns ainda falham por falta da view e do dashboard**

```powershell
php artisan test --filter "LoginTest|LogoutTest"
```

Expected: testes que dependem de views (`show()`, dashboard) ainda falham com "view not found". Os de comportamento puro (validation, redirect) passam.

> A view e o dashboard são implementados nas Tasks 16-18. Vamos seguir e voltar para confirmar verde no final.

- [ ] **Step 8.7: Commit parcial (apenas controller + request + rotas + testes)**

```powershell
git add app/Http/Requests/LoginRequest.php app/Http/Controllers/Auth/LoginController.php routes/web.php tests/Feature/Auth/LoginTest.php tests/Feature/Auth/LogoutTest.php
git commit -m @'
feat: implementa fluxo de login e logout com sessions nativas

Adiciona LoginRequest com mensagens em pt-BR, LoginController com
regenerate de session id (proteção a session fixation), atualização
de last_login_at/ip e redirecionamento condicional para troca de
senha. Logout invalida sessão e regenera CSRF token.
'@
```

---

## Task 9: ChangePasswordRequest + PasswordController

**Files:**
- Create: `app/Http/Requests/ChangePasswordRequest.php`
- Create: `app/Http/Controllers/Auth/PasswordController.php`
- Create: `tests/Feature/Auth/ChangePasswordTest.php`

- [ ] **Step 9.1: Escrever testes de troca de senha**

Criar `tests/Feature/Auth/ChangePasswordTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejects_short_password(): void
    {
        $user = User::factory()->mustChangePassword()->create([
            'password' => 'temporaria-123',
        ]);

        $response = $this->actingAs($user)
            ->from('/password/change')
            ->post('/password/change', [
                'current_password'      => 'temporaria-123',
                'password'              => 'curta',
                'password_confirmation' => 'curta',
            ]);

        $response->assertSessionHasErrors(['password' => 'A nova senha deve ter pelo menos 10 caracteres.']);
    }

    public function test_rejects_same_as_temporary(): void
    {
        $user = User::factory()->mustChangePassword()->create([
            'password' => 'temporaria-1234',
        ]);

        $response = $this->actingAs($user)
            ->from('/password/change')
            ->post('/password/change', [
                'current_password'      => 'temporaria-1234',
                'password'              => 'temporaria-1234',
                'password_confirmation' => 'temporaria-1234',
            ]);

        $response->assertSessionHasErrors(['password' => 'A nova senha deve ser diferente da temporária.']);
    }

    public function test_rejects_wrong_current_password(): void
    {
        $user = User::factory()->mustChangePassword()->create([
            'password' => 'temporaria-1234',
        ]);

        $response = $this->actingAs($user)
            ->from('/password/change')
            ->post('/password/change', [
                'current_password'      => 'errada',
                'password'              => 'nova-senha-segura',
                'password_confirmation' => 'nova-senha-segura',
            ]);

        $response->assertSessionHasErrors(['current_password' => 'A senha atual está incorreta.']);
    }

    public function test_clears_must_change_flag_on_success(): void
    {
        $user = User::factory()->mustChangePassword()->create([
            'password' => 'temporaria-1234',
        ]);

        $response = $this->actingAs($user)
            ->post('/password/change', [
                'current_password'      => 'temporaria-1234',
                'password'              => 'nova-senha-segura',
                'password_confirmation' => 'nova-senha-segura',
            ]);

        $response->assertRedirect('/dashboard');
        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(password_verify('nova-senha-segura', $user->password));
    }
}
```

- [ ] **Step 9.2: Rodar testes e confirmar falha**

```powershell
php artisan test --filter ChangePasswordTest
```

Expected: testes falhando porque a rota/controller não existem ainda.

- [ ] **Step 9.3: Criar `ChangePasswordRequest`**

```powershell
php artisan make:request ChangePasswordRequest
```

Substituir `app/Http/Requests/ChangePasswordRequest.php` por:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (! Hash::check($value, auth()->user()->password)) {
                        $fail('A senha atual está incorreta.');
                    }
                },
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(10),
                'different:current_password',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Informe sua senha atual.',
            'password.required'         => 'Informe a nova senha.',
            'password.min'              => 'A nova senha deve ter pelo menos 10 caracteres.',
            'password.confirmed'        => 'A confirmação da nova senha não confere.',
            'password.different'        => 'A nova senha deve ser diferente da temporária.',
        ];
    }
}
```

- [ ] **Step 9.4: Criar `PasswordController`**

Criar `app/Http/Controllers/Auth/PasswordController.php`:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.change-password');
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password'             => $request->input('password'),
            'must_change_password' => false,
        ])->save();

        return redirect()
            ->route('dashboard')
            ->with('success', 'Senha alterada com sucesso.');
    }
}
```

- [ ] **Step 9.5: Rodar testes — comportamentais passam, os que dependem de view ainda falham**

```powershell
php artisan test --filter ChangePasswordTest
```

Expected: testes de validação e mutação passam; os que tentam abrir a view (não há nenhum aqui que dependa) passam totalmente. Se houver erro de view "auth.change-password", é porque a Task 17 ainda não rodou — segue.

- [ ] **Step 9.6: Commit**

```powershell
git add app/Http/Requests/ChangePasswordRequest.php app/Http/Controllers/Auth/PasswordController.php tests/Feature/Auth/ChangePasswordTest.php
git commit -m @'
feat: implementa troca de senha forçada no primeiro login

ChangePasswordRequest valida senha atual via Hash::check, mínimo de
10 caracteres e diferença da temporária. Após sucesso, zera
must_change_password e redireciona para o dashboard com flash de
sucesso. Todas as mensagens em pt-BR acentuado.
'@
```

---

## Task 10: Middleware `PasswordChangedMiddleware`

**Files:**
- Create: `app/Http/Middleware/PasswordChangedMiddleware.php`
- Modify: `bootstrap/app.php` (registrar alias `password.changed`)

- [ ] **Step 10.1: Escrever teste do middleware (via DashboardAccessTest)**

Criar `tests/Feature/DashboardAccessTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_authentication(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_blocks_when_password_must_change(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect('/password/change');
        $response->assertSessionHas('warning', 'Troque sua senha temporária antes de continuar.');
    }
}
```

- [ ] **Step 10.2: Rodar e confirmar falha**

```powershell
php artisan test --filter DashboardAccessTest
```

Expected: o segundo teste falha porque o middleware não existe ainda.

- [ ] **Step 10.3: Criar o middleware**

```powershell
php artisan make:middleware PasswordChangedMiddleware
```

Substituir `app/Http/Middleware/PasswordChangedMiddleware.php` por:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PasswordChangedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            return redirect()
                ->route('password.change')
                ->with('warning', 'Troque sua senha temporária antes de continuar.');
        }

        return $next($request);
    }
}
```

- [ ] **Step 10.4: Registrar o alias no `bootstrap/app.php`**

Em `bootstrap/app.php`, ajustar a chamada `->withMiddleware(function (Middleware $middleware) { ... })` para incluir:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'password.changed' => \App\Http\Middleware\PasswordChangedMiddleware::class,
    ]);
})
```

- [ ] **Step 10.5: Rodar testes e confirmar verde (parcial)**

```powershell
php artisan test --filter DashboardAccessTest
```

Expected: `test_blocks_when_password_must_change` passa. O `test_requires_authentication` já passava.

- [ ] **Step 10.6: Commit**

```powershell
git add app/Http/Middleware/PasswordChangedMiddleware.php bootstrap/app.php tests/Feature/DashboardAccessTest.php
git commit -m @'
feat: bloqueia acesso à área autenticada até troca de senha temporária

Middleware password.changed checa must_change_password do usuário
logado e redireciona para /password/change com mensagem flash se o
flag estiver ativo. Registra alias no bootstrap/app.php.
'@
```

---

## Task 11: Middleware `SecurityHeadersMiddleware` global

**Files:**
- Create: `app/Http/Middleware/SecurityHeadersMiddleware.php`
- Modify: `bootstrap/app.php` (registrar como global na pilha `web`)
- Create: `tests/Feature/SecurityHeadersTest.php`

- [ ] **Step 11.1: Escrever teste**

Criar `tests/Feature/SecurityHeadersTest.php`:

```php
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_adds_security_headers_to_responses(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
```

- [ ] **Step 11.2: Rodar e confirmar falha**

```powershell
php artisan test --filter SecurityHeadersTest
```

Expected: falha — header `X-Frame-Options` ausente.

- [ ] **Step 11.3: Criar o middleware**

```powershell
php artisan make:middleware SecurityHeadersMiddleware
```

Substituir `app/Http/Middleware/SecurityHeadersMiddleware.php` por:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
```

- [ ] **Step 11.4: Registrar global no `bootstrap/app.php`**

Ajustar `->withMiddleware(...)`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);

    $middleware->alias([
        'password.changed' => \App\Http\Middleware\PasswordChangedMiddleware::class,
    ]);
})
```

- [ ] **Step 11.5: Rodar testes e confirmar verde**

```powershell
php artisan test --filter SecurityHeadersTest
```

Expected: passa.

- [ ] **Step 11.6: Commit**

```powershell
git add app/Http/Middleware/SecurityHeadersMiddleware.php bootstrap/app.php tests/Feature/SecurityHeadersTest.php
git commit -m @'
feat: aplica headers de segurança HTTP em todas as respostas

Middleware global injeta X-Frame-Options DENY, X-Content-Type-Options
nosniff e Referrer-Policy strict-origin-when-cross-origin. Mitiga
clickjacking, MIME sniffing e leakage de referrer para terceiros.
'@
```

---

## Task 12: DashboardController (mínimo)

**Files:**
- Create: `app/Http/Controllers/DashboardController.php`

> A view será criada na Task 18. Aqui só o controller para fechar as rotas.

- [ ] **Step 12.1: Criar o controller**

Criar `app/Http/Controllers/DashboardController.php`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard');
    }
}
```

- [ ] **Step 12.2: Commit (parcial — sem testes aqui; cobertos por DashboardAccessTest e tests que rodam na fase final)**

```powershell
git add app/Http/Controllers/DashboardController.php
git commit -m @'
feat: cria DashboardController para renderizar a tela inicial autenticada
'@
```

---

## Task 13: Configurar Tailwind + Vite + Alpine

**Files:**
- Modify: `package.json`
- Modify: `vite.config.js`
- Create: `tailwind.config.js`
- Create: `postcss.config.js`
- Modify: `resources/css/app.css`
- Modify: `resources/js/app.js`

- [ ] **Step 13.1: Atualizar `package.json`**

Substituir `package.json` por:

```json
{
  "private": true,
  "type": "module",
  "engines": {
    "node": ">=20"
  },
  "scripts": {
    "dev": "vite",
    "build": "vite build"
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

- [ ] **Step 13.2: Instalar dependências**

```powershell
npm install
```

Expected: `node_modules/` criado, `package-lock.json` atualizado, sem erros.

- [ ] **Step 13.3: Criar `tailwind.config.js`**

Criar `tailwind.config.js`:

```js
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
  ],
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
        'text-primary':   'var(--text-primary)',
        'text-secondary': 'var(--text-secondary)',
        'text-muted':     'var(--text-muted)',
      },
      fontFamily: {
        display: ['var(--font-display)', 'sans-serif'],
        body:    ['var(--font-body)', 'sans-serif'],
        mono:    ['var(--font-mono)', 'monospace'],
      },
      borderRadius: {
        card: '16px',
      },
      boxShadow: {
        card: 'var(--shadow-card)',
      },
    },
  },
  plugins: [forms],
};
```

- [ ] **Step 13.4: Criar `postcss.config.js`**

Criar `postcss.config.js`:

```js
export default {
  plugins: {
    tailwindcss: {},
    autoprefixer: {},
  },
};
```

- [ ] **Step 13.5: Atualizar `resources/css/app.css`**

Substituir `resources/css/app.css` por:

```css
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap');

@tailwind base;
@tailwind components;
@tailwind utilities;

:root {
  --bg-primary:   #0f1117;
  --bg-secondary: #1a1d2e;
  --bg-card:      #1e2133;
  --bg-tertiary:  #252840;

  --accent-primary: #00d4a8;
  --accent-danger:  #ff4757;
  --accent-success: #2ed573;

  --text-primary:   #f0f2ff;
  --text-secondary: #8892b0;
  --text-muted:     #4a5568;

  --border-subtle: rgba(255, 255, 255, 0.06);
  --border-accent: rgba(0, 212, 168, 0.3);
  --shadow-card:   0 4px 24px rgba(0, 0, 0, 0.4);

  --font-display: 'DM Sans', system-ui, sans-serif;
  --font-body:    'Inter', system-ui, sans-serif;
  --font-mono:    'JetBrains Mono', monospace;
}

html, body {
  background-color: var(--bg-primary);
  color: var(--text-primary);
  font-family: var(--font-body);
}

h1, h2, h3, h4 {
  font-family: var(--font-display);
}

:focus-visible {
  outline: 2px solid var(--accent-primary);
  outline-offset: 2px;
}
```

- [ ] **Step 13.6: Atualizar `resources/js/app.js`**

Substituir `resources/js/app.js` por:

```js
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

window.formatCurrency = (value) =>
  new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
  }).format(value);
```

- [ ] **Step 13.7: Verificar `vite.config.js`**

O Laravel 11 já gera um `vite.config.js` correto. Garantir que aponta para os entries certos:

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.js'],
      refresh: true,
    }),
  ],
});
```

- [ ] **Step 13.8: Build de validação**

```powershell
npm run build
```

Expected: `public/build/` criado com `manifest.json` e os assets.

- [ ] **Step 13.9: Commit**

```powershell
git add package.json package-lock.json tailwind.config.js postcss.config.js vite.config.js resources/css/app.css resources/js/app.js
git commit -m @'
feat: configura Tailwind v3, Alpine.js e Vite com tema dark-finance

Define variáveis CSS com a paleta minimalista da Fatia 1 (backgrounds,
acentos, texto, bordas, sombras) e expõe via tokens Tailwind. Importa
DM Sans, Inter e JetBrains Mono. Alpine inicializado no bootstrap JS,
helper formatCurrency em window para uso em visões futuras.
'@
```

---

## Task 14: Componentes Blade base (Button, Input, Card, Alert, Icon)

**Files:**
- Create: 5 classes em `app/View/Components/`
- Create: 5 views em `resources/views/components/`

- [ ] **Step 14.1: Gerar componentes**

```powershell
php artisan make:component Button
php artisan make:component Input
php artisan make:component Card
php artisan make:component Alert
php artisan make:component Icon
```

Expected: 5 pares (PHP class + Blade view) gerados.

- [ ] **Step 14.2: Implementar `Button`**

Substituir `app/View/Components/Button.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Button extends Component
{
    public function __construct(
        public string $variant = 'primary',
        public string $type = 'button',
    ) {}

    public function classes(): string
    {
        $base = 'inline-flex items-center justify-center px-4 py-2 rounded-card font-display font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2';

        return match ($this->variant) {
            'primary'   => "{$base} bg-accent text-bg-primary hover:opacity-90 focus-visible:outline-accent",
            'secondary' => "{$base} bg-bg-tertiary text-text-primary hover:bg-bg-card focus-visible:outline-text-secondary",
            'danger'    => "{$base} bg-accent-danger text-white hover:opacity-90 focus-visible:outline-accent-danger",
            default     => $base,
        };
    }

    public function render(): View
    {
        return view('components.button');
    }
}
```

Substituir `resources/views/components/button.blade.php`:

```blade
<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => $classes()]) }}
>
    {{ $slot }}
</button>
```

- [ ] **Step 14.3: Implementar `Input`**

Substituir `app/View/Components/Input.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Input extends Component
{
    public function __construct(
        public string $name,
        public string $label,
        public string $type = 'text',
        public ?string $value = null,
        public bool $required = false,
        public ?string $autocomplete = null,
    ) {}

    public function id(): string
    {
        return 'input-' . str_replace(['[', ']', '.'], '-', $this->name);
    }

    public function render(): View
    {
        return view('components.input');
    }
}
```

Substituir `resources/views/components/input.blade.php`:

```blade
<div class="flex flex-col gap-1">
    <label for="{{ $id() }}" class="text-sm text-text-secondary font-medium">
        {{ $label }}
        @if ($required)
            <span class="text-accent-danger" aria-label="obrigatório">*</span>
        @endif
    </label>
    <input
        id="{{ $id() }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $value ?? old($name) }}"
        @if ($required) required @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        {{ $attributes->merge([
            'class' => 'bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-4 py-2 text-text-primary placeholder:text-text-muted focus-visible:border-accent',
        ]) }}
    />
    @error($name)
        <p class="text-sm text-accent-danger" role="alert">{{ $message }}</p>
    @enderror
</div>
```

- [ ] **Step 14.4: Implementar `Card`**

Substituir `app/View/Components/Card.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Card extends Component
{
    public function render(): View
    {
        return view('components.card');
    }
}
```

Substituir `resources/views/components/card.blade.php`:

```blade
<div {{ $attributes->merge(['class' => 'bg-bg-card border border-[color:var(--border-subtle)] rounded-card shadow-card p-6']) }}>
    {{ $slot }}
</div>
```

- [ ] **Step 14.5: Implementar `Alert`**

Substituir `app/View/Components/Alert.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Alert extends Component
{
    public function __construct(public string $type = 'success') {}

    public function classes(): string
    {
        return match ($this->type) {
            'success' => 'bg-accent-success/10 border-accent-success/30 text-accent-success',
            'warning' => 'bg-yellow-500/10 border-yellow-500/30 text-yellow-300',
            'error'   => 'bg-accent-danger/10 border-accent-danger/30 text-accent-danger',
            default   => 'bg-bg-tertiary border-[color:var(--border-subtle)] text-text-secondary',
        };
    }

    public function render(): View
    {
        return view('components.alert');
    }
}
```

Substituir `resources/views/components/alert.blade.php`:

```blade
<div role="alert" class="border rounded-card px-4 py-3 text-sm {{ $classes() }}">
    {{ $slot }}
</div>
```

- [ ] **Step 14.6: Implementar `Icon` (apenas os ícones usados na Fatia 1)**

Substituir `app/View/Components/Icon.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Icon extends Component
{
    public function __construct(
        public string $name,
        public int $size = 20,
    ) {}

    public function render(): View
    {
        return view('components.icon');
    }
}
```

Substituir `resources/views/components/icon.blade.php` (Heroicons outline, apenas os necessários nesta fatia):

```blade
@php
    $paths = [
        'dashboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />',
        'accounts'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9V6.75A2.25 2.25 0 014.5 4.5h15A2.25 2.25 0 0121.75 6.75V9m-19.5 0v8.25A2.25 2.25 0 004.5 19.5h15a2.25 2.25 0 002.25-2.25V9m-19.5 0h19.5" />',
        'transactions' => '<path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />',
        'budgets'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />',
        'receivable' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375M3.75 18.75h16.5M16.5 12a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z" />',
        'reports'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625z" />',
        'settings'  => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.397.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.107-1.204l-.527-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
        'logout'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />',
        'menu'      => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />',
        'chevron-down' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />',
        'eye'       => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
        'eye-off'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />',
    ];
    $path = $paths[$name] ?? '';
@endphp

<svg
    xmlns="http://www.w3.org/2000/svg"
    fill="none"
    viewBox="0 0 24 24"
    stroke-width="1.5"
    stroke="currentColor"
    width="{{ $size }}"
    height="{{ $size }}"
    aria-hidden="true"
    {{ $attributes }}
>{!! $path !!}</svg>
```

- [ ] **Step 14.7: Verificar componentes não quebram a aplicação**

```powershell
php artisan view:clear
php artisan test --filter SecurityHeadersTest
```

Expected: passa (verifica que pelo menos a rota /login renderiza sem erro de view).

> Se aparecer erro de view "auth.login" ainda, é esperado — vamos criar na Task 16.

- [ ] **Step 14.8: Commit**

```powershell
git add app/View/Components/ resources/views/components/
git commit -m @'
feat: adiciona componentes Blade base do design system da Fatia 1

Button (primary/secondary/danger), Input com label e estado de erro,
Card container, Alert (success/warning/error) e Icon usando Heroicons
inline SVG. Todos com tokens do tema dark-finance e foco em
acessibilidade (focus ring, aria-label, role=alert).
'@
```

---

## Task 15: Componentes Blade de layout (AuthLayout, Layout, Sidebar, Topbar)

**Files:**
- Create: 4 classes + 4 views

- [ ] **Step 15.1: Gerar componentes**

```powershell
php artisan make:component AuthLayout
php artisan make:component Layout
php artisan make:component Sidebar
php artisan make:component Topbar
```

- [ ] **Step 15.2: Implementar `AuthLayout` (login e troca de senha)**

Substituir `app/View/Components/AuthLayout.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AuthLayout extends Component
{
    public function __construct(public string $title = 'FinanceApp') {}

    public function render(): View
    {
        return view('components.auth-layout');
    }
}
```

Substituir `resources/views/components/auth-layout.blade.php`:

```blade
<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex items-center justify-center p-4">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 bg-accent text-bg-primary px-3 py-1 rounded-card">
        Pular para o conteúdo
    </a>
    <main id="main" class="w-full max-w-md">
        <x-card>
            {{ $slot }}
        </x-card>
    </main>
</body>
</html>
```

- [ ] **Step 15.3: Implementar `Layout` (área autenticada)**

Substituir `app/View/Components/Layout.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Layout extends Component
{
    public function __construct(public string $title = 'FinanceApp') {}

    public function render(): View
    {
        return view('components.layout');
    }
}
```

Substituir `resources/views/components/layout.blade.php`:

```blade
<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - FinanceApp</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full" x-data="{ sidebarOpen: false }">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 bg-accent text-bg-primary px-3 py-1 rounded-card">
        Pular para o conteúdo
    </a>

    <div class="flex min-h-screen">
        <x-sidebar />

        <div class="flex-1 flex flex-col">
            <x-topbar :title="$title" />

            <main id="main" class="flex-1 p-6">
                @if (session('success'))
                    <div class="mb-4">
                        <x-alert type="success">{{ session('success') }}</x-alert>
                    </div>
                @endif
                @if (session('warning'))
                    <div class="mb-4">
                        <x-alert type="warning">{{ session('warning') }}</x-alert>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
```

- [ ] **Step 15.4: Implementar `Sidebar`**

Substituir `app/View/Components/Sidebar.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Sidebar extends Component
{
    public function items(): array
    {
        return [
            ['route' => 'dashboard', 'icon' => 'dashboard',     'label' => 'Dashboard',    'enabled' => true],
            ['route' => null,        'icon' => 'accounts',      'label' => 'Contas',       'enabled' => false],
            ['route' => null,        'icon' => 'transactions',  'label' => 'Transações',   'enabled' => false],
            ['route' => null,        'icon' => 'budgets',       'label' => 'Orçamentos',    'enabled' => false],
            ['route' => null,        'icon' => 'receivable',    'label' => 'Receber',      'enabled' => false],
            ['route' => null,        'icon' => 'reports',       'label' => 'Relatórios',    'enabled' => false],
            ['route' => null,        'icon' => 'settings',      'label' => 'Configurações', 'enabled' => false],
        ];
    }

    public function render(): View
    {
        return view('components.sidebar');
    }
}
```

Substituir `resources/views/components/sidebar.blade.php`:

```blade
<aside
    class="hidden lg:flex flex-col w-[260px] bg-bg-secondary border-r border-[color:var(--border-subtle)] p-4"
    :class="sidebarOpen ? 'fixed inset-y-0 left-0 z-40 flex' : ''"
>
    <div class="flex items-center gap-2 mb-8 px-2">
        <span class="text-2xl">\u{1F3E6}</span>
        <span class="font-display font-bold text-lg">FinanceApp</span>
    </div>

    <nav class="flex-1 flex flex-col gap-1" aria-label="Navegação principal">
        @foreach ($items() as $item)
            @if ($item['enabled'] && $item['route'])
                <a
                    href="{{ route($item['route']) }}"
                    @class([
                        'flex items-center gap-3 px-3 py-2 rounded-card text-text-secondary hover:bg-bg-tertiary hover:text-text-primary transition',
                        'bg-accent/10 text-accent' => request()->routeIs($item['route']),
                    ])
                >
                    <x-icon :name="$item['icon']" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @else
                <span
                    class="flex items-center gap-3 px-3 py-2 rounded-card text-text-muted cursor-not-allowed"
                    title="Em breve"
                    aria-disabled="true"
                >
                    <x-icon :name="$item['icon']" />
                    <span>{{ $item['label'] }}</span>
                </span>
            @endif
        @endforeach
    </nav>

    <div class="pt-4 border-t border-[color:var(--border-subtle)]">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="flex items-center gap-3 px-3 py-2 rounded-card text-text-secondary hover:bg-bg-tertiary hover:text-text-primary transition w-full"
            >
                <x-icon name="logout" />
                <span>Sair</span>
            </button>
        </form>
    </div>
</aside>
```

- [ ] **Step 15.5: Implementar `Topbar`**

Substituir `app/View/Components/Topbar.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Topbar extends Component
{
    public function __construct(public string $title = '') {}

    public function render(): View
    {
        return view('components.topbar');
    }
}
```

Substituir `resources/views/components/topbar.blade.php`:

```blade
<header class="flex items-center justify-between bg-bg-secondary border-b border-[color:var(--border-subtle)] px-4 py-3 lg:px-6">
    <div class="flex items-center gap-3">
        <button
            type="button"
            class="lg:hidden p-2 rounded-card hover:bg-bg-tertiary"
            @click="sidebarOpen = !sidebarOpen"
            aria-label="Abrir menu"
        >
            <x-icon name="menu" />
        </button>
        <h1 class="font-display text-lg font-semibold">{{ $title }}</h1>
    </div>

    <div x-data="{ open: false }" @click.outside="open = false" class="relative">
        <button
            type="button"
            class="flex items-center gap-2 px-3 py-1 rounded-card hover:bg-bg-tertiary"
            @click="open = !open"
            aria-haspopup="menu"
            :aria-expanded="open"
        >
            <span class="w-8 h-8 rounded-full bg-accent text-bg-primary flex items-center justify-center font-display font-bold">
                {{ mb_strtoupper(mb_substr(auth()->user()->name ?? '?', 0, 1)) }}
            </span>
            <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
            <x-icon name="chevron-down" :size="16" />
        </button>
        <div
            x-show="open"
            x-transition
            x-cloak
            class="absolute right-0 mt-2 w-48 bg-bg-card border border-[color:var(--border-subtle)] rounded-card shadow-card overflow-hidden"
            role="menu"
        >
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full text-left px-4 py-2 hover:bg-bg-tertiary"
                    role="menuitem"
                >
                    Sair
                </button>
            </form>
        </div>
    </div>
</header>

<style>[x-cloak] { display: none !important; }</style>
```

- [ ] **Step 15.6: Verificar build**

```powershell
npm run build
php artisan view:clear
```

Expected: build sem erros.

- [ ] **Step 15.7: Commit**

```powershell
git add app/View/Components/ resources/views/components/
git commit -m @'
feat: implementa AuthLayout, Layout, Sidebar e Topbar do shell de UI

AuthLayout centraliza card para login/troca de senha. Layout monta
sidebar (lg+), topbar (com toggle mobile e dropdown do avatar) e
área de conteúdo com flashes de success/warning. Sidebar lista os
itens da Fatia 1 (Dashboard ativo) e os futuros desabilitados com
tooltip "Em breve" e aria-disabled.
'@
```

---

## Task 16: Página `login.blade.php`

**Files:**
- Create: `resources/views/auth/login.blade.php`

- [ ] **Step 16.1: Criar a view**

```powershell
mkdir resources\views\auth
```

Criar `resources/views/auth/login.blade.php`:

```blade
<x-auth-layout title="Entrar no FinanceApp">
    <h1 class="text-2xl font-display font-bold mb-6">Entrar no FinanceApp</h1>

    @if ($errors->any() && ! $errors->hasBag('default') && $errors->has('email') && $errors->first('email') === 'Credenciais inválidas.')
        <div class="mb-4">
            <x-alert type="error">Credenciais inválidas.</x-alert>
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="flex flex-col gap-4" x-data="{ show: false }">
        @csrf

        <x-input
            name="email"
            type="email"
            label="E-mail"
            autocomplete="username"
            :required="true"
        />

        <div class="flex flex-col gap-1">
            <label for="input-password" class="text-sm text-text-secondary font-medium">
                Senha <span class="text-accent-danger" aria-label="obrigatório">*</span>
            </label>
            <div class="relative">
                <input
                    id="input-password"
                    name="password"
                    :type="show ? 'text' : 'password'"
                    autocomplete="current-password"
                    required
                    class="w-full bg-bg-tertiary border border-[color:var(--border-subtle)] rounded-card px-4 py-2 pr-10 text-text-primary placeholder:text-text-muted focus-visible:border-accent"
                />
                <button
                    type="button"
                    class="absolute inset-y-0 right-2 flex items-center text-text-secondary hover:text-text-primary"
                    @click="show = !show"
                    :aria-label="show ? 'Esconder senha' : 'Mostrar senha'"
                >
                    <x-icon x-show="!show" name="eye" />
                    <x-icon x-show="show"  name="eye-off" x-cloak />
                </button>
            </div>
            @error('password')
                <p class="text-sm text-accent-danger" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-text-secondary">
            <input type="checkbox" name="remember" value="1" class="rounded border-[color:var(--border-subtle)] bg-bg-tertiary text-accent focus-visible:outline-accent">
            Lembrar de mim neste dispositivo
        </label>

        <x-button type="submit" variant="primary">Entrar</x-button>
    </form>
</x-auth-layout>
```

- [ ] **Step 16.2: Testar manualmente**

```powershell
php artisan serve
```

Acessar `http://localhost:8000/login` em outra janela. Verificar:
- Renderiza sem erro
- CSS dark aplicado
- Toggle de mostrar/esconder senha funciona
- Acentos exibidos corretamente
- Submit sem campos mostra mensagens em pt-BR

Encerrar o serve (Ctrl+C).

- [ ] **Step 16.3: Rodar todos os testes de Login**

```powershell
php artisan test --filter LoginTest
```

Expected: 8 testes passando.

- [ ] **Step 16.4: Commit**

```powershell
git add resources/views/auth/login.blade.php
git commit -m @'
feat: cria tela de login no padrão dark-finance

Form com e-mail, senha (toggle mostrar/esconder via Alpine), checkbox
"Lembrar de mim". Mensagens de erro em pt-BR exibidas no padrão
acentuado. Layout central usando AuthLayout, com skip-link de
acessibilidade e foco visível em todos os controles.
'@
```

---

## Task 17: Página `change-password.blade.php`

**Files:**
- Create: `resources/views/auth/change-password.blade.php`

- [ ] **Step 17.1: Criar a view**

Criar `resources/views/auth/change-password.blade.php`:

```blade
<x-auth-layout title="Trocar senha">
    <h1 class="text-2xl font-display font-bold mb-2">Trocar senha</h1>
    <p class="text-text-secondary mb-6">Defina uma nova senha de pelo menos 10 caracteres antes de continuar.</p>

    @if (session('warning'))
        <div class="mb-4">
            <x-alert type="warning">{{ session('warning') }}</x-alert>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf

        <x-input
            name="current_password"
            type="password"
            label="Senha atual"
            autocomplete="current-password"
            :required="true"
        />

        <x-input
            name="password"
            type="password"
            label="Nova senha"
            autocomplete="new-password"
            :required="true"
        />

        <x-input
            name="password_confirmation"
            type="password"
            label="Confirmar nova senha"
            autocomplete="new-password"
            :required="true"
        />

        <x-button type="submit" variant="primary">Salvar nova senha</x-button>
    </form>
</x-auth-layout>
```

- [ ] **Step 17.2: Rodar testes de troca de senha**

```powershell
php artisan test --filter ChangePasswordTest
```

Expected: todos passam.

- [ ] **Step 17.3: Commit**

```powershell
git add resources/views/auth/change-password.blade.php
git commit -m @'
feat: cria tela de troca de senha obrigatória no primeiro login

Form com senha atual, nova senha e confirmação. Reusa AuthLayout e
exibe a mensagem de warning vinda do middleware password.changed.
Todos os campos com autocomplete adequado e mensagens de erro
inline em pt-BR.
'@
```

---

## Task 18: Página `dashboard.blade.php`

**Files:**
- Create: `resources/views/dashboard.blade.php`

- [ ] **Step 18.1: Criar a view**

Criar `resources/views/dashboard.blade.php`:

```blade
<x-layout title="Dashboard">
    <x-card>
        <h2 class="text-xl font-display font-bold mb-2">
            Bem-vindo, {{ auth()->user()->name }}.
        </h2>
        <p class="text-text-secondary">
            Próximo: conectar um banco. Os recursos financeiros chegam nas próximas fatias.
        </p>
    </x-card>
</x-layout>
```

- [ ] **Step 18.2: Rodar testes finais**

```powershell
php artisan test
```

Expected: todos os testes passam.

> Se algum teste falhar com mensagens sobre `view ... not found`, conferir se a view existe com o nome certo. Se algum teste falhar por outra razão, ler o output completo antes de tentar correções.

- [ ] **Step 18.3: Testar manualmente o fluxo completo**

```powershell
php artisan migrate:fresh
php artisan user:create demo@email.com "Demo"
```

Anotar a senha temporária impressa.

```powershell
npm run build
php artisan serve
```

Em outra janela do navegador:

1. Acessar `http://localhost:8000/` → deve redirecionar para `/login`.
2. Entrar com `demo@email.com` + senha temporária → deve redirecionar para `/password/change`.
3. Trocar a senha para uma de 10+ caracteres → deve redirecionar para `/dashboard` com mensagem de sucesso.
4. Ver "Bem-vindo, Demo." no card.
5. Tentar acessar `/dashboard` em aba anônima → deve redirecionar para `/login`.
6. Voltar à sessão autenticada → clicar em "Sair" → deve voltar para `/login`.

Encerrar o serve.

- [ ] **Step 18.4: Commit**

```powershell
git add resources/views/dashboard.blade.php
git commit -m @'
feat: cria dashboard mínimo com mensagem de boas-vindas

Tela inicial pós-login da Fatia 1. Mostra "Bem-vindo, {nome}." e
sinaliza o próximo passo do projeto (conectar um banco). Itens
financeiros chegam nas fatias seguintes.
'@
```

---

## Task 19: Teste de rate limit no login

**Files:**
- Create: `tests/Feature/Auth/RateLimitTest.php`

- [ ] **Step 19.1: Escrever o teste**

Criar `tests/Feature/Auth/RateLimitTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocks_after_5_failed_attempts(): void
    {
        User::factory()->create([
            'email'    => 'alvo@email.com',
            'password' => 'senha-correta-123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email'    => 'alvo@email.com',
                'password' => 'errada',
            ]);
        }

        $response = $this->post('/login', [
            'email'    => 'alvo@email.com',
            'password' => 'errada',
        ]);

        $response->assertStatus(429);
    }
}
```

- [ ] **Step 19.2: Rodar o teste**

```powershell
php artisan test --filter RateLimitTest
```

Expected: passa (o throttle já estava configurado na rota desde a Task 8).

- [ ] **Step 19.3: Commit**

```powershell
git add tests/Feature/Auth/RateLimitTest.php
git commit -m @'
test: cobre rate limit de 5 tentativas/minuto no POST /login

Garante que a sexta tentativa de login com credenciais erradas
no mesmo IP retorna 429, confirmando a configuração throttle:5,1.
'@
```

---

## Task 20: Pre-commit code style e bateria final de testes

**Files:**
- Nenhum arquivo novo; é uma rodada de validação.

- [ ] **Step 20.1: Rodar Pint para code style**

```powershell
vendor\bin\pint
```

Expected: arquivos formatados conforme PSR-12 + tweaks Laravel.

- [ ] **Step 20.2: Se pint alterou arquivos, commitar**

```powershell
git status
```

Se houver mudanças:

```powershell
git add .
git commit -m @'
style: aplica pint nos arquivos da Fatia 1
'@
```

- [ ] **Step 20.3: Rodar bateria completa de testes**

```powershell
php artisan test
```

Expected: **todos** os testes passam. Contar:
- `UserModelTest`: 4
- `CreateUserCommandTest`: 4
- `LoginTest`: 8
- `LogoutTest`: 1
- `ChangePasswordTest`: 4
- `DashboardAccessTest`: 2
- `SecurityHeadersTest`: 1
- `RateLimitTest`: 1

**Total: 25 testes passando** (mais que os 16 do spec porque adicionamos coberturas extras durante a implementação).

> Se algum teste falhar, parar e investigar antes de prosseguir.

---

## Task 21: README com setup completo

**Files:**
- Create: `README.md`

- [ ] **Step 21.1: Criar o README**

Criar `README.md`:

````markdown
# FinanceApp

Aplicativo web de gestão financeira pessoal com sincronização bancária via Pluggy (Open Finance).

> **Status atual:** Fatia 1 (Fundação + Auth) concluída. Sem integração Pluggy ainda. Veja `docs/superpowers/specs/` e `docs/superpowers/plans/` para detalhes da decomposição e da próxima fatia.

## Pré-requisitos

- PHP 8.2 ou superior
- Composer 2.x
- Node.js 20 ou superior
- MySQL 8 rodando localmente
- Git

## Setup local

```bash
# 1) Clonar e entrar no diretório
git clone <repo-url> finance && cd finance

# 2) Copiar configurações de ambiente e gerar APP_KEY
cp .env.example .env
php artisan key:generate

# 3) Editar .env com suas credenciais do MySQL
#    (DB_DATABASE=finance_app, DB_USERNAME, DB_PASSWORD)

# 4) Criar o database no MySQL (uma vez)
#    CREATE DATABASE finance_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 5) Instalar depêndencias
composer install
npm install

# 6) Rodar migrations
php artisan migrate

# 7) Build dos assets
npm run build

# 8) Criar o primeiro usuário (anote a senha temporária mostrada)
php artisan user:create seu@email.com "Seu Nome"

# 9) Subir o servidor
php artisan serve
```

Acesse `http://localhost:8000/` e faça login com a senha temporária. No primeiro acesso você será obrigado a trocá-la.

## Modo desenvolvimento (com hot reload)

```bash
# Em um terminal:
npm run dev

# Em outro:
php artisan serve
```

## Rodar testes

```bash
php artisan test
```

## Estrutura do projeto

- `app/Http/Controllers/Auth/` — login, logout, troca de senha
- `app/Http/Middleware/` — security headers, password changed
- `app/Console/Commands/CreateUserCommand.php` — `php artisan user:create`
- `app/View/Components/` — componentes Blade do design system base
- `resources/views/` — views Blade
- `database/migrations/` — schema MySQL
- `tests/Feature/` — testes de integração
- `docs/superpowers/specs/` — specs por fatia
- `docs/superpowers/plans/` — planos de implementação por fatia

## Próximas fatias

1. ~~Fundação + Auth~~ ✓ (esta fatia)
2. Pluggy walking-skeleton (conectar 1 banco real, ver dados brutos)
3. Dashboard com dados reais
4. Design system completo + polish
5-10. Features financeiras (transações, orçamentos, valores a receber, gastos fixos, relatórios, configurações)

Cada fatia terá seu próprio spec + plano em `docs/superpowers/`.

## Padrões do projeto

- Acentuação plena pt-BR em toda interface
- Timezone `America/Sao_Paulo`, moeda `BRL`
- Sessions nativas Laravel (HttpOnly + CSRF + Secure em produção)
- TDD: testes antes da implementação
- Conventional Commits em português

## Suporte

Issues e perguntas, abrir issue no repositório.
````

- [ ] **Step 21.2: Commit do README**

```powershell
git add README.md
git commit -m @'
docs: adiciona README com setup local, comandos e próximas fatias

Inclui pré-requisitos, passo-a-passo de instalação, comandos de dev
e produção, estrutura do projeto e roadmap de fatias.
'@
```

---

## Task 22: Demo manual de aceitação (Critério 14 do spec)

**Files:**
- Nenhum.

- [ ] **Step 22.1: Resetar banco e criar usuário de demo**

```powershell
php artisan migrate:fresh
php artisan user:create demo@finance.app "Demo User"
```

Anotar a senha temporária.

- [ ] **Step 22.2: Subir o servidor**

```powershell
php artisan serve
```

- [ ] **Step 22.3: Executar o roteiro de demo**

No navegador:

1. Abrir `http://localhost:8000/` — confirmar redirecionamento para `/login`.
2. Logar com a senha temporária — confirmar redirecionamento para `/password/change`.
3. Tentar acessar `/dashboard` diretamente na URL — confirmar redirecionamento de volta para `/password/change`.
4. Trocar senha (mínimo 10 chars, diferente da temporária, com confirmação) — confirmar redirecionamento para `/dashboard` com mensagem "Senha alterada com sucesso."
5. Confirmar que aparece "Bem-vindo, Demo User."
6. Clicar em "Sair" — confirmar redirecionamento para `/login`.
7. Tentar acessar `/dashboard` deslogado — confirmar redirecionamento para `/login`.
8. Logar novamente com a nova senha — confirmar acesso direto ao `/dashboard`.
9. Abrir DevTools, modo responsivo, 375px (iPhone SE) — confirmar layout sem quebras, sidebar oculta, topbar com botão de menu visível.
10. Recarregar a página com DevTools aberto, aba Network — confirmar headers `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` na resposta.

Encerrar o servidor.

- [ ] **Step 22.4: Confirmar critérios de aceitação do spec**

Marcar manualmente cada item da seção 9 do spec (`docs/superpowers/specs/2026-05-25-fatia1-fundacao-auth-design.md`). Se algum não passar, abrir uma issue ou anotar e voltar atrás.

- [ ] **Step 22.5: Commit do estado final**

```powershell
git status
```

Se houver mudanças triviais (logs, arquivos cache), revisar e descartar com `git checkout -- <file>` ou stagear conforme apropriado.

```powershell
git log --oneline
```

Confirmar que o histórico tem ~20+ commits semânticos da Fatia 1.

> **Não fazer `git push` automático.** Apenas se o usuário autorizar explicitamente (regra 2 do CLAUDE.md global).

---

## Pós-Fatia 1 — Próximos passos

- [ ] Pedir aprovação final do usuário no estado atual do projeto.
- [ ] Se aprovado, iniciar brainstorm da **Fatia 2 — Pluggy walking-skeleton**:
  - Obter credenciais Pluggy (`clientId`, `clientSecret`) em `dashboard.pluggy.ai`.
  - Definir contratos do `PluggyService` (proxy backend).
  - Definir integração do Widget `meu.pluggy.ai`.
  - Migrations de `pluggy_items`, `cached_accounts`, `cached_transactions`.
- [ ] Considerar registrar a arquitetura da Fatia 1 no Obsidian (item 16 do CLAUDE.md global) se houver MOC apropriado.

---

## Auto-revisão do plano (executada antes de salvar)

**1. Cobertura do spec:**
- Seção 5 do spec (Schema) → Tasks 3 e 4
- Seção 6 do spec (Fluxo de auth) → Tasks 6 a 12
- Seção 7 do spec (Layout) → Tasks 13 a 18
- Seção 8 do spec (Estrutura) → consolidada nas Tasks individuais
- Seção 9.1 #1 (setup local) → Tasks 1, 2, 13, 21
- Seção 9.1 #2 (`user:create`) → Task 6
- Seção 9.1 #3 (login) → Task 8
- Seção 9.1 #4 (troca forçada) → Tasks 9, 10
- Seção 9.1 #5 (dashboard) → Tasks 12, 18
- Seção 9.1 #6 (logout) → Task 8
- Seção 9.1 #7 (rate limit) → Tasks 8 (rota), 19 (teste)
- Seção 9.2 #8 (segurança) → Task 11
- Seção 9.2 #9 (acessibilidade) → Tasks 14, 15, 16
- Seção 9.2 #10 (responsividade) → Tasks 15, 22
- Seção 9.2 #11 (localização) → Tasks 2, 13, todas as views
- Seção 9.3 (testes) → distribuídos nas Tasks 5, 6, 8, 9, 10, 11, 19
- Seção 9.4 (README) → Task 21
- Seção 9.5 (demo) → Task 22

**2. Sem placeholders:** todo step tem código completo ou comando concreto.

**3. Consistência de tipos:** `must_change_password` (boolean), `last_login_at` (datetime), `last_login_ip` (string) — usados consistentemente entre migration, model, factory, request e testes. Rotas nomeadas (`login`, `login.attempt`, `logout`, `password.change`, `password.update`, `dashboard`) referenciadas com os mesmos nomes em todos os lugares.

**Plano pronto para execução.**

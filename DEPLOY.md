# Deploy do FinanceApp em produção

Runbook para deploy em hospedagem compartilhada (servidorhh.com via cPanel + SSH).

> **Pré-requisitos no servidor:** PHP 8.2+, Composer, MySQL 8, Apache com `mod_rewrite`, SSH ativo. Confira no painel cPanel se o **PHP Selector** está em 8.2+ para o domínio `finance.leonardoms.dev`.

## 📋 Visão geral

```
Layout no servidor:

/home/d3f4ltco/
├── finance-app/                       ← código Laravel (fora do webroot)
│   ├── app/  bootstrap/  config/  database/  resources/  routes/
│   ├── storage/  vendor/  composer.*  artisan
│   ├── .env                            ← produção, NÃO commitada
│   └── public/                         ← NÃO acessível via web
│
└── domains/finance.leonardoms.dev/
    └── public_html/                    ← webroot Apache
        ├── index.php                   ← shim (aponta para ../../finance-app/public)
        ├── .htaccess                   ← rewrite rules
        ├── favicon.ico
        ├── robots.txt
        └── build/                      ← assets Vite (CSS/JS)
```

## 🔒 Antes de começar

1. **Rotacione** as 3 senhas que você colou no chat (FTP, email, banco) no painel cPanel
2. Tenha em mãos as **novas** senhas (não cole no chat)
3. **Cole esse runbook em um editor local** e vá riscando o que já fez

---

## Fase 1 — Local (sua máquina Windows)

Tudo neste bloco roda em `C:\Users\leonardo.silva\Desktop\PROJETOS\finance`.

### 1.1 Configurar PATH para PHP + Composer (uma vez por sessão de terminal)

```powershell
$env:Path = "C:\Users\leonardo.silva\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe;C:\Users\leonardo.silva\AppData\Local\Composer;$env:Path"
```

### 1.2 Verificar status do git

```powershell
git status
git log --oneline | Select-Object -First 5
```

Esperado: working tree limpa, ~13 commits no histórico.

### 1.3 Criar `.env.production` local (apenas como referência)

```powershell
Copy-Item .env.production.example .env.production
```

Edite `.env.production` preenchendo:
- `APP_KEY=` deixe vazio (vai gerar no servidor)
- `DB_PASSWORD=<senha-nova-do-MySQL-d3f4ltco_financial_app>`
- `PLUGGY_RENEW_IMAP_PASSWORD=<senha-nova-do-email-finance>`

**Não comite o `.env.production` preenchido.** O `.gitignore` já cobre `.env*` exceto `.env.example` e `.env.production.example`.

### 1.4 Build dos assets para produção

```powershell
npm run build
```

Resultado em `public/build/`. Esses arquivos vão para `public_html/build/` no servidor.

### 1.5 Instalar dependências de produção localmente (sem `--no-dev` ainda para não quebrar dev)

Se vai usar SSH no servidor para `composer install`, pule este passo.

Caso prefira subir o `vendor/` pronto (sem rodar composer no servidor):

```powershell
# Em uma pasta separada (não na main), criar build sem dev
git clone . ..\finance-build
cd ..\finance-build
composer install --no-dev --optimize-autoloader --no-interaction
cd ..\finance
```

---

## Fase 2 — GitHub (push)

### 2.1 Repositório privado já criado

`https://github.com/leonardo-matheus/financial` — privado, vazio (sem README/license/.gitignore inicializados).

### 2.2 Gerar Personal Access Token (PAT)

https://github.com/settings/tokens?type=beta
- Repository access: **só o repo `financial`**
- Permissions: **Contents: Read and write**
- Expiration: o que preferir (90 dias é razoável)

Copie o token. **Não cole no chat.**

### 2.3 Configurar remote e push (comandos exatos)

```powershell
git remote add origin https://github.com/leonardo-matheus/financial.git
git branch -M main
git push -u origin main
```

Esperado: `Branch 'main' set up to track 'origin/main'.`

**Quando o Git pedir credencial:**
- Username: `leonardo-matheus`
- Password: cole o **PAT** gerado no passo 2.2 — **não** a senha do GitHub

No Windows com Git for Windows, o Credential Manager guarda o PAT após o primeiro push bem-sucedido.

### 2.4 Confirmar no GitHub

Abra https://github.com/leonardo-matheus/financial e verifique os ~14 commits.

---

## Fase 3 — Banco MySQL no servidor

### 3.1 Confirmar acesso ao MySQL

Via SSH no servidor:

```bash
mysql -u d3f4ltco_financial_app -p
# senha: <a nova rotacionada>
```

Dentro do MySQL:

```sql
SHOW DATABASES;
USE d3f4ltco_financial_app;
SHOW TABLES;       -- esperado: vazio na primeira vez
EXIT;
```

### 3.2 (Opcional) Migrar dados do SQLite local para o MySQL

Se quiser preservar seus dados sincronizados hoje:

```powershell
# Local: exportar do SQLite usando dump
php artisan db:show
```

Não há rota mágica de conversão SQLite → MySQL completamente fiel. Recomendo **começar do zero no MySQL** e ressincronizar via Pluggy Bridge depois (suas transações reaparecem em 30 segundos).

---

## Fase 4 — Upload via FTP

### 4.1 Conectar FTP (FileZilla recomendado)

- **Host:** `h64.servidorhh.com`
- **Usuário:** `financial@leonardoms.dev`
- **Senha:** <nova senha rotacionada>
- **Porta:** 21 (ou 22 se SFTP — preferível)
- **Modo:** Passive

### 4.2 Estrutura de pastas remota

No diretório raiz da conta FTP (geralmente `/`):

```
/home/d3f4ltco/
├── finance-app/                  ← criar essa pasta
└── domains/finance.leonardoms.dev/public_html/   ← já existe (vazio)
```

### 4.3 O que enviar e onde

**Pasta `finance-app/` (fora do public_html — código Laravel):**

Subir TUDO do diretório local **EXCETO**:
- `node_modules/`
- `.git/`
- `database/database.sqlite` (vamos usar MySQL)
- `storage/logs/*.log` (zerar)
- `storage/framework/cache/*`
- `storage/framework/sessions/*`
- `storage/framework/views/*`
- `.env` (vamos criar novo no servidor)
- `.env.production` (vamos criar novo no servidor)
- `bootstrap/cache/*.php` (vai regenerar)
- `tests/` (opcional, mas pode subir)
- `docs/` (opcional, mas eu subiria — útil para referência)
- `public/` ← **ESPECIAL:** ver 4.4

**Pasta `public_html/` (webroot Apache):**

Renomear e subir:
- `public_html_index.php` (local) → `public_html/index.php` (remoto)
- `public_html_htaccess` (local) → `public_html/.htaccess` (remoto)
- `public/favicon.ico` → `public_html/favicon.ico`
- `public/robots.txt` → `public_html/robots.txt`
- `public/build/` (pasta inteira) → `public_html/build/`

### 4.4 Sobre a pasta `public/` original do Laravel

A pasta `public/` do Laravel NÃO vai para `public_html/`. Sobe junto com o resto em `finance-app/public/` — fica fora do webroot. O `public_html/index.php` (shim) referencia `../../finance-app/public/` internamente para Vite/manifest.

Sim, parece redundante. É como Laravel quer em shared hosting.

---

## Fase 5 — Configurar no SSH (servidor)

### 5.1 Conectar SSH

```bash
ssh seu_usuario@h64.servidorhh.com
# ou via Terminal do cPanel
```

### 5.2 Verificar PHP e Composer

```bash
php -v          # deve ser 8.2+
composer -V     # deve ser 2.x
```

Se PHP estiver em versão menor: no cPanel > PHP Selector > escolher 8.2+ para `finance.leonardoms.dev`.

### 5.3 Ir para o diretório do app

```bash
cd ~/finance-app
ls -la
```

Esperado: ver `artisan`, `composer.json`, `app/`, etc.

### 5.4 Instalar dependências (se não subiu o vendor/)

```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

Tempo: ~2-5 min.

### 5.5 Criar `.env` de produção

```bash
cp .env.production.example .env
nano .env
```

Edite preenchendo:
- `APP_KEY=` (deixe vazio por enquanto)
- `DB_PASSWORD=` (senha nova do MySQL)
- `PLUGGY_RENEW_IMAP_PASSWORD=` (senha nova do email)

Salve com `Ctrl+O`, `Enter`, `Ctrl+X`.

### 5.6 Gerar APP_KEY

```bash
php artisan key:generate --force
```

### 5.7 Rodar migrations

```bash
php artisan migrate --force
```

Esperado: 12+ migrations rodando (users, sessions, cache, pluggy_*, cached_*, budgets, receivables, etc.).

### 5.8 Criar seu usuário

```bash
php artisan user:create leonardomthsilva@gmail.com "Leonardo"
```

Anote a senha temporária impressa.

### 5.9 Permissões de pasta

```bash
chmod -R 775 storage bootstrap/cache
# Em alguns hosts é 755; teste 775 primeiro, depois 755 se reclamar
```

### 5.10 Otimizar caches

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> Se precisar editar configs/rotas depois, rode `php artisan optimize:clear`.

### 5.11 Verificar SSL e cookies

Acesse `https://finance.leonardoms.dev/login` no browser.

- ✅ HTTPS deve estar ativo (cert Let's Encrypt no cPanel se ainda não tiver)
- ❌ Se aparecer "ERR_TOO_MANY_REDIRECTS" ou cookies não funcionarem: o servidor pode estar atrás de proxy/Cloudflare. Editar `app/Http/Middleware/TrustProxies.php` para confiar no proxy.

---

## Fase 6 — Cron para o worker `bridge-watch`

Em hospedagem compartilhada não dá pra deixar `finance:dev` rodando. Em vez disso, configure cron job que **garante** que `bridge-watch` esteja rodando.

### 6.1 No cPanel > Cron Jobs

Adicione duas tarefas:

**Tarefa 1 — health-check do watcher a cada 5 min:**

```
*/5 * * * * cd /home/d3f4ltco/finance-app && php artisan finance:bridge-renew --user-id=1 >> storage/logs/cron.log 2>&1
```

> Esta forma chama `bridge-renew` diretamente em vez de manter `bridge-watch` rodando 24/7. Mais simples para shared hosting. O `bridge-renew` é idempotente — só renova se o token estiver próximo da expiração (lógica interna), então rodar a cada 5 min não causa rajada.

**Tarefa 2 — limpeza de logs antigos (uma vez por dia):**

```
0 4 * * * find /home/d3f4ltco/finance-app/storage/logs -name "*.log" -mtime +30 -delete
```

### 6.2 (Alternativa) Manter `bridge-watch` rodando via screen/tmux

Se preferir o watcher contínuo:

```bash
ssh seu_usuario@h64.servidorhh.com
screen -S finance-watch
cd ~/finance-app
php artisan finance:bridge-watch
# Ctrl+A, D para detach
```

Para verificar: `screen -ls` e `screen -r finance-watch`.

Custo: o screen pode ser morto pelo provedor em hosts compartilhados que matam processos longos. Por isso a opção do cron é mais robusta.

---

## Fase 7 — Verificação final

### 7.1 Smoke test web

```
curl -I https://finance.leonardoms.dev
# Espera HTTP 302 -> /login
```

### 7.2 Login

Acesse `https://finance.leonardoms.dev` no browser. Login com a senha temporária do passo 5.8. Troque a senha. Configure pairing secret. Pareie extensão Chrome (apontando para `https://finance.leonardoms.dev` agora, não localhost).

### 7.3 Logs

```bash
tail -f /home/d3f4ltco/finance-app/storage/logs/laravel-$(date +%Y-%m-%d).log
```

---

## 🚨 Troubleshooting comum

| Sintoma | Causa | Solução |
|---|---|---|
| 500 Internal Server Error | permissões erradas em `storage/` | `chmod -R 775 storage bootstrap/cache` |
| "No application encryption key" | esqueceu `key:generate` | `php artisan key:generate --force` |
| 404 em todas rotas exceto `/` | `.htaccess` faltando ou `mod_rewrite` off | Confira `public_html/.htaccess` e habilite mod_rewrite no cPanel |
| Erros de DB | senha errada no `.env` ou MySQL inacessível | `php artisan db:show` para validar |
| Vite assets quebrados (CSS sem estilo) | manifest.json fora do lugar | Confira `public_html/build/manifest.json` existe |
| CSRF token mismatch | `SESSION_DOMAIN` ou `SESSION_SECURE_COOKIE` errados | Em HTTPS: `SESSION_SECURE_COOKIE=true`. Em HTTP: `false`. |
| cURL CA bundle error | path do cacert errado | Em Linux o sistema já tem CA. Pode tirar `'verify' => storage_path(...)` do PluggyBridgeFactory ou apontar para `/etc/ssl/certs/ca-certificates.crt` |
| Worker não renova | cron não rodando ou senha IMAP errada | Veja `storage/logs/cron.log` |

---

## 🔄 Deploy de atualizações futuras

Cada deploy:

```bash
# Local
git push

# Servidor (SSH)
ssh seu_usuario@h64.servidorhh.com
cd ~/finance-app
git pull origin main           # se você configurar git no servidor também
# ou: upload manual via FTP dos arquivos alterados

composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Para tornar isso menos doloroso, recomendo **clonar o repo via SSH no servidor**:

```bash
cd ~
git clone https://github.com/<USER>/finance.git finance-app
```

Daí `git pull` no servidor a cada deploy, sem FTP.

---

## ⚠️ Pendências assim que possível

- [ ] Configurar SSL/HTTPS via Let's Encrypt no cPanel se ainda não tiver
- [ ] Habilitar 2FA na conta cPanel/GitHub
- [ ] Configurar backup automático do MySQL (cPanel oferece)
- [ ] Limitar acesso ao `.env` via permissões (`chmod 600 .env`)
- [ ] Considerar firewall do cPanel para `/login` (limitar IPs)

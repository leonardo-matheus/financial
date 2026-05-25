# FinanceApp Pluggy Bridge — Extensão Chrome

Captura o Bearer JWT pessoal em uso quando você acessa `meu.pluggy.ai` e envia para o FinanceApp local (`http://localhost:8000`).

## Como funciona

```
1. Você acessa meu.pluggy.ai (já logado via GitHub/Auth0)
2. A extensão intercepta as requests do portal para my-api.pluggy.ai
3. Captura o Bearer JWT do header Authorization
4. Envia para http://localhost:8000/api/pluggy-bridge/token
   com autenticação por X-Pluggy-Bridge-Secret
5. FinanceApp salva o token criptografado e usa para sincronizar dados
```

A captura é **passiva** — não tenta fazer login, não interfere no portal, só observa requests legítimas que o JS da página já estaria fazendo de qualquer jeito.

## Pré-requisitos

- Google Chrome ou Chromium 100+
- FinanceApp rodando em `http://localhost:8000` (ou outra URL configurável)
- Pairing secret gerado em `http://localhost:8000/settings/pluggy-bridge`

## Instalação (developer mode)

1. Abra `chrome://extensions`
2. Ative o toggle **Modo desenvolvedor** (canto superior direito)
3. Clique em **Carregar sem compactação** ("Load unpacked")
4. Selecione esta pasta (`browser-extension/`)
5. A extensão "FinanceApp Pluggy Bridge" aparece na lista
6. Clique no ícone de quebra-cabeça (extensões) na barra do Chrome e fixe a extensão

## Pareamento (uma vez)

1. No FinanceApp logado, acesse `http://localhost:8000/settings/pluggy-bridge`
2. Clique em **Gerar pairing secret** — copie o secret de 32 caracteres
3. Clique no ícone da extensão na barra do Chrome para abrir o popup
4. Cole a URL do FinanceApp (default `http://localhost:8000`)
5. Cole o pairing secret
6. Clique em **Salvar configuração** — status muda para "Aguardando primeira captura"

## Uso diário

Não há uso diário. Basta acessar `meu.pluggy.ai` normalmente — toda vez que o portal faz uma chamada para `my-api.pluggy.ai`, a extensão captura o Bearer e envia ao FinanceApp.

- **Badge verde "OK"**: token capturado e enviado com sucesso
- **Badge vermelho "!"**: erro (HTTP 401, secret inválido, FinanceApp offline)
- **Sem badge**: nada capturado ainda

Clique no ícone da extensão para ver status detalhado, última captura e mensagens de erro.

## Atualizando após rotacionar o secret

Se você gerar um novo pairing secret no FinanceApp, o anterior é invalidado. Atualize o popup da extensão com o novo secret.

## Troubleshooting

| Sintoma | Causa provável | Solução |
|---|---|---|
| Badge "!" sempre | URL ou secret errados no popup | Reabra o popup, confira URL (sem barra final) e cole o secret novamente |
| Status "Aguardando" mesmo depois de acessar meu.pluggy.ai | Token não circulou em uma request enquanto você estava na página | Faça uma ação que dispare request (ex: trocar de aba do portal, dar reload) |
| HTTP 403 no log de erro | O JWT é de outro email Auth0 | Verifique que está logado com a mesma conta GitHub usada ao criar o usuário do FinanceApp |
| HTTP 401 mesmo com secret novo | Cache da extensão | No popup, salve a configuração novamente; recarregue a extensão em chrome://extensions |
| Service worker dormindo | Chrome desliga service workers ociosos | Normal. A próxima captura reativa automaticamente. |

## Segurança

- O Bearer JWT **não é armazenado na extensão** — apenas trafega para o FinanceApp e é descartado.
- O pairing secret fica em `chrome.storage.local` (acessível só por esta extensão).
- O FinanceApp armazena o Bearer criptografado at rest (`Crypt::encryptString`).

## Permissões solicitadas

| Permissão | Por quê |
|---|---|
| `storage` | Guardar URL do FinanceApp + pairing secret + status |
| `host_permissions: meu.pluggy.ai` | Injetar content script no portal |
| `host_permissions: my-api.pluggy.ai` | Listar nas content_scripts (sem fazer fetch direto) |
| `host_permissions: localhost:8000` | POST para o FinanceApp local |

A extensão **não acessa** nenhum outro site, não lê histórico, não toca em outras abas.

## Limitações conhecidas

- Apenas Chrome/Chromium/Edge (Firefox precisaria de Manifest V2 ou MV3 com diferenças).
- Sem ícone customizado nesta versão — Chrome usa o ícone padrão.
- Token expira em ~24h (limitação do Auth0 da Pluggy). Acesse `meu.pluggy.ai` 1× por dia para renovar.
- Se a Pluggy mudar a API interna, a extensão para de funcionar até a captura ser atualizada.

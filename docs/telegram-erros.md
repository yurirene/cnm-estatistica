# Telegram — canal de erros

A plataforma envia alertas técnicos para um canal/grupo do Telegram sempre que `LogErroService::registrar` / `registrarExcecao` é chamado (erros inesperados com mensagem genérica na UI).

## Variáveis de ambiente

| Variável | Obrigatória | Descrição |
|----------|-------------|-----------|
| `TELEGRAM_BOT_API_TOKEN` | Sim (prod/staging) | Token do bot (`123456:ABC...`) criado no BotFather |
| `TELEGRAM_BOT_API_CHAT_ID` | Sim (prod/staging) | ID do canal/grupo de erros (ex.: `-1001234567890`) |
| `TELEGRAM_ERROS_ENABLED` | Não (default `true`) | Desliga todas as notificações de erro |
| `TELEGRAM_ERROS_EM_LOCAL` | Não (default `false`) | Se `true`, também notifica com `APP_ENV=local` |

O antigo bot iClaudia/ChatBot foi removido do código; alertas de erro usam apenas `TELEGRAM_BOT_API_*`.

Após alterar o `.env`:

```bash
php artisan config:clear && php artisan config:cache
```

## Criar o bot

1. No Telegram, abra o [@BotFather](https://t.me/BotFather).
2. Envie `/newbot`, escolha nome e username (termina em `bot`).
3. Copie o token gerado → `TELEGRAM_BOT_API_TOKEN`.
4. (Opcional) `/setprivacy` → Disable, se o bot precisar ler mensagens do grupo (não é necessário só para enviar alertas).

## Criar o canal / grupo de erros

**Opção A — Canal**

1. Crie um canal (ex.: `CNM Estatística — Erros`).
2. Adicione o bot como **administrador** com permissão de publicar mensagens.
3. Envie qualquer mensagem no canal (para “ativar” o update).
4. Obtenha o `chat_id` (veja abaixo).

**Opção B — Grupo**

1. Crie um grupo privado, adicione o bot.
2. Promova o bot a admin (pode publicar).
3. Obtenha o `chat_id`.

## Descobrir o `chat_id`

Com o bot já no canal/grupo, chame:

```bash
curl -s "https://api.telegram.org/bot<TELEGRAM_BOT_API_TOKEN>/getUpdates" | jq
```

Procure `chat.id` (canais costumam ser negativos, ex. `-100…`).

Alternativa: encaminhe uma mensagem do canal para o [@userinfobot](https://t.me/userinfobot) ou use um bot de “get id”.

Coloque o valor em `TELEGRAM_BOT_API_CHAT_ID`.

## Testar o envio

No Tinker (staging/produção ou local com `TELEGRAM_ERROS_EM_LOCAL=true`):

```bash
php artisan tinker
```

```php
\App\Services\LogErroService::registrarExcecao(
    new \RuntimeException('Teste de alerta Telegram')
);
```

Ou:

```php
\App\Services\TelegramService::sendMessage(
    config('app.telegram_chat_id'),
    '<b>Teste</b> OK'
);
```

Se não chegar mensagem:

1. Confira token e chat_id no `.env` (sem aspas extras).
2. Confirme que o bot é admin do canal.
3. Veja `storage/logs/laravel.log` por `Falha ao enviar mensagem Telegram` ou `Telegram não configurado`.
4. Rode `php artisan config:clear` (config cacheada pode estar com token vazio).

## O que vai na mensagem

- App + ambiente (`production` / `staging`)
- Data/hora
- E-mail do usuário autenticado (ou último da sessão)
- Método + URL da requisição
- Tipo da exceção, message, file, line
- Campos extras (`modulo`, etc.)
- Resumo do stack trace (truncado para caber no limite do Telegram)

Detalhe completo continua em `storage/logs` (`Log::notice('Erro Lançado', …)`).

## Segurança

- Não coloque o token no repositório; só no `.env` do servidor.
- O canal de erros deve ser **privado** (só suporte/dev).
- Mensagens ao usuário final continuam genéricas; o detalhe técnico fica no log + Telegram.

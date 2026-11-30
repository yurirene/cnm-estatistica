# Checklist de produção

Conferir no `.env` do servidor antes de cada deploy:

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false` — nunca expor stack traces em produção.
- [ ] `SESSION_SECURE_COOKIE=true` — cookie de sessão apenas via HTTPS (requer certificado SSL ativo).
- [ ] `QUEUE_CONNECTION=database` **e worker ativo** — sem worker os jobs empilham e nunca rodam
      (ver [queues.md](queues.md)):
  - `php artisan migrate` já executado (tabelas `jobs` e `failed_jobs`).
  - Supervisor (VPS) ou cron por minuto:
    `php artisan queue:work --stop-when-empty --tries=3 --timeout=300`
- [ ] `LOG_LEVEL=warning` — evita logs excessivos e vazamento de dados em `debug`/`info`.
- [ ] Telegram de erros configurado (ver [telegram-erros.md](telegram-erros.md)):
  - `TELEGRAM_BOT_API_TOKEN` e `TELEGRAM_BOT_API_CHAT_ID` preenchidos
  - bot admin do canal/grupo
  - `TELEGRAM_ERROS_ENABLED=true`
  - teste com `LogErroService::registrarExcecao(new \RuntimeException('teste'))`

## Migrations relevantes

- `2026_11_30_000100_drop_produtos_e_avisos` — dropa tabelas de produtos/avisos; usuários das roles
  `secreatria_produtos` / `secretaria_produtos` / `produtos_vendedor` / `produtos_caixa` passam para
  **`secretariado_comum`**. Revisar esses usuários e reatribuir o perfil correto se necessário.
  Exige que a role `secretariado_comum` exista.
- `2026_11_29_235140_drop_personal_access_tokens` — remove tabela do Sanctum (pacote descontinuado no app).

Após alterar o `.env`:

```bash
php artisan config:clear && php artisan config:cache
php artisan route:cache
php artisan queue:restart
```

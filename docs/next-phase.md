# Próxima fase — pós hotfix migrate + Sanctum / SEC-09 / Instâncias

**Contexto:** PR #74 mergeado. Esta branch (`refactor/fase-sanctum-sec09-instancias`) cobre hotfix de migrate produtos/avisos, remoção do Sanctum, SEC-09 no store de usuários e Q-02 nas Instâncias.

## Concluído nesta onda

1. **Hotfix migrate `drop_produtos_e_avisos`** — ✅  
   Usuários das roles de produtos são reatribuídos para `secretariado_comum` (coluna `role_id` é NOT NULL; não zerar).

2. **Sanctum removido** — ✅  
   Pacote, trait `HasApiTokens`, rota stub `/api/user`, `config/sanctum.php` e path CORS; migration drop `personal_access_tokens`. APIs Sicom/Executiva seguem com tokens custom.

3. **SEC-09 — hierarquia no `role_id`** — ✅  
   `UserService::assertCanAssignRole` / `allowedRoleIds` no store e update; FormRequests com `Rule::in`.

4. **Q-02 / CA-08 — Instâncias** — ✅  
   `RespondsWithFlash` + `Update*Request` / `Update*InfoRequest` em Sinodal, Federação e Local.

## Ainda pendente (próximas ondas)

5. **PERF-11** — generated columns / JSON materializado; janela própria, alto risco  
6. **Deduplicar services Instâncias** (Sinodal/Federacao/Local) — fora desta onda  
7. **Campanha global `RespondsWithFlash`** nos demais controllers  
8. **Chatbot (futuro)** — refazer do zero quando houver demanda  

## Deploy (produção)

1. `php artisan migrate`  
   - `drop_produtos_e_avisos`: tables + roles produtos; users → `secretariado_comum` (revisar manualmente depois)  
   - `drop_personal_access_tokens`  
2. Worker Hostinger **antes** de `QUEUE_CONNECTION=database`  
3. Checklist: `docs/producao.md` + `docs/queues.md` + Telegram (`docs/telegram-erros.md`)

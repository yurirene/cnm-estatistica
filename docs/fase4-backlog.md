# Fase 4 — Backlog (não bloqueia)

Itens registrados; não devem atrasar releases de segurança/performance.

| Item | Status | Nota |
|------|--------|------|
| Sistema de produtos/vendas + role + avisos | Removido | Código, rotas, views e tabelas dropadas; users reatribuídos a `secretariado_comum` |
| Yajra duplicado no `composer.json` | Feito | Mantido meta-package `yajra/laravel-datatables` |
| PERF-11 generated columns / JSON | Pendente | Exige migration de schema + backfill |
| Sanctum / expiração de tokens | Removido | Sem consumidores após Linktree; drop `personal_access_tokens` |
| Linktree API | Removido | Controller, model, rotas e tabela `link_trees` dropada |
| Policies só onde IDOR recorrente | Feito | IDORs fechados em Diretorias, Formulários complementares, Sites/Congresso, Categorias |
| Throttle login | Feito | `RateLimiter` dedicado no login web; `LoginThrottleTest` |
| CA-10 código morto | Feito | Órfãos removidos; rotas quebradas corrigidas |
| SEC-09 role_id store | Feito | Hierarquia em store/update + FormRequests |
| Deduplicar Instâncias (Q-02 / CA-08) | Parcial | Controllers com `RespondsWithFlash` + Update FormRequests; services paralelos pendentes |
| Chatbot (futuro) | Futuro | Refazer do zero quando houver demanda (iClaudia já removido) |
| iClaudia / ChatBot Telegram | Removido | Código e rota `/api/iClaudia` removidos; refazer no futuro |

PERF-11 (métricas JSON materializadas) fica propositalmente fora deste PR: alto risco de regressão nos totalizadores.

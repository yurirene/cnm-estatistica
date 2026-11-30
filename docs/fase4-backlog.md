# Fase 4 — Backlog (não bloqueia)

Itens registrados; não devem atrasar releases de segurança/performance.

| Item | Status | Nota |
|------|--------|------|
| Sistema de produtos/vendas + role + avisos | Removido | Código, rotas, views e tabelas dropadas |
| Yajra duplicado no `composer.json` | Feito | Mantido meta-package `yajra/laravel-datatables` |
| PERF-11 generated columns / JSON | Pendente | Exige migration de schema + backfill |
| Sanctum vs tokens custom | Pendente | Avaliar após estabilizar Linktree |
| Policies só onde IDOR recorrente | Pendente | Expandir caso a caso |
| Throttle login | Pendente | `RateLimiter` dedicado |
| Validação Telegram webhook iClaudia | Pendente | Assinatura/token no webhook |

PERF-11 (métricas JSON materializadas) fica propositalmente fora deste PR: alto risco de regressão nos totalizadores.

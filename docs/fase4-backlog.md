# Fase 4 — Backlog (não bloqueia)

Itens registrados; não devem atrasar releases de segurança/performance.

| Item | Status | Nota |
|------|--------|------|
| Sistema de produtos/vendas + role + avisos | Removido | Código, rotas, views e tabelas dropadas |
| Yajra duplicado no `composer.json` | Feito | Mantido meta-package `yajra/laravel-datatables` |
| PERF-11 generated columns / JSON | Pendente | Exige migration de schema + backfill |
| Sanctum / expiração de tokens | Pendente | Avaliar se ainda há consumidores Sanctum após remoção do Linktree |
| Linktree API | Removido | Controller, model, rotas e tabela `link_trees` dropada |
| Policies só onde IDOR recorrente | Feito (onda atual) | IDORs fechados em Diretorias, Formulários complementares, Sites/Congresso, Categorias; novos casos tratados ao surgir |
| Throttle login | Feito (onda atual) | `RateLimiter` dedicado no login web; `LoginThrottleTest` |
| CA-10 código morto | Feito (onda atual) | Órfãos removidos (controllers, helpers, DataTables, imports); rotas quebradas corrigidas |
| Deduplicar Instâncias (Q-02 / CA-08) | Pendente | `RespondsWithFlash` já adotado em Diretorias/Formulário complementar; demais CRUDs ao tocar |
| Chatbot (futuro) | Futuro | Refazer do zero quando houver demanda (iClaudia já removido) |
| iClaudia / ChatBot Telegram | Removido | Código e rota `/api/iClaudia` removidos; refazer no futuro |

PERF-11 (métricas JSON materializadas) fica propositalmente fora deste PR: alto risco de regressão nos totalizadores.

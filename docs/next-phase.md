# Próxima fase — pós PR #66 / branch `refactor/fase-q03-ca01-sec10`

**Contexto:** Fases 0–1 mergeadas; PR #66 cobre Fase 2 (filas), grande parte da Fase 3 e limpeza (produtos/avisos). Esta branch cobre Q-03 + CA-01 + SEC-10.

## Concluído nesta onda

1. **Q-03 — Handler / DomainException** — ✅  
   `DomainException` + render flash/JSON 422; log sem password; catches vazios preenchidos; validate fora do try; `$th->getMessage()` removido dos controllers tocados.

2. **CA-01 — Congresso fatiamento** — ✅  
   Services: `CongressoDiretoriaExporter`, `CongressoCsvExporter`, `CongressoQuorumService`, `CongressoSyncService`, `DelegadoCongressoService`, `DocumentoCongressoService`.  
   Controller ~791 LOC (antes ~1581). IDOR de update delegado fechado. FormRequests em `app/Http/Requests/Congresso/`.

3. **SEC-10 — FormRequests** — ✅  
   ACI, CE, Formulários (sinodal/federação/complementar), Sites/Eventos, TrocarSenha, Digesto, Transferências, Linktree (`url:http,https`).  
   Teste: `LinktreeApiTest::test_add_link_rejects_non_http_schemes`.

## Ainda pendente (próximas ondas)

4. **Deduplicar Instâncias / Diretorias / Formulários (Q-02 / CA-08)**  
   Traits/parametrização ao tocar nos CRUDs; sem campanha global.

5. **Código morto + boy scout (CA-10 / Q-07)**  
   Remover órfãos confirmados; tipagem ao editar. Residual: ownership em `FormularioComplementar*::update`.

6. **Backlog Fase 4** — ⏳  
   - Throttle dedicado no login  
   - Validação Telegram webhook  
   - Policies pontuais onde IDOR ainda aparecer  
   - PERF-11 (generated columns) — janela própria, alto risco  
   - Avaliar Sanctum vs tokens custom  

## Deploy (PR #66 / produção)

1. `php artisan migrate` (tabela `jobs` + drop produtos/avisos)  
2. Worker Hostinger **antes** de `QUEUE_CONNECTION=database`  
3. Reatribuir usuários da role de produtos  
4. Checklist: `docs/producao.md` + `docs/queues.md`

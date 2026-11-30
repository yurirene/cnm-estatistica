# Próxima fase — pós PR #66 / branch `refactor/fase-q03-ca01-sec10`

**Contexto:** Fases 0–1 mergeadas; PR #66 cobre Fase 2 (filas), grande parte da Fase 3 e limpeza (produtos/avisos). Esta branch cobre Q-03 + CA-01 + SEC-10.

## Concluído nesta onda

1. **Q-03 — Handler / DomainException** — ✅  
   `DomainException` + render flash/JSON 422; log sem password; catches vazios preenchidos; validate fora do try; `$th->getMessage()` removido dos controllers tocados.

2. **CA-01 — Congresso fatiamento** — ✅  
   Services: `CongressoDiretoriaExporter`, `CongressoCsvExporter`, `CongressoQuorumService`, `CongressoSyncService`, `DelegadoCongressoService`, `DocumentoCongressoService`.  
   Controller ~791 LOC (antes ~1581). IDOR de update delegado fechado. FormRequests em `app/Http/Requests/Congresso/`.

3. **SEC-10 — FormRequests** — ✅  
   ACI, CE, Formulários (sinodal/federação/complementar), Sites/Eventos, TrocarSenha, Digesto, Transferências.

4. **Fase 4 (branch `security/fase4-throttle-idors-ca10`)** — ✅  
   - iClaudia / ChatBot Telegram removidos (controller, interface, factory, rota `/api/iClaudia`)  
   - Linktree removido (API, model, testes; migration drop `link_trees`)  
   - Throttle dedicado no login web  
   - IDORs fechados: Diretorias, Formulários complementares, Sites/Congresso, Categorias (Tesouraria)  
   - CA-10: órfãos removidos e rotas quebradas corrigidas  
   - Trait `RespondsWithFlash` adotada em Diretorias e Formulários complementares  

## Ainda pendente (próximas ondas)

5. **PERF-11** — generated columns / JSON materializado; janela própria, alto risco  
6. **Sanctum** — avaliar se ainda há consumidores após remoção do Linktree  
7. **Deduplicar Instâncias / Diretorias / Formulários (Q-02 / CA-08)** — traits/parametrização ao tocar nos CRUDs  
8. **Chatbot (futuro)** — refazer do zero quando houver demanda  

## Deploy (PR #66 / produção)

1. `php artisan migrate` (tabela `jobs` + drop produtos/avisos)  
2. Worker Hostinger **antes** de `QUEUE_CONNECTION=database`  
3. Reatribuir usuários da role de produtos  
4. Checklist: `docs/producao.md` + `docs/queues.md`

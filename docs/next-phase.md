# Próxima fase — pós PR #66

**Contexto:** Fases 0–1 mergeadas; este PR cobre Fase 2 (filas), grande parte da Fase 3 (hardening/estrutura) e limpeza (produtos/avisos). O que resta é dívida estrutural contínua + backlog Fase 4.

## Ordem sugerida (PRs pequenos)

1. **Congresso — continuar fatiamento (CA-01)**  
   Extrair delegados sinodal/federação (blocos espelhados), ZIP/documentos e sync para services. Controller ainda ~1.5k+ LOC após o exporter estatístico.

2. **Exceções / logging (Q-03 residual)**  
   Padronizar Handler: DomainException → flash; nunca `$th->getMessage()` ao client no Congresso/controllers restantes.

3. **FormRequests nos módulos tocados (SEC-10)**  
   Formulários, ACI, CE, Sites — validação tipada nos endpoints que ainda usam `Request` cru.

4. **Deduplicar Instâncias / Diretorias / Formulários (Q-02 / CA-08)**  
   Traits/parametrização ao tocar nos CRUDs; sem campanha global.

5. **Código morto + boy scout (CA-10 / Q-07)**  
   Remover órfãos confirmados; tipagem ao editar.

6. **Backlog Fase 4 (quando couber)**  
   - Throttle dedicado no login  
   - Validação Telegram webhook  
   - Policies pontuais onde IDOR ainda aparecer  
   - PERF-11 (generated columns) — janela própria, alto risco  
   - Avaliar Sanctum vs tokens custom  

## Deploy imediato (este PR)

1. `php artisan migrate` (tabela `jobs` + drop produtos/avisos)  
2. Worker Hostinger **antes** de `QUEUE_CONNECTION=database`  
3. Reatribuir usuários da role de produtos  
4. Checklist: `docs/producao.md` + `docs/queues.md`

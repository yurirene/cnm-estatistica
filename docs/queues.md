# Filas (Fase 2)

## Driver

- **Produção / staging:** `QUEUE_CONNECTION=database` (tabela `jobs`; falhas em `failed_jobs`).
- **Testes:** `QUEUE_CONNECTION=sync` (jobs rodam inline no request/comando).

Não depende de Redis — adequado ao Hostinger com cache/sessão em `file`.

## Worker

```bash
php artisan queue:work --tries=3 --timeout=300 --sleep=3
```

### Hostinger

1. Rode a migration (`php artisan migrate`) **antes** de mudar o `.env` para `database`.
2. Configure worker **antes** de ativar `QUEUE_CONNECTION=database` em produção (senão jobs empilham e nunca rodam).
3. Opções:
   - **Supervisor** (VPS): processo contínuo com o comando acima.
   - **Cron** (shared): a cada minuto  
     `cd /caminho/do/projeto && php artisan queue:work --stop-when-empty --tries=3 --timeout=300`

## Jobs críticos pós-formulário

| Job | Unique key |
|-----|------------|
| `AtualizarEstatisticaGeralJob` | `ano_referencia` |
| `RecalcularGamificacaoJob` | natureza + id + ano |
| `GerarAnaliseEstatisticaJob` | nivel + id + ano |

Falhas: `php artisan queue:failed` / `queue:retry`.

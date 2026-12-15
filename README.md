# API de CNPJ da Nume

Consulta de CNPJ por REST sobre a base da Receita Federal: **70,9 milhões de estabelecimentos**, com sócios, Simples e MEI,
inscrições estaduais, dívida ativa, sanções e o histórico de alterações de cada empresa.

**Plano grátis para testar:** 100 créditos por mês. Planos pagos de R$ 49,90 a R$ 499,90 por mês.

- Documentação completa: https://nume.solutions/cnpj/api
- Descrição OpenAPI 3: https://api.nume.solutions/v1/openapi.json
- Criar a chave grátis: https://nume.solutions/conta/api
- Coleção do Postman: [`postman/nume-api-cnpj.postman_collection.json`](postman/nume-api-cnpj.postman_collection.json)

*English below.*

## Primeiros passos

1. Crie uma conta na Nume e a sua chave em **Conta → API de CNPJ** (https://nume.solutions/conta/api).
   A chave aparece uma única vez, no formato `nume_live_…`.
2. Guarde a chave no servidor, numa variável de ambiente. Nunca no navegador: quem tem a chave gasta os seus créditos.
   ```bash
   export NUME_API_KEY=nume_live_SUA_CHAVE
   ```
3. Consulte uma empresa:
   ```bash
   curl -H "Authorization: Bearer $NUME_API_KEY" \
     "https://api.nume.solutions/v1/empresas/00000000000191"
   ```

## Exemplos

| Linguagem | Arquivo |
| --- | --- |
| curl | [`examples/curl/consulta.sh`](examples/curl/consulta.sh) |
| Node.js 18+ | [`examples/node/consulta.mjs`](examples/node/consulta.mjs) |
| Python 3 | [`examples/python/consulta.py`](examples/python/consulta.py) |
| PHP 7.4+ | [`examples/php/consulta.php`](examples/php/consulta.php) |

Todos recebem o CNPJ como argumento, com ou sem pontuação, e leem a chave de `NUME_API_KEY`.

### Node.js

```js
const r = await fetch('https://api.nume.solutions/v1/empresas/00000000000191', {
  headers: { Authorization: 'Bearer ' + process.env.NUME_API_KEY },
});
if (r.status === 200) {
  const empresa = await r.json();
  console.log(empresa.razao_social, empresa.estabelecimento.situacao_cadastral);
} else {
  const { error, message } = await r.json(); // invalid_key, rate_limited, credits_exhausted, not_found…
  console.error(r.status, error, message);
}
```

### Python

```python
import os, requests

r = requests.get(
    "https://api.nume.solutions/v1/empresas/00000000000191",
    headers={"Authorization": f"Bearer {os.environ['NUME_API_KEY']}"},
    params={"completo": 1},
)
if r.status_code == 200:
    empresa = r.json()
    print(empresa["razao_social"], len(empresa["socios"]), "sócios")
```

### Busca por filtros e lote (planos pagos)

```bash
# Escritórios de contabilidade ativos no Paraná, com e-mail
curl -H "Authorization: Bearer $NUME_API_KEY" \
  "https://api.nume.solutions/v1/empresas?uf=PR&cnae=6920601&situacao=ATIVA&com_email=true&pagina=0"

# Até 100 CNPJs numa chamada
curl -H "Authorization: Bearer $NUME_API_KEY" -H "Content-Type: application/json" \
  -d '{"cnpjs":["00000000000191","33000167000101"],"completo":false}' \
  https://api.nume.solutions/v1/empresas/lote
```

## Endpoints

Só respostas 200 consomem créditos.

| Chamada | O que devolve | Créditos | Plano |
| --- | --- | --- | --- |
| `GET /v1/empresas/{cnpj}` | Uma empresa pelo CNPJ | 1 (2 com `completo=1`) | Todos |
| `GET /v1/empresas` | Busca por filtros (UF, município, CNAE, situação, porte, Simples, MEI, contato, abertura, capital…) ou por nome | 5 por página | Pagos |
| `POST /v1/empresas/lote` | Até 100 CNPJs por chamada | 1 por CNPJ encontrado (2 com `completo`) | Pagos |
| `GET /v1/empresas/{cnpj}/grupo` | Grupo econômico: empresas com sócio em comum | 5 por página | Pagos |
| `GET /v1/socios` | As empresas de um sócio, pelo prefixo do nome | 2 por página | Pagos |
| `PUT /v1/webhook` e `/v1/monitoramentos` | Avisos assinados quando um CNPJ acompanhado muda (situação, endereço, sócios, capital, CNAE, dívida ativa, sanções) | 1 por aviso entregue | Pro e Business |
| `GET /v1` | Índice da API: endpoints, planos e créditos, em JSON | 0 | Todos |

Com `completo=1`, a consulta inclui todos os estabelecimentos, sócios, dívida ativa, sanções e histórico.
Datas vêm em ISO 8601 e valores em reais como número. CPFs de sócios vêm mascarados, como na fonte.

## Planos

| Plano | Preço | Créditos por mês | Requisições por minuto | Inclui |
| --- | --- | --- | --- | --- |
| Dev | Grátis | 100 (até 20 por dia) | 3 | Consulta por CNPJ |
| Starter | R$ 49,90/mês | 10.000 | 30 | + busca, sócios, grupo e lote |
| Pro | R$ 149,90/mês | 50.000 | 120 | + webhooks em 1.000 CNPJs |
| Business | R$ 499,90/mês | 250.000 | 300 | + webhooks em 10.000 CNPJs |

Nos planos pagos, quando os créditos do mês acabam, cada R$ 1 do saldo da conta compra 100 créditos extras.
Sem saldo, a API responde `402` e para: nada é cobrado depois.

## Erros

Toda resposta de erro traz `{ "error": "...", "message": "..." }`.

| HTTP | `error` | Quando |
| --- | --- | --- |
| 400 | `invalid_cnpj`, `missing_filter`, `invalid_nome`, `bad_request`, `too_many` | Pedido inválido |
| 401 | `invalid_key` | Chave ausente, mal formada ou revogada |
| 402 | `credits_exhausted` | Créditos do mês e saldo esgotados |
| 403 | `plan_required`, `ip_not_allowed` | Plano sem o endpoint, ou IP fora da lista da chave |
| 404 | `not_found` | CNPJ fora da base (não é cobrado) |
| 429 | `rate_limited`, `daily_cap` | Acima do limite por minuto, ou do dia no plano Dev: veja `Retry-After` |
| 451 | `removed_by_holder` | Dados removidos a pedido do titular, com base na LGPD (não é cobrado) |
| 503 | `backend_unavailable`, `service_unavailable` | Base indisponível (não é cobrado) |
| 504 | `search_timeout` | A busca demorou demais: inclua atividade, estado ou cidade (não é cobrado) |

## Postman

Em **File → Import**, escolha o arquivo [`postman/nume-api-cnpj.postman_collection.json`](postman/nume-api-cnpj.postman_collection.json)
(ou cole o link "Raw" dele) e troque a variável `apiKey` da coleção pela sua chave.

---

## English

**Nume CNPJ API**: Brazilian company registry (CNPJ) lookups over REST, on the Receita Federal open data:
70.9 million establishments, with partners, Simples/MEI tax regime, state registrations, federal tax debt (dívida ativa),
sanctions and each company's change history.

- **Free tier:** 100 credits a month (up to 20 a day), CNPJ lookups only. Paid plans from R$ 49.90 to R$ 499.90 a month
  add search by filters, partners, economic groups, batches of 100 and change webhooks.
- Auth: `Authorization: Bearer nume_live_…`. Create a key at https://nume.solutions/conta/api. Keep it server side.
- Docs (Portuguese): https://nume.solutions/cnpj/api · OpenAPI 3: https://api.nume.solutions/v1/openapi.json
- Only `200` responses use credits. Errors return `{ "error", "message" }` (see the table above).

```bash
curl -H "Authorization: Bearer $NUME_API_KEY" "https://api.nume.solutions/v1/empresas/00000000000191?completo=1"
```

## Licença

Os exemplos deste repositório estão sob a licença MIT (arquivo [`LICENSE`](LICENSE)).
O uso da API segue os termos da Nume: https://nume.solutions/termos

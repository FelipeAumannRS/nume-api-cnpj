// Consulta um CNPJ na API da Nume (Node.js 18 ou mais novo, sem dependências).
//   export NUME_API_KEY=nume_live_SUA_CHAVE   (crie em https://nume.solutions/conta/api)
//   node consulta.mjs 00.000.000/0001-91 [completo]

const key = process.env.NUME_API_KEY;
const cnpj = (process.argv[2] ?? '').replace(/\D/g, '');
if (!key || cnpj.length !== 14) {
  console.error('Uso: NUME_API_KEY=nume_live_... node consulta.mjs <CNPJ> [completo]');
  process.exit(1);
}

const url = new URL(`https://api.nume.solutions/v1/empresas/${cnpj}`);
if (process.argv[3] === 'completo') url.searchParams.set('completo', '1');

const r = await fetch(url, { headers: { Authorization: `Bearer ${key}` } });
const body = await r.json();

if (r.status === 200) {
  const e = body.estabelecimento ?? {};
  console.log(`${body.razao_social} (${body.cnpj})`);
  console.log(`Situação: ${e.situacao_cadastral ?? '-'} desde ${e.data_situacao ?? '-'}`);
  console.log(`Abertura: ${e.data_abertura ?? '-'}`);
  if (Array.isArray(body.socios)) console.log(`Sócios: ${body.socios.length}`);
} else if (r.status === 429) {
  console.error(`Limite atingido (${body.error}). Tente de novo em ${r.headers.get('retry-after') ?? '?'} s.`);
  process.exitCode = 2;
} else {
  // invalid_key, credits_exhausted, plan_required, not_found, removed_by_holder...
  console.error(`HTTP ${r.status}: ${body.error}: ${body.message}`);
  process.exitCode = 2;
}

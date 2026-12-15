"""Consulta um CNPJ na API da Nume (Python 3, só a biblioteca padrão).

    export NUME_API_KEY=nume_live_SUA_CHAVE   (crie em https://nume.solutions/conta/api)
    python consulta.py 00.000.000/0001-91 [completo]
"""
import json
import os
import re
import sys
import urllib.error
import urllib.request

key = os.environ.get("NUME_API_KEY", "")
cnpj = re.sub(r"\D", "", sys.argv[1] if len(sys.argv) > 1 else "")
if not key or len(cnpj) != 14:
    sys.exit("Uso: NUME_API_KEY=nume_live_... python consulta.py <CNPJ> [completo]")

url = f"https://api.nume.solutions/v1/empresas/{cnpj}"
if len(sys.argv) > 2 and sys.argv[2] == "completo":
    url += "?completo=1"

request = urllib.request.Request(url, headers={"Authorization": f"Bearer {key}"})
try:
    with urllib.request.urlopen(request, timeout=30) as response:
        empresa = json.load(response)
except urllib.error.HTTPError as err:
    erro = json.load(err)
    if err.code == 429:
        sys.exit(f"Limite atingido ({erro['error']}). Tente de novo em {err.headers.get('Retry-After', '?')} s.")
    # invalid_key, credits_exhausted, plan_required, not_found, removed_by_holder...
    sys.exit(f"HTTP {err.code}: {erro['error']}: {erro['message']}")

estabelecimento = empresa.get("estabelecimento") or {}
print(f"{empresa['razao_social']} ({empresa['cnpj']})")
print(f"Situação: {estabelecimento.get('situacao_cadastral', '-')} desde {estabelecimento.get('data_situacao', '-')}")
print(f"Abertura: {estabelecimento.get('data_abertura', '-')}")
if isinstance(empresa.get("socios"), list):
    print(f"Sócios: {len(empresa['socios'])}")

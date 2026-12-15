#!/usr/bin/env bash
# Consulta um CNPJ na API da Nume.
#   export NUME_API_KEY=nume_live_SUA_CHAVE   (crie em https://nume.solutions/conta/api)
#   ./consulta.sh 00.000.000/0001-91 [completo]
set -euo pipefail

cnpj="$(printf '%s' "${1:?informe o CNPJ}" | tr -cd '0-9')"
query=""
if [ "${2:-}" = "completo" ]; then query="?completo=1"; fi

curl --silent --show-error \
  --header "Authorization: Bearer ${NUME_API_KEY:?defina NUME_API_KEY}" \
  --write-out '\nHTTP %{http_code}\n' \
  "https://api.nume.solutions/v1/empresas/${cnpj}${query}"

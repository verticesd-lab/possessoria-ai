# Possessoria AI

Aplicacao PHP (XAMPP) para fluxo de atendimento e gestao de leads/processos possessorios.

## Requisitos

- PHP 8+
- MySQL/MariaDB
- XAMPP (ou ambiente equivalente)

## Configuracao local

1. Copie `.env.example` para `.env`.
2. Ajuste credenciais de banco e variaveis da IA em `.env`.
3. Importe `database/schema.sql` no banco configurado.
4. Aponte o DocumentRoot para `public/` (ou acesse via `public/index.php`).

## Estrutura

- `public/`: rotas publicas, admin e endpoints API
- `includes/`: configuracao e servicos
- `database/`: schema SQL
- `storage/`: logs e arquivos gerados (nao versionar conteudo runtime)

## GitHub

O projeto esta preparado para versionamento com `.env` e logs ignorados em `.gitignore`.

# Carteira Digital (Laravel 11 + Vue.js 3)

Aplicação de carteira digital pessoal com autenticação via token, depósitos, saques, resumo mensal no dashboard e histórico paginado com filtros.

---

## Links

- **Repositório:** https://github.com/Hans-Oliveira/teste-grupo-akrk-teck-solucoes
- **Aplicação (Front-end - GitHub Pages):** https://hans-oliveira.github.io/teste-grupo-akrk-teck-solucoes/
- **API (Back-end - VM GCP):** https://34.58.122.248.sslip.io/api
- **Documentação Swagger:** https://34.58.122.248.sslip.io/api/docs

## Credenciais de teste (Seeder)

- **E-mail:** `teste@fintech.com`
- **Senha:** `password`

---

## Decisões técnicas

- **Controllers finos e lógica isolada em Services (`AuthService` e `WalletService`):** toda a regra de negócio financeira e de autenticação fica nos services, deixando os controllers apenas com o tratamento da requisição HTTP e retorno JSON.
- **Integridade e precisão financeira:** as colunas de valores usam `DECIMAL(15, 2)` no MySQL, os cálculos no `WalletService` usam `bcmath` (`bcadd`, `bcsub`, `bccomp`) para evitar erros de ponto flutuante e todas as movimentações rodam dentro de `DB::transaction` com `lockForUpdate()` na carteira.
- **Validação em camadas:** entradas validadas via Form Requests no Laravel (`RegisterRequest`, `LoginRequest`, `AmountRequest`, `TransactionFilterRequest`) e também no front-end antes do envio (incluindo validação de saldo insuficiente no saque).
- **Sessão única por usuário:** ao fazer um novo login, os tokens anteriores do usuário são revogados no `AuthService`, e o front-end exibe um aviso caso a sessão seja encerrada por outro acesso.
- **Fallback automático no front-end:** rodando localmente, o Axios tenta primeiro a API local (`http://127.0.0.1:8000/api`) e, caso o servidor local esteja desligado, alterna via Pinia para a API em produção na VM do GCP.

---

## Pré-requisitos

- **PHP:** 8.2 ou superior (extensões `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, `curl`, `zip`, `fileinfo`)
- **Composer:** 2.x
- **Banco de dados:** MySQL 8+ (ou MariaDB)
- **Node.js:** 20+ e npm

---

## Como rodar localmente

### 1. Clonar o repositório

```bash
git clone https://github.com/Hans-Oliveira/teste-grupo-akrk-teck-solucoes.git
cd teste-grupo-akrk-teck-solucoes
```

### 2. Back-end (Laravel)

Entre na pasta `backend` e instale as dependências:

```bash
cd backend
composer install
```

Crie o `.env` a partir do exemplo e gere a chave da aplicação:

```bash
cp .env.example .env
php artisan key:generate
```

Crie um banco no MySQL (ex.: `fintech_wallet`) e ajuste as variáveis de conexão no `backend/.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fintech_wallet
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
```

Rode as migrations e o seeder:

```bash
php artisan migrate --seed
```

Inicie o servidor da API:

```bash
php artisan serve
```

A API ficará disponível em `http://127.0.0.1:8000`.

### 3. Front-end (Vue.js 3)

Em outro terminal, entre na pasta `frontend` e instale as dependências:

```bash
cd frontend
npm install
```

Crie o `.env` a partir do `.env.example` (já vem configurado para priorizar `http://127.0.0.1:8000/api` e usar a VM como fallback):

```bash
cp .env.example .env
```

Inicie o servidor de desenvolvimento:

```bash
npm run dev
```

Acesse no navegador: `http://localhost:5173`.

---

## Testes automatizados

Os testes do back-end rodam isolados em SQLite em memória (configurado no `phpunit.xml`), sem alterar o banco local:

```bash
cd backend
php artisan test
```

São 13 testes cobrindo registro com carteira inicial `R$ 0,00`, login, sessão única, logout, depósito, saque, rejeição de valores inválidos (`<= 0` e `< R$ 0,01`), bloqueio de saque sem saldo suficiente, dashboard e filtros com paginação.

---

## Principais endpoints da API

A documentação interativa completa pode ser acessada pelo Swagger UI em `/api/docs` (local: `http://127.0.0.1:8000/api/docs`).

- `POST /api/auth/register` — Registro de usuário e criação da carteira (`R$ 0,00`)
- `POST /api/auth/login` — Autenticação e geração de token Sanctum
- `POST /api/auth/logout` — Revogação do token atual *(autenticado)*
- `GET /api/auth/me` — Dados do usuário autenticado *(autenticado)*
- `GET /api/wallet/dashboard` — Saldo atual, totais do mês e últimas 5 transações *(autenticado)*
- `POST /api/wallet/deposit` — Realizar depósito *(autenticado)*
- `POST /api/wallet/withdraw` — Realizar saque *(autenticado)*
- `GET /api/wallet/transactions` — Histórico paginado com filtros (`type`, `start_date`, `end_date`, `per_page`) *(autenticado)*

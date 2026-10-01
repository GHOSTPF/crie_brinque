# PrintCost 3D

Sistema web para gerenciar projetos de impressão 3D, calcular custos de produção e formar preços de atacado e varejo.

- **backend/** — Laravel 11 (API REST, Sanctum, PostgreSQL)
- **frontend/** — React + TypeScript + Vite + Tailwind CSS

## Requisitos

- PHP 8.3+ (extensões `pdo_pgsql`, `mbstring`, `xml`, `curl`)
- Composer
- Node.js 20+ e NPM
- PostgreSQL

## Instalação

### 1. Banco de dados

```bash
createdb printcost3d
createdb printcost3d_test   # usado pelos testes
```

### 2. Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Configure o PostgreSQL no `.env` (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) e execute:

```bash
php artisan migrate --seed
php artisan serve
```

A API fica em `http://localhost:8000/api`.

### 3. Frontend

```bash
cd frontend
cp .env.example .env      # VITE_API_URL=http://localhost:8000/api
npm install
npm run dev
```

Acesse `http://localhost:5173`.

### Acesso

- E-mail: `admin@printcost3d.com`
- Senha: `12345678`

## Testes

```bash
cd backend
php artisan test
```

Os testes usam o banco `printcost3d_test` (veja `phpunit.xml`) e cobrem login, CRUD de projetos e materiais, validação, configurações, dashboard, filtros e todas as fórmulas de custo.

## Regras de cálculo (valores por unidade)

Calculadas exclusivamente no backend, em `app/Services/PrintCostCalculator.php`:

| Item | Fórmula |
|---|---|
| Filamento | (peso_g / 1000) × preço_kg (do material; se vazio, o padrão das configurações) |
| Impressão | (minutos / 60) × valor_hora |
| Energia | (watts / 1000) × (minutos / 60) × preço_kWh |
| Manutenção | (filamento + impressão + energia) × taxa / 100 |
| Custo final | filamento + impressão + energia + manutenção |
| Atacado | custo final × (1 + margem_atacado / 100) |
| Varejo | custo final × (1 + margem_varejo / 100) |

- Cada componente é arredondado para centavos (half-up), então o custo final é exatamente a soma das parcelas exibidas.
- Margens vazias no projeto usam as margens globais.
- Estatísticas do dashboard: horas = tempo por unidade × quantidade; receita = varejo × quantidade.
- Valores monetários e parâmetros ficam em colunas `decimal` no PostgreSQL. A prévia do modal também é calculada pelo backend, em `POST /api/projects/preview`.

## API

Todas as rotas exigem `Authorization: Bearer <token>`, exceto `/login`.

| Método | Rota | Descrição |
|---|---|---|
| POST | /api/login | Retorna o token |
| POST | /api/logout | Revoga o token atual |
| GET | /api/user | Usuário autenticado |
| GET | /api/dashboard?search=&material=&status= | Estatísticas e projetos filtrados (`status`: active, completed, pending, printing) |
| GET, POST | /api/projects | Lista (mesmos filtros) e cria |
| GET, PUT, DELETE | /api/projects/{id} | Mostra, atualiza e exclui |
| POST | /api/projects/preview | Prévia de custos sem salvar |
| GET, POST, PUT, DELETE | /api/materials[/{id}] | CRUD de materiais (material em uso retorna 409) |
| GET, PUT | /api/settings | Parâmetros globais |

## Segurança

- **Autenticação:** tokens Sanctum com expiração (`SANCTUM_TOKEN_EXPIRATION`, padrão de 7 dias) e limite de 5 tentativas de login por minuto.
- **Autorização:** cada usuário vê e altera apenas os próprios projetos (`ProjectPolicy`).
- **Validação:** Form Requests com `$fillable` explícito; `user_id` e custos enviados pelo cliente são ignorados.
- **Dados sensíveis:** `password` e `remember_token` nunca são retornados pela API.
- **CORS:** restrito a `FRONTEND_URL`.

O token fica no `localStorage` do navegador. Esse foi o modelo escolhido por simplicidade com SPA em outra porta. Para produção no mesmo domínio, é possível migrar para autenticação via cookie stateful do Sanctum.

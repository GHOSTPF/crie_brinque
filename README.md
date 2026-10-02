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
php artisan storage:link   # necessário para exibir as fotos dos produtos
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
| GET, POST, PUT, DELETE | /api/products[/{id}] | Catálogo (`?search=&category=&active=1&low_stock=1`); produto em pedidos retorna 409 |
| POST, DELETE | /api/products/{id}/photo | Envia (multipart, campo `photo`: JPG/PNG/WEBP até 5 MB) ou remove a foto |
| POST | /api/products/{id}/stock | Entrada (+) ou saída (−) manual: `{ quantity, reason }` |
| GET | /api/products/{id}/stock-movements | Últimas 100 movimentações do estoque |
| GET, POST, PUT, DELETE | /api/filaments[/{id}] | Estoque de filamento |
| POST | /api/filaments/{id}/adjust | Soma/subtrai rolos fechados: `{ quantity }` |
| GET, POST, PUT, DELETE | /api/orders[/{id}] | Pedidos com itens (`?search=&status=open|pending|in_production|ready|delivered|cancelled`) |
| PATCH | /api/orders/{id}/status | Troca rápida de status |

## Produtos, pedidos e estoques

- **Produtos:** catálogo de brinquedos com foto, código (SKU), categoria, dimensões (mm), peso, tempo de impressão, nº de peças, preenchimento, altura de camada, faixa etária, preços e estoque mínimo. Preços de varejo/atacado vazios usam o preço sugerido pelo mesmo cálculo de custos dos projetos (margens globais).
- **Pedidos:** cliente, tabela de preço (varejo/atacado), itens, desconto, frete, data de entrega e status (pendente → em produção → pronto → entregue / cancelado). O preço unitário fica gravado no item.
- **Estoque de brinquedos:** saldo por produto, alterado só por movimentações registradas. Ao marcar um pedido como **Entregue** o estoque é baixado (bloqueado se não houver saldo); ao sair de Entregue (reaberto ou cancelado) volta ao estoque. Editar um pedido entregue movimenta só a diferença. Pedidos que já baixaram estoque precisam ser cancelados antes de excluir.
- **Estoque de filamento:** nome, marca, tipo (material), cor, diâmetro, peso por rolo, rolos fechados, restante do rolo aberto, mínimo, preço e local.
- **Baixa automática de filamento** (`FilamentStockService`): ao registrar uma impressão com filamento escolhido, sai do estoque **tudo o que a bandeja gastou** (peças boas, peças com falha, purga e suporte), proporcional ao % impresso. A baixa sai primeiro do rolo aberto; quando ele acaba, abre um rolo fechado. Na bandeja multicor, cada filamento recebe as gramas informadas e o que ficar sem gramas (só um) recebe o restante do total. Sem estoque suficiente, a impressão é bloqueada (422) e nada é gravado.
  - Editar a impressão estorna a baixa antiga e lança a nova (se nada mudou, não gera movimentação). Sem o campo `filaments`, a edição mantém os filamentos atuais. Excluir devolve o filamento, e um rolo aberto que volta a ficar cheio vira rolo fechado de novo.
  - Toda variação (baixa, estorno, estoque inicial, ajuste de rolos, correção no cadastro) gera uma movimentação: `GET /api/filaments/{id}/movements`.
  - Corpo: `filaments: [{ filament_id, grams? }]` em `POST/PUT /api/print-jobs`.

## Impressoras, bandejas e perdas

- **Impressoras** (`/impressoras`): bandeja (X × Y × Z em mm), margem da borda, consumo (W), valor da hora, nº de cores e gramas de purga por troca de cor. Consumo e hora vazios usam as configurações globais. Modelos pré-cadastrados em `app/Support/PrinterModels.php` (Bambu Lab A1 mini/A1/P1S/X1C, Flashforge AD5X, Snapmaker U1/J1s/A350/Artisan). Consumo e purga desses modelos são estimativas e devem ser ajustados.
- **Capacidade da bandeja** (`PlateCapacityCalculator`): área útil = bandeja − 2 × margem; peças por eixo = ⌊(área útil + espaço) / (peça + espaço)⌋; testa a peça girada 90° e usa o arranjo com mais peças. Com peso e tempo, estima filamento, tempo e custo da bandeja cheia.
- **Impressões** (`/impressoes`): cada registro é uma bandeja (`PrintJobCalculator`):

| Item | Fórmula |
|---|---|
| Fração usada | progresso % / 100 (falha no meio conta só o que imprimiu) |
| Gramas gastas | (g/peça × peças + trocas de cor × purga + suporte/brim) × fração |
| Aproveitado | g/peça × peças boas |
| Perdido | gasto − aproveitado (peças com falha + purga + suporte) |
| Custo total | mesmo cálculo dos projetos com as gramas gastas e o consumo e valor da hora da impressora |
| Custo perdido | custo total − custo da bandeja sem falhas × boas / planejadas |
| Custo por peça boa | custo total / peças boas |

| Método | Rota | Descrição |
|---|---|---|
| GET, POST, PUT, DELETE | /api/printers[/{id}] | Impressoras (com impressões → 409, desative) |
| GET | /api/printers/models | Modelos pré-cadastrados |
| POST | /api/printers/{id}/capacity | `{ width_mm, depth_mm, height_mm, spacing_mm?, weight_grams?, print_time_minutes?, material_id? }` |
| GET, POST, PUT, DELETE | /api/print-jobs[/{id}] | Bandejas (`?search=&printer=&product=&status=success|partial|failed&from=&to=`); `meta.summary` traz totais e resumo por impressora |
| POST | /api/print-jobs/preview | Cálculo sem salvar |

## Conexão com as impressoras (rede local)

Cada impressora pode ser **manual** ou conectada. Com conexão, o botão "Buscar dados da impressora" lê a máquina e preenche o cadastro (modelo, bandeja, cores), e o card mostra o status ao vivo, atualizado a cada 30 s: estado, progresso, tempo restante, temperaturas e filamentos carregados.

| Tipo | Protocolo | O que pede | Onde achar |
|---|---|---|---|
| `bambu_lan` | MQTT/TLS, porta 8883, usuário `bblp` | IP, serial, access code | Ligar **LAN Only + Developer Mode** (a nuvem e o Bambu Handy podem parar enquanto ligado) |
| `flashforge_http` | HTTP `POST :8898/detail` | IP, serial, check code | Ligar o modo **LAN Only** |
| `moonraker` | HTTP REST do Moonraker (Snapmaker U1) | IP (API key opcional) | Porta 80 no U1, 7125 em Klipper comum |
| `simulator` | Nenhum (dados falsos) | — | Para testar as telas; desligado em produção |

- O servidor da API precisa estar **na mesma rede** das impressoras (ou alcançá-las por VPN). Por segurança, só aceita IPs locais (`10.x`, `172.16-31.x`, `192.168.x`, `*.local`).
- O access code/check code fica **criptografado** no banco (`APP_KEY`) e nunca é devolvido pela API. Na edição, deixar o campo vazio mantém o código salvo.
- A Bambu é lida sob demanda: conecta, pede o `pushall`, lê e desconecta. Ainda não há worker MQTT contínuo.
- Snapmaker A350/J1/Artisan (API Luban) ainda não são suportadas: cadastre como manual.

Variáveis opcionais no `.env`: `PRINTERS_TIMEOUT` (padrão 6 s), `PRINTERS_ALLOW_PUBLIC_HOSTS` (padrão false) e `PRINTERS_SIMULATOR` (padrão: ligado fora de produção).

Para testar pelo terminal antes de cadastrar:

```bash
php artisan printers:probe bambu_lan 192.168.0.50 --serial=SEU_SERIAL --code=ACCESS_CODE
php artisan printers:probe flashforge_http 192.168.0.51 --serial=SEU_SERIAL --code=CHECK_CODE
php artisan printers:probe moonraker 192.168.0.52
php artisan printers:probe simulator --raw     # JSON completo
php artisan printers:status                    # lê todas as cadastradas com conexão
```

| Método | Rota | Descrição |
|---|---|---|
| GET | /api/printers/connection-types | Tipos de conexão e campos exigidos |
| POST | /api/printers/probe | `{ connection_type, host, port?, serial_number?, access_code?, printer_id? }` → leitura + sugestão de cadastro (não salva; falha = 422) |
| GET | /api/printers/{id}/status | Lê agora e guarda a última leitura; fora do ar → `online: false` + `last_status` |

## Segurança

- **Autenticação:** tokens Sanctum com expiração (`SANCTUM_TOKEN_EXPIRATION`, padrão de 7 dias) e limite de 5 tentativas de login por minuto.
- **Autorização:** cada usuário vê e altera apenas os próprios projetos (`ProjectPolicy`).
- **Validação:** Form Requests com `$fillable` explícito; `user_id` e custos enviados pelo cliente são ignorados.
- **Dados sensíveis:** `password` e `remember_token` nunca são retornados pela API.
- **CORS:** restrito a `FRONTEND_URL`.

O token fica no `localStorage` do navegador. Esse foi o modelo escolhido por simplicidade com SPA em outra porta. Para produção no mesmo domínio, é possível migrar para autenticação via cookie stateful do Sanctum.

# Locadora de Carros

Este projeto é uma aplicação de locadora de carros desenvolvida com **Laravel 12**, apresentando rotas de API e um frontend integrado com **Vue.js**.

## 🚀 Sobre o Projeto

Este repositório foi criado com o propósito específico de estudar e praticar conceitos de arquitetura de software.

### ⚠️ Over-Engineering Proposital

O projeto sofre propositalmente de **over-engineering**. Dado o contexto de um CRUD simples, a complexidade adicionada seria desnecessária em um cenário de produção comum. No entanto, essa abordagem foi escolhida para:
- Praticar conceitos de **Clean Architecture** e **Domain-Driven Design (DDD)**.
- Estudar a separação de responsabilidades em camadas.
- Facilitar a implementação de testes unitários e de integração em uma estrutura desacoplada.
- Experimentar com padrões de projeto que garantem escalabilidade e manutenibilidade em sistemas complexos.

## 🛠️ Tecnologias Utilizadas

- **Backend:** Laravel 12 (PHP 8.4+; Docker e CI usam 8.5)
- **Frontend:** Vue.js
- **Banco de Dados:** PostgreSQL / SQLite (suporte via Docker)
- **Testes:** Pest PHP
- **Ferramentas:** Docker Compose, Vite

## 🏗️ Arquitetura

A aplicação segue uma estrutura inspirada em camadas (Layered Architecture/Clean Architecture):

- **App/Core/{Contexto}**: Contém a lógica de negócio central, organizada por contexto (`ApiAuth`, `Car`, `Client`, `Rental` e `Shared`). Cada contexto possui as camadas:
    - **Domain**: Entidades, interfaces de repositório, exceções de domínio e regras de negócio. Independente de frameworks.
    - **Application**: Casos de uso (Use Cases) e DTOs.
    - **Infra**: Implementações concretas de repositórios, serviços externos e persistência (Eloquent).
- **App/Http**: Camada de entrada (Controllers, Requests, Resources) que faz a ponte entre o mundo externo e a camada de aplicação.

> A independência da camada **Domain** é verificada automaticamente pelo PHPStan através da regra customizada `app/Support/PHPStan/Rules/NoFrameworkInDomainRule.php`, que proíbe em `app/Core/{Contexto}/Domain` qualquer dependência de `Illuminate\`, `App\Models\` e `App\Http\`, seja por `use` (inclusive agrupado), seja por nome totalmente qualificado no código ou nos tipos. A regra também proíbe os helpers globais do Laravel (`now()`, `collect()`, `app()`, `config()`, `data_get()` etc.). A camada **Application** segue as mesmas restrições, verificadas por `app/Support/PHPStan/Rules/NoFrameworkInApplicationRule.php`: ela recebe dados primitivos ou objetos do Core, nunca requests, uploads ou helpers do Laravel. As mesmas regras também verificam a direção das dependências dentro do Core: **Domain** não depende de **Application** nem de **Infra**, e **Application** não depende de **Infra**.

### Diagrama das camadas

As setas indicam a direção das dependências: tudo aponta para o **Domain**, que não depende de nada fora dele.

```mermaid
flowchart TB
    Client(["Cliente HTTP / Frontend Vue"])

    subgraph Http["App/Http"]
        Controllers["Controllers"]
        Requests["Requests<br/>(validação de formato)"]
        Resources["Resources<br/>(formato da resposta)"]
    end

    subgraph Core["App/Core/{Contexto}"]
        subgraph Application["Application"]
            UseCases["Use Cases"]
            DTOs["DTOs"]
        end

        subgraph Domain["Domain"]
            Entities["Entidades e Value Objects"]
            Roles["Roles<br/>(regras de negócio)"]
            Ports["Interfaces<br/>(repositórios e consultas)"]
            Errors["Errors e Exceptions"]
        end

        subgraph Infra["Infra"]
            Repositories["Repositórios Eloquent"]
            Adapters["Adapters<br/>(storage, UUID, JWT)"]
        end
    end

    Database[("PostgreSQL")]

    Client --> Controllers
    Controllers --> Requests
    Controllers --> UseCases
    Controllers --> Resources
    UseCases --> DTOs
    UseCases --> Entities
    UseCases --> Roles
    UseCases --> Ports
    Roles --> Ports
    Entities --> Errors
    Repositories -. implementa .-> Ports
    Adapters -. implementa .-> Ports
    Repositories --> Database
```

- Os **bindings** entre interfaces do Domain e implementações da Infra ficam nos ServiceProviders de cada contexto (`app/Providers/{Contexto}ServiceProvider.php`).
- Os contextos não importam o Domain uns dos outros. Quando o **Rental** precisa saber se um carro ou cliente existe, ele declara a própria porta em `Rental/Domain/Queries`, e a implementação em `Rental/Infra/Queries` consulta o banco.
- Quando um contexto precisa reagir a outro, usa eventos de domínio: o **Rental** publica `CarPickedUp` e `CarReturned`, e listeners do **Car** atualizam disponibilidade e km. Do mesmo jeito, **Car** e **Client** consultam as locações por portas próprias antes de permitir a exclusão.
- Todo contexto segue a mesma estrutura no Domain: `Entity`, `Collection`, `Filters`, `Queries` (portas), `Repositories`, `Roles`, `Errors`, `Exceptions` e `ValueObjects`.
- As entidades guardam seus identificadores e referências como o Value Object `Uuid`. O `restore()` recebe o texto vindo do banco e rejeita uuids malformados com `INVALID_UUID` (código 1001); a conversão para texto (`->value`) acontece só nas bordas: repositórios Eloquent, resources HTTP e eventos.
- Erros de domínio viram respostas HTTP no handler de `bootstrap/app.php` (veja [Erros](#erros)).

## 📡 API

Base: `/api`. Requisições e respostas em JSON; o cadastro e a edição de marcas e modelos usam `multipart/form-data` por causa da imagem.

### Autenticação

A API usa **JWT**. Faça login, guarde o `token` e envie-o nas demais rotas:

```http
Authorization: Bearer {token}
```

| Método | Rota | Autenticada | Descrição |
|---|---|---|---|
| `POST` | `/api/login` | não | Recebe `email` e `password`; devolve `token`, `token_type` e `expires_in` |
| `POST` | `/api/refresh` | não (envia o token atual) | Devolve um token novo |
| `GET` | `/api/me` | sim | Usuário autenticado (`id`, `name`, `email`) |
| `POST` | `/api/logout` | sim | Invalida o token |

### Recursos

Todas as rotas abaixo exigem autenticação e seguem o padrão REST: `GET` (lista), `POST` (cria), `GET /{uuid}` (detalhe), `PUT`/`PATCH /{uuid}` (edita só os campos enviados) e `DELETE /{uuid}` (remove).

| Recurso | Rota | Campos na criação | Filtros da listagem |
|---|---|---|---|
| Marcas | `/api/brands` | `name`, `image` | `search`; `order_by`: `name`, `created_at` |
| Modelos | `/api/car-models` | `brand_uuid`, `name`, `image`, `doors_number` (2–5), `seats_number` (2–7), `airbags`, `abs` | `search`, `brand_uuid`; `order_by`: `name`, `created_at` |
| Carros | `/api/cars` | `car_model_uuid`, `license_plate`, `color`, `is_available`, `km` | `license_plate`; `order_by`: `license_plate`, `created_at`, `uuid` |
| Clientes | `/api/clients` | `name`, `cpf`, `email`, `phone` (opcional), `driver_license_number`, `driver_license_expires_at` | `search` (nome ou CPF); `order_by`: `name`, `created_at` |
| Locações | `/api/rentals` | `client_uuid`, `car_uuid`, `start_date`, `end_date`, `day_price_cents` | `start_date_from`, `start_date_to`, `end_date_from`, `end_date_to`, `status`, `client_uuid`, `car_uuid`; `order_by`: `start_date`, `end_date`, `created_at` |

- Todas as listagens são paginadas e aceitam `direction` (`asc`, `desc`), `per_page` (1–100) e `page`.
- Datas no formato `Y-m-d H:i:s`; a validade da CNH em `Y-m-d`. CPF, telefone e CNH aceitam máscara e são devolvidos só com os dígitos. Valores monetários em centavos (`day_price_cents`; a resposta traz `totalPriceCents`).
- Regras de locação: o carro e o cliente precisam existir e deve haver pelo menos 2h entre duas locações do mesmo carro. Cada diária iniciada é cobrada, com mínimo de 1.

### Ciclo de vida da locação

A locação nasce como reserva (`reserved`) e segue `reserved` → `active` → `returned`, ou `reserved` → `canceled`. Só reservas podem ser editadas, e uma locação ativa não pode ser excluída.

| Método | Rota | Corpo | Efeito |
|---|---|---|---|
| `POST` | `/api/rentals/{uuid}/pick-up` | — | Registra o km atual do carro e o momento da retirada; o carro sai do pátio (`is_available: false`). Exige carro no pátio e CNH válida no dia. |
| `POST` | `/api/rentals/{uuid}/return` | `final_km` | Registra a devolução; o carro volta ao pátio com o km final. Cobra as diárias reais, com as contratadas como mínimo. |
| `POST` | `/api/rentals/{uuid}/cancel` | — | Cancela a reserva e libera o carro para o período. |

A resposta traz `status`, `initialKm`, `pickedUpAt`, `finalKm` e `returnedAt`; os campos de retirada e devolução ficam nulos até o evento acontecer.

### Erros

| Status | Quando | Corpo |
|---|---|---|
| `401` | Token ausente, inválido ou credenciais erradas | `message` |
| `404` | Recurso não encontrado | `type: NOT_FOUND`, `domain`, `code: NOT_FOUND`, `app_code`, `message` (rotas fora dos contextos devolvem só `type` e `message`) |
| `409` | Regra de negócio violada | `type: DOMAIN_ERROR`, `domain`, `code`, `app_code`, `message` |
| `422` | Formato inválido no request | `message`, `errors` por campo |

## 🏁 Como Executar

### Pré-requisitos
- Docker & Docker Compose

### Instalação

1. Clone o repositório:
```bash
git clone git@github.com:Gleuton/car-rental-architecture.git
cd car-rental-architecture
```

2. Crie o arquivo `.env`:
```bash
cp .env.example .env
```

3. Instale as dependências do PHP:
```bash
docker compose -f docker-compose.dev.yml run --rm locadora-app composer install
```

4. Suba os containers:
```bash
docker compose -f docker-compose.dev.yml up -d
```

5. Gere a chave da aplicação e o segredo de assinatura do JWT:
```bash
docker compose -f docker-compose.dev.yml exec locadora-app php artisan key:generate
docker compose -f docker-compose.dev.yml exec locadora-app php artisan jwt:secret --force
```

6. Execute as migrations:
```bash
docker compose -f docker-compose.dev.yml exec locadora-app php artisan migrate
```

## 🧪 Testes

Para rodar os testes com Pest:
```bash
docker compose -f docker-compose.dev.yml exec locadora-app php artisan test
```

Para rodar apenas os testes unitários:
```bash
docker compose -f docker-compose.dev.yml exec locadora-app composer test:unit
```

Para rodar mutation testing nativo do Pest apenas na suíte Unit:
```bash
docker compose -f docker-compose.dev.yml exec locadora-app composer mutate:unit
```

Os testes do frontend (Vitest) ficam em `tests/js` e rodam no container do Node:
```bash
docker compose -f docker-compose.dev.yml exec locadora-node npm test
```


## 🧰 Autocomplete na IDE

Os arquivos do [laravel-ide-helper](https://github.com/barryvdh/laravel-ide-helper) (`_ide_helper.php`, `_ide_helper_models.php` e `.phpstorm.meta.php`) não são versionados. Para gerá-los localmente (o banco precisa estar no ar, por isso dentro do container):
```bash
docker compose -f docker-compose.dev.yml exec locadora-app composer ide-helper
```

O [Laravel Boost](https://github.com/laravel/boost) também é opcional e não roda mais no `composer update`. A configuração dele (`boost.json`) é de cada desenvolvedor e não é versionada:
```bash
docker compose -f docker-compose.dev.yml exec locadora-app php artisan boost:install
```

# Sistema de Adoção de Animais

API da ONG para cadastro de animais, perfis de adotantes e solicitações de adoção. O projeto dá continuidade aos Trabalhos 1 e 2 de Desenvolvimento Web Servidor.

## Integrantes

- **Tobias Rocha** — perfis de adotantes, fluxo de solicitações, instalação e configuração, documentação e testes integrados.
- **Stheven Alves** — autenticação por token, usuários e permissões, catálogo de animais e testes dos seus módulos.

O [plano de trabalho](docs/DIVISAO.md) detalha a divisão prevista e os arquivos de cada integrante.

## Instalação local

Use Git, PHP 8.4.1 ou superior e Composer 2. Habilite a extensão `fileinfo` e o driver do banco escolhido: `pdo_sqlite` para SQLite ou `pdo_mysql` para MySQL. Os testes automatizados usam `pdo_sqlite`. Use `php --ini` para localizar a configuração do PHP da linha de comando.

O clone por HTTPS funciona sem login porque o repositório é público. Os dois guias abaixo usam SQLite para rodar a API localmente.

### Linux e macOS

```sh
git clone https://github.com/rochatobias/sistema_adocao-laravel.git
cd sistema_adocao-laravel
cp .env.example .env
touch database/database.sqlite
```

No `.env`, troque `DB_CONNECTION=mysql` por `DB_CONNECTION=sqlite` e remova a linha `DB_DATABASE=ong_adocao_laravel`. O Laravel usa o arquivo `database/database.sqlite` por padrão.

```sh
composer install
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Em outro terminal, rode `curl -fsS http://127.0.0.1:8000/api/status`.

### Windows com PowerShell

```powershell
git clone https://github.com/rochatobias/sistema_adocao-laravel.git
Set-Location sistema_adocao-laravel
Copy-Item .env.example .env
New-Item -ItemType File -Path database/database.sqlite
```

No `.env`, troque `DB_CONNECTION=mysql` por `DB_CONNECTION=sqlite` e remova a linha `DB_DATABASE=ong_adocao_laravel`.

```powershell
composer install
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Em outra janela do PowerShell, rode `Invoke-RestMethod http://127.0.0.1:8000/api/status | ConvertTo-Json`.

### Usar MySQL

Para usar MySQL 8.4, siga o guia do seu sistema até copiar o `.env`. Crie um banco MySQL vazio chamado `ong_adocao_laravel`, deixe `DB_CONNECTION=mysql` e preencha `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` com a configuração local. Execute os mesmos comandos de instalação, migrations e inicialização.

### Dados para demonstração

Rode `php artisan migrate --seed` no banco local para criar os dados de demonstração. O fluxo da coleção usa `admin@example.test` e `adotante@example.test`, ambos com a senha fictícia `senha1234`. O `AdotanteSeeder` prepara o perfil do adotante.

## Frontend

A pasta [frontend](frontend) contém uma interface simples em React + Vite conectada à API Laravel. Com o servidor da API rodando em `http://127.0.0.1:8000`, abra outro terminal e execute:

```sh
cd frontend
npm install
npm run dev
```

No Windows com PowerShell, caso a execução de scripts `.ps1` esteja desabilitada, use `npm.cmd install` e `npm.cmd run dev`.

A interface ficará disponível em `http://127.0.0.1:5173` (o Vite faz proxy das requisições `/api` para `http://127.0.0.1:8000`). Ela cobre:

- **Login e sessão** via tokens Sanctum (`POST /api/tokens` e `DELETE /api/tokens/atual`), com atalhos para preencher as contas de demonstração (`admin@example.test` e `adotante@example.test`).
- **Animais**: listagem com filtro por status e paginação; adotantes podem solicitar adoção para animais disponíveis e administradores podem cadastrar, editar e remover animais.
- **Solicitações**: acompanhamento de pedidos, cancelamento de solicitações pendentes e atualização de status (`em_analise`, `aprovado`, `rejeitado`) com observações pelo administrador.
- **Adotantes / Meu perfil**: criação e edição do perfil de adotante (incluindo `cep`, `cidade` e `uf` opcionais, com preenchimento automático pelo ViaCEP via `GET /api/localidades/cep/{cep}`) e gestão de perfis pelo administrador.
- **Tema claro e escuro**: alternância de modo escuro salva no navegador.

## Testes

No **Postman**, use **Import** e selecione [docs/postman/adocao.postman_collection.json](docs/postman/adocao.postman_collection.json). A variável `base_url` começa em `http://127.0.0.1:8000`. Estas duas rotas podem ser verificadas assim que o servidor estiver rodando.

| Requisição | Resultado esperado |
| --- | --- |
| `GET /api/status` | `200` com `{"data":{"status":"ok"}}` |
| `GET /api/rota-inexistente` | `404` em JSON, com o campo `message` |

Preencha `senha_admin` e `senha_adotante` nas variáveis da coleção. Execute a pasta **Fluxo de adoção** em ordem. Ela obtém dois tokens, cadastra um animal, abre a solicitação, confere a restrição de aprovação e verifica que o animal fica como `adotado`. A pasta **ViaCEP** usa o token do adotante e pode ser executada separadamente. Deixe tokens e senhas em branco ao versionar uma nova exportação.

Rode `php artisan test` para executar os testes automatizados. Os [casos de teste e contratos](docs/TESTES.md) incluem exemplos de dados, respostas esperadas e as dependências entre os módulos.

## Estado do projeto

A API inclui emissão e revogação de tokens, CRUD de animais, perfis de adotantes e solicitações, além da consulta opcional de CEP. O fluxo de adoção funciona independentemente do ViaCEP. Os testes automatizados usam SQLite.

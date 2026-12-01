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

## Testes

No **Postman**, use **Import** e selecione [docs/postman/adocao.postman_collection.json](docs/postman/adocao.postman_collection.json). A variável `base_url` começa em `http://127.0.0.1:8000`. A coleção da base verifica:

| Requisição | Resultado esperado |
| --- | --- |
| `GET /api/status` | `200` com `{"data":{"status":"ok"}}` |
| `GET /api/rota-inexistente` | `404` em JSON, com o campo `message` |

Rode `php artisan test` para executar os testes automatizados. Os casos de autenticação, CRUD e adoção que entrarão na coleção estão no [plano de trabalho](docs/DIVISAO.md).

## Estado do projeto

Esta é a base inicial em Laravel 13, com dependências fixadas pelo Composer, rotas de API, tratamento JSON, Sanctum configurado e migration de tokens. A emissão e revogação de tokens, os CRUDs, as regras de adoção e os dados fictícios da apresentação serão implementados nas branches da dupla.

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

Depois de integrar as migrations de usuários e animais e os seeders da dupla, rode `php artisan migrate --seed` no banco local. O fluxo da coleção usa contas fictícias de administrador e adotante. Por padrão a coleção espera `admin@example.test` e `adotante@example.test`. Preencha as senhas que o `UsuarioSeeder` definir. O `AdotanteSeeder` prepara o perfil de `adotante@example.test`.

## Testes

No **Postman**, use **Import** e selecione [docs/postman/adocao.postman_collection.json](docs/postman/adocao.postman_collection.json). A variável `base_url` começa em `http://127.0.0.1:8000`. Estas duas rotas podem ser verificadas assim que o servidor estiver rodando.

| Requisição | Resultado esperado |
| --- | --- |
| `GET /api/status` | `200` com `{"data":{"status":"ok"}}` |
| `GET /api/rota-inexistente` | `404` em JSON, com o campo `message` |

Após integrar o catálogo e a autenticação, preencha `senha_admin` e `senha_adotante` nas variáveis da coleção. Execute a pasta **Fluxo de adoção** em ordem. Ela obtém dois tokens, cadastra um animal, abre a solicitação, confere a restrição de aprovação e verifica que o animal fica como `adotado`. A pasta **ViaCEP** usa o token do adotante e pode ser executada separadamente. Deixe tokens e senhas em branco ao versionar uma nova exportação.

Rode `php artisan test` para executar os testes automatizados. Os [casos de teste e contratos](docs/TESTES.md) incluem exemplos de dados, respostas esperadas e as dependências entre os módulos.

## Estado do projeto

Esta versão tem CRUD de perfis de adotantes, CRUD de solicitações, regras de adoção e consulta opcional de CEP. Para rodar o fluxo completo pelo Postman ainda é necessário integrar a emissão de tokens e o catálogo de animais. As instruções acima usam SQLite para instalação local. Antes de rodar as migrations com MySQL, integre a criação de `animais` na ordem indicada no [contrato de integração](docs/TESTES.md).

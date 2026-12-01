# Divisão do Trabalho 3

O Trabalho 3 entrega a API do Sistema de Adoção de Animais. Cada integrante implementa e testa seus módulos e registra as contribuições no Git com seus próprios commits.

## Tobias Rocha

| Parte | Entrega |
| --- | --- |
| Perfis de adotantes | Model, migration, relacionamento com a conta, CRUD, validações de criação e atualização, autorização e testes do perfil. |
| Solicitações de adoção | Model, migration, relacionamentos com animal e perfil, CRUD e transições de status. Aprovação e mudança do status do animal na mesma transação. Testes do fluxo e das permissões. |
| Instalação e entrega | Manter o `.env.example`, a configuração compartilhada, o README e a instalação do zero. Integrar os seeders, reunir os casos na coleção Postman e executar o teste final a partir de um clone limpo. Se sobrar tempo, incluir a consulta de CEP do ViaCEP. |

## Stheven Alves

| Parte | Entrega |
| --- | --- |
| Autenticação, usuários e permissões | Emissão e revogação de tokens Sanctum, validação de credenciais, perfis `admin` e `adotante`, proteção do hash da senha e seeder das contas de avaliação. Testar credenciais inválidas, acesso sem token e revogação. |
| Catálogo de animais | Model, migration, CRUD com validação no `POST` e `PUT`, filtro por status, paginação e autorização para criar, editar e remover. Produzir seeder e casos de teste do módulo. |

## Estrutura de pastas prevista

```text
sistema_adocao-laravel/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── StatusController.php       # Verificação da API, já disponível
│   │   │   ├── Auth/                      # Stheven: AuthController
│   │   │   ├── Animais/                   # Stheven: AnimalController
│   │   │   └── Adocao/                    # Tobias: AdotanteController e SolicitacaoController
│   │   ├── Requests/
│   │   │   ├── Auth/                      # Stheven: validação de credenciais
│   │   │   ├── Animais/                   # Stheven: validação de criação e atualização
│   │   │   └── Adocao/                    # Tobias: validação de perfis e solicitações
│   │   └── Resources/
│   │       ├── Animais/                   # Stheven: campos JSON do catálogo
│   │       └── Adocao/                    # Tobias: campos JSON de perfis e solicitações
│   ├── Models/
│   │   ├── User.php                       # Stheven
│   │   ├── Animal.php                     # Stheven
│   │   ├── Adotante.php                   # Tobias
│   │   └── SolicitacaoAdocao.php           # Tobias
│   └── Policies/                          # Stheven: Animal. Tobias: Adotante e Solicitacao.
├── bootstrap/ e config/                   # Tobias: configuração compartilhada
├── database/
│   ├── migrations/                        # Cada integrante escreve as dos seus models
│   └── seeders/
│       ├── DatabaseSeeder.php             # Tobias: ordem e integração dos seeders
│       ├── UsuarioSeeder.php              # Stheven
│       ├── AnimalSeeder.php               # Stheven
│       └── AdotanteSeeder.php             # Tobias
├── docs/
│   ├── DIVISAO.md                          # Este plano de trabalho
│   └── postman/                            # Tobias: coleção conjunta e dados de teste
├── routes/
│   ├── api.php                             # Stheven: autenticação e grupo protegido
│   ├── animais.php                         # Stheven: endpoints do catálogo
│   └── adocao.php                          # Tobias: endpoints de perfis e solicitações
├── tests/Feature/
│   ├── StatusApiTest.php e SanctumSetupTest.php
│   ├── Stheven/                            # Autenticação e animais
│   └── Tobias/                             # Perfis, solicitações e integração
├── .env.example                            # Tobias: configuração local de referência
├── composer.json e composer.lock            # Tobias: dependências compartilhadas
└── README.md                               # Tobias: instalação, configuração e entrega
```

As pastas dos módulos já estão montadas. As classes de negócio e os endpoints previstos abaixo serão adicionados pelos responsáveis.

## Contrato para desenvolver em paralelo

- O Laravel adiciona o prefixo `/api` às rotas de `routes/api.php`. Os arquivos de módulo já são carregados no grupo `auth:sanctum`. Nas operações protegidas, usar `Authorization: Bearer <token>`.
- Usar tabelas `users`, `animais`, `adotantes_perfis` e `solicitacoes_adocao`. `adotantes_perfis.usuario_id` referencia `users.id` e é único. Solicitações usam `animal_id` e `adotante_id`. A migration de solicitações vem depois das de animais e adotantes. Em tabelas com nomes em português, declarar o nome explicitamente no model.
- Estados de animal: `disponivel`, `em_processo`, `adotado`. Estados de solicitação: `pendente`, `em_analise`, `aprovado`, `rejeitado`. Tobias controla as mudanças de disponibilidade causadas pela adoção. Stheven cria animais como disponíveis e atualiza os demais campos do cadastro.
- Criar solicitações como `pendente` para um animal disponível. O adotante usa o perfil ligado à sua conta e só acessa seus dados. O administrador analisa, aprova e rejeita. Ao analisar ou aprovar, verificar na mesma transação se outra solicitação já reservou ou adotou o animal. Uma rejeição libera somente o animal reservado pela própria solicitação. Preservar o histórico de adoções ao remover registros relacionados.
- Retornar `data` para recursos e `meta` nas listagens paginadas. Usar `message` nos erros e `errors` para erros de campo. Usar `201` na criação, `204` na exclusão, `401` sem autenticação, `403` sem permissão, `404` para registro ausente, `409` para conflito de estado e `422` para validação.

| Rotas previstas | Responsável | O que demonstrar |
| --- | --- | --- |
| `POST /api/tokens`, `DELETE /api/tokens/atual` | Stheven | Emitir token e revogá-lo. O token revogado deve dar `401` ao acessar rota protegida. |
| `GET/POST /api/animais`, `GET/PUT/DELETE /api/animais/{animal}` | Stheven | Cadastrar um gato, filtrar com `?status=disponivel&page=1`, editar e excluir. Enviar `idade_anos: -1` para testar `422`. |
| `GET/POST /api/adotantes`, `GET/PUT/DELETE /api/adotantes/{adotante}` | Tobias | Salvar perfil com dados fictícios, editar dados próprios e verificar acesso restrito ao perfil de outra conta. |
| `GET/POST /api/solicitacoes`, `GET/PUT/DELETE /api/solicitacoes/{solicitacao}` | Tobias | Criar pedido pendente com `animal_id`, atualizar status como admin, verificar o efeito no animal e testar conflito de aprovações. |

## Integração opcional com ViaCEP

Se o CRUD e a autenticação já estiverem funcionando, Tobias pode adicionar `GET /api/localidades/cep/{cep}` para auxiliar no preenchimento do cadastro. A API recebe um CEP de oito dígitos e consulta o ViaCEP com o cliente HTTP do Laravel. Devolve CEP, cidade e UF. Na apresentação, use `01001000`; para testar, simule CEP inexistente ou serviço indisponível com `Http::fake()`. Mantenha a consulta separada do `POST` de perfil e das solicitações para que o fluxo principal funcione durante uma queda do provedor. [Documentação do ViaCEP](https://viacep.com.br/)

## Fluxo de trabalho no Git

1. Ambos fazem `git pull origin main` e criam branches a partir da mesma base. Sugestões: `feat/tobias-adocao` e `feat/stheven-auth-animais`.
2. Cada um altera os arquivos do seu módulo. Stheven cadastra as rotas de autenticação em `routes/api.php`. Tobias controla o README, as dependências e a coleção conjunta. Stheven envia os dados e resultados esperados dos seus testes no PR.
3. Integrar autenticação e animais primeiro, depois perfis e solicitações. Validar migrations e seeders em um banco vazio. Executar os testes automáticos e a coleção Postman.
4. Manter na `main` a versão de entrega. Atualizar o README com contribuições reais, limitações conhecidas e passos de instalação. Um integrante envia o link do repositório no Moodle.

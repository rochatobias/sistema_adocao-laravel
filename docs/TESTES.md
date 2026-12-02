# Testes da API de adoção

Use um banco de demonstração com dados fictícios. As rotas de adotantes, solicitações e CEP exigem `Authorization: Bearer <token>`.

## Contrato de integração com autenticação e catálogo

- A tabela `users` deve ter `tipo` com os valores `admin` e `adotante`. O `UsuarioSeeder` precisa criar `adotante@example.test` como adotante. A coleção também espera `admin@example.test` como administrador por padrão.
- `POST /api/tokens` recebe `email` e `password`. A coleção lê o token em `data.token` ou `token`.
- A migration de `animais` precisa rodar antes de `2026_12_03_000000_create_solicitacoes_adocao_table.php`. Use ID compatível com `foreignId`, as colunas `status` e `updated_at`, e os status `disponivel`, `em_processo` e `adotado`.
- O Postman cadastra um animal com `nome`, `especie: "Gato"`, `idade_anos: 2`, `porte: "Pequeno"`, `vacinado: true` e `descricao`. As respostas de `POST /api/animais` e `GET /api/animais/{id}` devem usar `data.id` e `data.status`, respectivamente.

## Perfis de adotantes

Exemplo de corpo para cadastrar um perfil numa conta de adotante sem perfil anterior:

```json
{
  "cpf": "987.654.321-00",
  "telefone": "(42) 99999-0000",
  "tipo_moradia": "Casa",
  "tem_outros_pets": false
}
```

| Rota | Caso | Esperado |
| --- | --- | --- |
| `POST /api/adotantes` | Enviar o corpo acima. Como administrador, enviar também `usuario_id` da conta de adotante. | `201`, CPF e telefone sem máscara. |
| `POST /api/adotantes` | Usar CPF `111.111.111-11`, repetir CPF cadastrado ou criar um segundo perfil para a mesma conta. | `422`. |
| `GET /api/adotantes` e `GET /api/adotantes/{id}` | Consultar o próprio perfil. A lista inclui `meta`. Outro adotante tenta abrir o mesmo ID. | `200` para o dono e `403` para quem tenta consultar perfil alheio. |
| `PUT /api/adotantes/{id}` | Reenviar o corpo alterando `tipo_moradia` para `Apartamento`. | `200`, moradia atualizada. |
| `DELETE /api/adotantes/{id}` | Remover perfil sem solicitações. Repetir com perfil que possui solicitação. | `204` para perfil livre e `409` para perfil com histórico. |

## Solicitações de adoção

| Rota | Caso | Esperado |
| --- | --- | --- |
| `POST /api/solicitacoes` | Enviar `{"animal_id": 1}` com o ID de um animal disponível. Como administrador, enviar também `adotante_id`. | `201`, solicitação `pendente`. |
| `GET /api/solicitacoes` e `GET /api/solicitacoes/{id}` | Consultar os próprios pedidos. As observações administrativas aparecem para administradores. | `200`. |
| `PUT /api/solicitacoes/{id}` | Enviar `{"status":"aprovado"}` com token de adotante. Repetir como administrador. | `403` para adotante e `200` para administrador. O animal deve ficar `adotado`. |
| `PUT /api/solicitacoes/{id}` | Com dois pedidos pendentes para o mesmo animal, mover um para `em_analise` e tentar aprovar o outro. | `409` na segunda decisão. |
| `DELETE /api/solicitacoes/{id}` | Cancelar solicitação pendente. Tentar remover uma aprovada. | `204` para pendente e `409` para aprovada. |

## Consulta de CEP

Use `GET /api/localidades/cep/01001000` para verificar `200` com São Paulo e SP. Um parâmetro como `abc` deve retornar `422`. Um CEP inexistente retorna `404`, e uma falha do ViaCEP retorna `503`. Os testes PHP simulam as respostas do serviço externo.

Na branch de adoção, os testes PHP usam SQLite em memória, tokens reais do Sanctum e dados de teste para o catálogo e os tipos de usuário. Após integrar a parte do Stheven, a pasta **Fluxo de adoção** do Postman deve ser executada contra a API rodando, com os seeders da versão integrada.

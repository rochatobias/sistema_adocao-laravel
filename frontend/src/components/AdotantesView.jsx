import { useEffect, useState } from 'react';
import { Pencil, Plus, Search, Trash2, X } from 'lucide-react';
import { api } from '../api';

const EMPTY_PERFIL = {
  usuario_id: '',
  cpf: '',
  telefone: '',
  tipo_moradia: 'Casa',
  tem_outros_pets: false,
  cep: '',
  cidade: '',
  uf: '',
};

function formatarLocalidade(adotante) {
  if (adotante.cidade && adotante.uf) {
    return `${adotante.cidade} - ${adotante.uf}`;
  }
  if (adotante.cidade) return adotante.cidade;
  if (adotante.cep) return `CEP ${adotante.cep}`;
  return '—';
}

export function AdotantesView({ usuario }) {
  const isAdmin = usuario.tipo === 'admin';
  const [adotantes, setAdotantes] = useState([]);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [feedback, setFeedback] = useState('');

  const [form, setForm] = useState(EMPTY_PERFIL);
  const [editingId, setEditingId] = useState(null);
  const [modalOpen, setModalOpen] = useState(false);
  const [saving, setSaving] = useState(false);

  const [buscandoCep, setBuscandoCep] = useState(false);
  const [cepMsg, setCepMsg] = useState('');

  async function carregar() {
    setLoading(true);
    setError('');
    try {
      const res = await api.listarAdotantes(page);
      setLastPage(res.meta.last_page);
      if (page > res.meta.last_page) {
        setPage(res.meta.last_page);
        return;
      }
      const lista = res.data || [];
      setAdotantes(lista);

      if (!isAdmin) {
        const meu = lista[0];
        if (meu) {
          setEditingId(meu.id);
          setForm({
            usuario_id: meu.usuario_id,
            cpf: meu.cpf,
            telefone: meu.telefone,
            tipo_moradia: meu.tipo_moradia,
            tem_outros_pets: Boolean(meu.tem_outros_pets),
            cep: meu.cep || '',
            cidade: meu.cidade || '',
            uf: meu.uf || '',
          });
        } else {
          setEditingId(null);
          setForm(EMPTY_PERFIL);
        }
      }
    } catch (err) {
      setError(err.message || 'Erro ao carregar perfis.');
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    carregar();
  }, [page]);

  async function handleBuscarCep() {
    const limpo = form.cep.replace(/\D/g, '');
    if (limpo.length !== 8) {
      setCepMsg('Informe um CEP com 8 dígitos para consultar.');
      return;
    }

    setBuscandoCep(true);
    setCepMsg('');
    try {
      const res = await api.consultarCep(limpo);
      setForm((prev) => ({
        ...prev,
        cep: res.data.cep,
        cidade: res.data.cidade,
        uf: res.data.uf,
      }));
      setCepMsg(`Localidade preenchida: ${res.data.cidade} - ${res.data.uf}.`);
    } catch (err) {
      setCepMsg(err.message || 'Não foi possível consultar o CEP.');
    } finally {
      setBuscandoCep(false);
    }
  }

  async function handleSavePerfil(e) {
    e.preventDefault();
    setSaving(true);
    setError('');
    setFeedback('');

    try {
      const payload = {
        cpf: form.cpf,
        telefone: form.telefone,
        tipo_moradia: form.tipo_moradia,
        tem_outros_pets: Boolean(form.tem_outros_pets),
        cep: form.cep.trim() || null,
        cidade: form.cidade.trim() || null,
        uf: form.uf.trim() || null,
      };

      if (isAdmin && !editingId) {
        payload.usuario_id = Number(form.usuario_id);
      }

      if (editingId) {
        await api.atualizarAdotante(editingId, payload);
        setFeedback('Perfil atualizado com sucesso.');
      } else {
        await api.criarAdotante(payload);
        setFeedback('Perfil cadastrado com sucesso.');
      }

      setModalOpen(false);
      setCepMsg('');
      carregar();
    } catch (err) {
      setError(err.message || 'Erro ao salvar perfil.');
    } finally {
      setSaving(false);
    }
  }

  async function handleDelete(adotante) {
    if (!window.confirm(`Remover perfil #${adotante.id}?`)) return;
    setError('');
    setFeedback('');
    try {
      await api.excluirAdotante(adotante.id);
      setFeedback(`Perfil #${adotante.id} removido.`);
      carregar();
    } catch (err) {
      setError(err.message);
    }
  }

  function openCreateAdmin() {
    setEditingId(null);
    setForm(EMPTY_PERFIL);
    setError('');
    setCepMsg('');
    setModalOpen(true);
  }

  function openEditAdmin(adotante) {
    setEditingId(adotante.id);
    setForm({
      usuario_id: adotante.usuario_id,
      cpf: adotante.cpf,
      telefone: adotante.telefone,
      tipo_moradia: adotante.tipo_moradia,
      tem_outros_pets: Boolean(adotante.tem_outros_pets),
      cep: adotante.cep || '',
      cidade: adotante.cidade || '',
      uf: adotante.uf || '',
    });
    setError('');
    setCepMsg('');
    setModalOpen(true);
  }

  function renderEnderecoCampos(prefix) {
    return (
      <>
        <div className="field">
          <label htmlFor={`${prefix}-cep`}>CEP (opcional)</label>
          <div style={{ display: 'flex', gap: 6 }}>
            <input
              id={`${prefix}-cep`}
              className="input"
              value={form.cep}
              onChange={(e) => setForm({ ...form, cep: e.target.value })}
              placeholder="00000-000"
              maxLength={9}
            />
            <button
              type="button"
              className="btn"
              onClick={handleBuscarCep}
              disabled={buscandoCep}
              title="Preencher cidade e UF via ViaCEP"
            >
              <Search size={15} />
              {buscandoCep ? '...' : 'Buscar'}
            </button>
          </div>
        </div>

        <div className="field">
          <label htmlFor={`${prefix}-cidade`}>Cidade</label>
          <input
            id={`${prefix}-cidade`}
            className="input"
            value={form.cidade}
            onChange={(e) => setForm({ ...form, cidade: e.target.value })}
            placeholder="Preenchida pelo CEP ou manual"
            maxLength={100}
          />
        </div>

        <div className="field">
          <label htmlFor={`${prefix}-uf`}>UF</label>
          <input
            id={`${prefix}-uf`}
            className="input"
            value={form.uf}
            onChange={(e) =>
              setForm({ ...form, uf: e.target.value.toUpperCase() })
            }
            placeholder="Ex.: SP"
            maxLength={2}
          />
        </div>

        {cepMsg && (
          <div className="field full">
            <span className="muted" style={{ fontSize: '0.84rem' }}>
              {cepMsg}
            </span>
          </div>
        )}
      </>
    );
  }

  return (
    <div className="stack">
      <div className="page-header" style={{ marginBottom: 4 }}>
        <div>
          <h1 className="page-title">
            {isAdmin ? 'Perfis de adotantes' : 'Meu perfil de adotante'}
          </h1>
          <p className="page-subtitle">
            {isAdmin
              ? 'Visualize e gerencie os perfis cadastrados na plataforma.'
              : 'Mantenha seus dados atualizados para poder solicitar adoções.'}
          </p>
        </div>

        {isAdmin && (
          <button type="button" className="btn btn-primary" onClick={openCreateAdmin}>
            <Plus size={16} />
            Novo perfil
          </button>
        )}
      </div>

      {error && <div className="alert alert-error">{error}</div>}
      {feedback && <div className="alert alert-success">{feedback}</div>}

      {loading ? (
        <div className="empty-state">Carregando...</div>
      ) : !isAdmin ? (
        <div className="panel">
          <form onSubmit={handleSavePerfil} className="form-grid">
            <div className="field">
              <label htmlFor="perfil-cpf">CPF</label>
              <input
                id="perfil-cpf"
                className="input"
                value={form.cpf}
                onChange={(e) => setForm({ ...form, cpf: e.target.value })}
                placeholder="Somente números ou 000.000.000-00"
                required
              />
            </div>

            <div className="field">
              <label htmlFor="perfil-tel">Telefone</label>
              <input
                id="perfil-tel"
                className="input"
                value={form.telefone}
                onChange={(e) => setForm({ ...form, telefone: e.target.value })}
                placeholder="(11) 99999-9999"
                required
              />
            </div>

            <div className="field">
              <label htmlFor="perfil-moradia">Tipo de moradia</label>
              <select
                id="perfil-moradia"
                className="select"
                value={form.tipo_moradia}
                onChange={(e) =>
                  setForm({ ...form, tipo_moradia: e.target.value })
                }
              >
                <option value="Casa">Casa</option>
                <option value="Apartamento">Apartamento</option>
                <option value="Chácara">Chácara</option>
              </select>
            </div>

            {renderEnderecoCampos('perfil')}

            <div className="field full">
              <label className="checkbox-row">
                <input
                  type="checkbox"
                  checked={form.tem_outros_pets}
                  onChange={(e) =>
                    setForm({ ...form, tem_outros_pets: e.target.checked })
                  }
                />
                Já possui outros pets em casa
              </label>
            </div>

            <div className="field full" style={{ alignItems: 'flex-start' }}>
              <button type="submit" className="btn btn-primary" disabled={saving}>
                {saving
                  ? 'Salvando...'
                  : editingId
                    ? 'Atualizar perfil'
                    : 'Cadastrar perfil'}
              </button>
            </div>
          </form>
        </div>
      ) : adotantes.length === 0 ? (
        <div className="empty-state">Nenhum perfil de adotante cadastrado.</div>
      ) : (
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Usuário</th>
                <th>CPF</th>
                <th>Telefone</th>
                <th>Moradia</th>
                <th>Localidade</th>
                <th>Outros pets</th>
                <th>Ações</th>
              </tr>
            </thead>
            <tbody>
              {adotantes.map((ad) => (
                <tr key={ad.id}>
                  <td>{ad.id}</td>
                  <td>#{ad.usuario_id}</td>
                  <td>{ad.cpf}</td>
                  <td>{ad.telefone}</td>
                  <td>{ad.tipo_moradia}</td>
                  <td>{formatarLocalidade(ad)}</td>
                  <td>{ad.tem_outros_pets ? 'Sim' : 'Não'}</td>
                  <td>
                    <div style={{ display: 'flex', gap: 6 }}>
                      <button
                        type="button"
                        className="btn btn-sm"
                        onClick={() => openEditAdmin(ad)}
                      >
                        <Pencil size={14} />
                        Editar
                      </button>
                      <button
                        type="button"
                        className="btn btn-danger btn-sm"
                        onClick={() => handleDelete(ad)}
                      >
                        <Trash2 size={14} />
                        Remover
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {isAdmin && lastPage > 1 && (
        <div className="pagination">
          <button type="button" className="btn btn-sm" disabled={loading || page <= 1} onClick={() => setPage(page - 1)}>
            Anterior
          </button>
          <span>Página {page} de {lastPage}</span>
          <button type="button" className="btn btn-sm" disabled={loading || page >= lastPage} onClick={() => setPage(page + 1)}>
            Próxima
          </button>
        </div>
      )}

      {isAdmin && modalOpen && (
        <div className="modal-backdrop" onClick={() => setModalOpen(false)}>
          <div className="modal" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h2 className="modal-title">
                {editingId ? `Editar perfil #${editingId}` : 'Novo perfil de adotante'}
              </h2>
              <button
                type="button"
                className="btn btn-sm"
                onClick={() => setModalOpen(false)}
              >
                <X size={15} />
              </button>
            </div>

            <form onSubmit={handleSavePerfil} className="form-grid">
              {!editingId && (
                <div className="field">
                  <label htmlFor="adm-uid">ID do usuário (adotante)</label>
                  <input
                    id="adm-uid"
                    type="number"
                    min={1}
                    className="input"
                    value={form.usuario_id}
                    onChange={(e) =>
                      setForm({ ...form, usuario_id: e.target.value })
                    }
                    required
                  />
                </div>
              )}

              <div className="field">
                <label htmlFor="adm-cpf">CPF</label>
                <input
                  id="adm-cpf"
                  className="input"
                  value={form.cpf}
                  onChange={(e) => setForm({ ...form, cpf: e.target.value })}
                  required
                />
              </div>

              <div className="field">
                <label htmlFor="adm-tel">Telefone</label>
                <input
                  id="adm-tel"
                  className="input"
                  value={form.telefone}
                  onChange={(e) => setForm({ ...form, telefone: e.target.value })}
                  required
                />
              </div>

              <div className="field">
                <label htmlFor="adm-moradia">Tipo de moradia</label>
                <select
                  id="adm-moradia"
                  className="select"
                  value={form.tipo_moradia}
                  onChange={(e) =>
                    setForm({ ...form, tipo_moradia: e.target.value })
                  }
                >
                  <option value="Casa">Casa</option>
                  <option value="Apartamento">Apartamento</option>
                  <option value="Chácara">Chácara</option>
                </select>
              </div>

              {renderEnderecoCampos('adm')}

              <div className="field full">
                <label className="checkbox-row">
                  <input
                    type="checkbox"
                    checked={form.tem_outros_pets}
                    onChange={(e) =>
                      setForm({ ...form, tem_outros_pets: e.target.checked })
                    }
                  />
                  Possui outros pets
                </label>
              </div>

              <div className="modal-footer full">
                <button
                  type="button"
                  className="btn"
                  onClick={() => setModalOpen(false)}
                >
                  Cancelar
                </button>
                <button
                  type="submit"
                  className="btn btn-primary"
                  disabled={saving}
                >
                  {saving ? 'Salvando...' : 'Salvar'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}

import { useEffect, useState } from 'react';
import { Pencil, Plus, Trash2, X } from 'lucide-react';
import { api } from '../api';

const STATUS_LABEL = {
  disponivel: { text: 'Disponível', cls: 'badge-green' },
  em_processo: { text: 'Em processo', cls: 'badge-amber' },
  adotado: { text: 'Adotado', cls: 'badge-gray' },
};

const EMPTY_FORM = {
  nome: '',
  especie: 'Cachorro',
  idade_anos: 1,
  porte: 'Médio',
  vacinado: false,
  descricao: '',
};

export function AnimaisView({ usuario, onGoToPerfil, onSolicitacaoCriada }) {
  const isAdmin = usuario.tipo === 'admin';
  const [animais, setAnimais] = useState([]);
  const [meta, setMeta] = useState(null);
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [feedback, setFeedback] = useState('');

  const [modalOpen, setModalOpen] = useState(false);
  const [editingAnimal, setEditingAnimal] = useState(null);
  const [form, setForm] = useState(EMPTY_FORM);
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState('');

  const [requestingId, setRequestingId] = useState(null);

  async function carregarAnimais(targetPage = page, targetStatus = statusFilter) {
    setLoading(true);
    setError('');
    try {
      const res = await api.listarAnimais({
        page: targetPage,
        status: targetStatus || undefined,
      });
      if (targetPage > res.meta.last_page) {
        setPage(res.meta.last_page);
        return;
      }
      setAnimais(res.data || []);
      setMeta(res.meta || null);
    } catch (err) {
      setError(err.message || 'Erro ao carregar animais.');
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    carregarAnimais(page, statusFilter);
  }, [page, statusFilter]);

  function openCreate() {
    setEditingAnimal(null);
    setForm(EMPTY_FORM);
    setFormError('');
    setModalOpen(true);
  }

  function openEdit(animal) {
    setEditingAnimal(animal);
    setForm({
      nome: animal.nome,
      especie: animal.especie,
      idade_anos: animal.idade_anos,
      porte: animal.porte,
      vacinado: Boolean(animal.vacinado),
      descricao: animal.descricao || '',
    });
    setFormError('');
    setModalOpen(true);
  }

  async function handleSave(e) {
    e.preventDefault();
    setSaving(true);
    setFormError('');
    try {
      const payload = {
        ...form,
        idade_anos: Number(form.idade_anos),
        descricao: form.descricao.trim() || null,
      };
      if (editingAnimal) {
        await api.atualizarAnimal(editingAnimal.id, payload);
        setFeedback(`Cadastro de ${payload.nome} atualizado.`);
      } else {
        await api.criarAnimal(payload);
        setFeedback(`${payload.nome} cadastrado como disponível.`);
      }
      setModalOpen(false);
      carregarAnimais(page, statusFilter);
    } catch (err) {
      setFormError(err.message || 'Erro ao salvar animal.');
    } finally {
      setSaving(false);
    }
  }

  async function handleDelete(animal) {
    if (!window.confirm(`Remover ${animal.nome} do catálogo?`)) return;
    setError('');
    setFeedback('');
    try {
      await api.excluirAnimal(animal.id);
      setFeedback(`${animal.nome} removido.`);
      carregarAnimais(page, statusFilter);
    } catch (err) {
      setError(err.message);
    }
  }

  async function handleSolicitar(animal) {
    setError('');
    setFeedback('');
    setRequestingId(animal.id);
    try {
      await api.criarSolicitacao({ animal_id: animal.id });
      setFeedback(`Solicitação de adoção enviada para ${animal.nome}.`);
      if (onSolicitacaoCriada) onSolicitacaoCriada();
    } catch (err) {
      if (err.status === 409 && err.message.toLowerCase().includes('perfil')) {
        setError(
          'Você precisa cadastrar seu perfil de adotante antes de solicitar uma adoção.'
        );
      } else {
        setError(err.message);
      }
    } finally {
      setRequestingId(null);
    }
  }

  return (
    <div>
      <div className="page-header">
        <div>
          <h1 className="page-title">Animais</h1>
          <p className="page-subtitle">
            {isAdmin
              ? 'Gerencie o catálogo da ONG. O status é atualizado pelo fluxo de adoção.'
              : 'Conheça os animais cadastrados e solicite adoção para os disponíveis.'}
          </p>
        </div>
        {isAdmin && (
          <button type="button" className="btn btn-primary" onClick={openCreate}>
            <Plus size={16} />
            Novo animal
          </button>
        )}
      </div>

      {error && (
        <div className="alert alert-error">
          {error}{' '}
          {!isAdmin && error.includes('perfil') && (
            <button
              type="button"
              className="btn btn-sm"
              style={{ marginLeft: 8 }}
              onClick={onGoToPerfil}
            >
              Ir para Meu perfil
            </button>
          )}
        </div>
      )}
      {feedback && <div className="alert alert-success">{feedback}</div>}

      <div className="toolbar">
        <div className="filter-pills">
          {[
            { value: '', label: 'Todos' },
            { value: 'disponivel', label: 'Disponíveis' },
            { value: 'em_processo', label: 'Em processo' },
            { value: 'adotado', label: 'Adotados' },
          ].map((item) => (
            <button
              key={item.value || 'all'}
              type="button"
              className={`pill ${statusFilter === item.value ? 'active' : ''}`}
              onClick={() => {
                setPage(1);
                setStatusFilter(item.value);
              }}
            >
              {item.label}
            </button>
          ))}
        </div>
        {meta && (
          <span className="muted" style={{ fontSize: '0.85rem' }}>
            {meta.total} {meta.total === 1 ? 'registro' : 'registros'}
          </span>
        )}
      </div>

      {loading ? (
        <div className="empty-state">Carregando animais...</div>
      ) : animais.length === 0 ? (
        <div className="empty-state">Nenhum animal encontrado com este filtro.</div>
      ) : (
        <div className="grid-cards">
          {animais.map((animal) => {
            const st = STATUS_LABEL[animal.status] || {
              text: animal.status,
              cls: 'badge-gray',
            };
            return (
              <article key={animal.id} className="animal-card">
                <div className="animal-card-top">
                  <div>
                    <h2 className="animal-name">{animal.nome}</h2>
                    <div className="animal-meta">
                      {animal.especie} · Porte {animal.porte.toLowerCase()}
                    </div>
                  </div>
                  <span className={`badge ${st.cls}`}>{st.text}</span>
                </div>

                <div className="animal-tags">
                  <span className="tag">
                    {animal.idade_anos}{' '}
                    {animal.idade_anos === 1 ? 'ano' : 'anos'}
                  </span>
                  <span className="tag">
                    {animal.vacinado ? 'Vacinado' : 'Não vacinado'}
                  </span>
                  <span className="tag">#{animal.id}</span>
                </div>

                <p className="animal-desc">
                  {animal.descricao || 'Sem observações adicionais.'}
                </p>

                <div className="card-actions">
                  {!isAdmin && animal.status === 'disponivel' && (
                    <button
                      type="button"
                      className="btn btn-primary btn-sm"
                      disabled={requestingId === animal.id}
                      onClick={() => handleSolicitar(animal)}
                    >
                      {requestingId === animal.id
                        ? 'Enviando...'
                        : 'Solicitar adoção'}
                    </button>
                  )}

                  {isAdmin && (
                    <>
                      <button
                        type="button"
                        className="btn btn-sm"
                        onClick={() => openEdit(animal)}
                      >
                        <Pencil size={14} />
                        Editar
                      </button>
                      <button
                        type="button"
                        className="btn btn-danger btn-sm"
                        onClick={() => handleDelete(animal)}
                      >
                        <Trash2 size={14} />
                        Remover
                      </button>
                    </>
                  )}
                </div>
              </article>
            );
          })}
        </div>
      )}

      {meta && meta.last_page > 1 && (
        <div className="pagination">
          <button
            type="button"
            className="btn btn-sm"
            disabled={page <= 1}
            onClick={() => setPage((p) => p - 1)}
          >
            Anterior
          </button>
          <span>
            Página {meta.current_page} de {meta.last_page}
          </span>
          <button
            type="button"
            className="btn btn-sm"
            disabled={page >= meta.last_page}
            onClick={() => setPage((p) => p + 1)}
          >
            Próxima
          </button>
        </div>
      )}

      {modalOpen && (
        <div className="modal-backdrop" onClick={() => setModalOpen(false)}>
          <div className="modal" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h2 className="modal-title">
                {editingAnimal ? `Editar ${editingAnimal.nome}` : 'Novo animal'}
              </h2>
              <button
                type="button"
                className="btn btn-sm"
                onClick={() => setModalOpen(false)}
              >
                <X size={15} />
              </button>
            </div>

            {formError && <div className="alert alert-error">{formError}</div>}

            <form onSubmit={handleSave} className="form-grid">
              <div className="field">
                <label htmlFor="animal-nome">Nome</label>
                <input
                  id="animal-nome"
                  className="input"
                  value={form.nome}
                  onChange={(e) => setForm({ ...form, nome: e.target.value })}
                  required
                  maxLength={100}
                />
              </div>

              <div className="field">
                <label htmlFor="animal-especie">Espécie</label>
                <input
                  id="animal-especie"
                  className="input"
                  value={form.especie}
                  onChange={(e) => setForm({ ...form, especie: e.target.value })}
                  required
                  maxLength={50}
                />
              </div>

              <div className="field">
                <label htmlFor="animal-idade">Idade (anos)</label>
                <input
                  id="animal-idade"
                  type="number"
                  min={0}
                  max={40}
                  className="input"
                  value={form.idade_anos}
                  onChange={(e) =>
                    setForm({ ...form, idade_anos: e.target.value })
                  }
                  required
                />
              </div>

              <div className="field">
                <label htmlFor="animal-porte">Porte</label>
                <select
                  id="animal-porte"
                  className="select"
                  value={form.porte}
                  onChange={(e) => setForm({ ...form, porte: e.target.value })}
                >
                  <option value="Pequeno">Pequeno</option>
                  <option value="Médio">Médio</option>
                  <option value="Grande">Grande</option>
                </select>
              </div>

              <div className="field full">
                <label className="checkbox-row">
                  <input
                    type="checkbox"
                    checked={form.vacinado}
                    onChange={(e) =>
                      setForm({ ...form, vacinado: e.target.checked })
                    }
                  />
                  Animal vacinado
                </label>
              </div>

              <div className="field full">
                <label htmlFor="animal-desc">Descrição</label>
                <textarea
                  id="animal-desc"
                  rows={3}
                  className="textarea"
                  value={form.descricao}
                  onChange={(e) =>
                    setForm({ ...form, descricao: e.target.value })
                  }
                  maxLength={2000}
                />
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

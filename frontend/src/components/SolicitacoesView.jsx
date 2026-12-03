import { useEffect, useState } from 'react';
import { X } from 'lucide-react';
import { api } from '../api';

const STATUS_SOLICITACAO = {
  pendente: { text: 'Pendente', cls: 'badge-amber' },
  em_analise: { text: 'Em análise', cls: 'badge-blue' },
  aprovado: { text: 'Aprovado', cls: 'badge-green' },
  rejeitado: { text: 'Rejeitado', cls: 'badge-red' },
};

const TRANSICOES_PERMITIDAS = {
  pendente: [
    { value: 'em_analise', label: 'Colocar em análise' },
    { value: 'aprovado', label: 'Aprovar adoção' },
    { value: 'rejeitado', label: 'Rejeitar' },
  ],
  em_analise: [
    { value: 'aprovado', label: 'Aprovar adoção' },
    { value: 'rejeitado', label: 'Rejeitar' },
  ],
};

function formatarData(iso) {
  if (!iso) return '-';
  return new Date(iso).toLocaleString('pt-BR', {
    dateStyle: 'short',
    timeStyle: 'short',
  });
}

export function SolicitacoesView({ usuario }) {
  const isAdmin = usuario.tipo === 'admin';
  const [solicitacoes, setSolicitacoes] = useState([]);
  const [animaisMap, setAnimaisMap] = useState({});
  const [adotantesMap, setAdotantesMap] = useState({});
  const [meta, setMeta] = useState(null);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [feedback, setFeedback] = useState('');

  const [editing, setEditing] = useState(null);
  const [novoStatus, setNovoStatus] = useState('');
  const [observacoes, setObservacoes] = useState('');
  const [saving, setSaving] = useState(false);
  const [modalError, setModalError] = useState('');

  async function carregar(targetPage = page) {
    setLoading(true);
    setError('');
    try {
      const [solRes, animRes, adotRes] = await Promise.all([
        api.listarSolicitacoes(targetPage),
        api.listarAnimais({ per_page: 50 }),
        isAdmin ? api.listarAdotantes(1) : Promise.resolve({ data: [] }),
      ]);

      setSolicitacoes(solRes.data || []);
      setMeta(solRes.meta || null);

      const aMap = {};
      for (const a of animRes.data || []) {
        aMap[a.id] = a;
      }
      setAnimaisMap(aMap);

      const adMap = {};
      for (const ad of adotRes.data || []) {
        adMap[ad.id] = ad;
      }
      setAdotantesMap(adMap);
    } catch (err) {
      setError(err.message || 'Erro ao carregar solicitações.');
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    carregar(page);
  }, [page]);

  function openAnalise(sol) {
    const opcoes = TRANSICOES_PERMITIDAS[sol.status] || [];
    setEditing(sol);
    setNovoStatus(opcoes[0]?.value || sol.status);
    setObservacoes(sol.observacoes_admin || '');
    setModalError('');
  }

  async function handleAtualizar(e) {
    e.preventDefault();
    setSaving(true);
    setModalError('');
    setFeedback('');
    try {
      await api.atualizarSolicitacao(editing.id, {
        status: novoStatus,
        observacoes_admin: observacoes.trim() || null,
      });
      setEditing(null);
      setFeedback(`Solicitação #${editing.id} atualizada.`);
      carregar(page);
    } catch (err) {
      setModalError(err.message || 'Não foi possível atualizar.');
    } finally {
      setSaving(false);
    }
  }

  async function handleCancelar(sol) {
    if (!window.confirm(`Cancelar a solicitação #${sol.id}?`)) return;
    setError('');
    setFeedback('');
    try {
      await api.cancelarSolicitacao(sol.id);
      setFeedback(`Solicitação #${sol.id} cancelada.`);
      carregar(page);
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <div>
      <div className="page-header">
        <div>
          <h1 className="page-title">Solicitações de adoção</h1>
          <p className="page-subtitle">
            {isAdmin
              ? 'Analise, aprove ou rejeite pedidos de adoção.'
              : 'Acompanhe o andamento dos seus pedidos de adoção.'}
          </p>
        </div>
      </div>

      {error && <div className="alert alert-error">{error}</div>}
      {feedback && <div className="alert alert-success">{feedback}</div>}

      {loading ? (
        <div className="empty-state">Carregando solicitações...</div>
      ) : solicitacoes.length === 0 ? (
        <div className="empty-state">Nenhuma solicitação encontrada.</div>
      ) : (
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Animal</th>
                {isAdmin && <th>Adotante</th>}
                <th>Status</th>
                <th>Data</th>
                {isAdmin && <th>Observações</th>}
                <th>Ações</th>
              </tr>
            </thead>
            <tbody>
              {solicitacoes.map((sol) => {
                const st = STATUS_SOLICITACAO[sol.status] || {
                  text: sol.status,
                  cls: 'badge-gray',
                };
                const animal = animaisMap[sol.animal_id];
                const adotante = adotantesMap[sol.adotante_id];
                const podeAnalisar =
                  isAdmin && Boolean(TRANSICOES_PERMITIDAS[sol.status]);

                return (
                  <tr key={sol.id}>
                    <td>{sol.id}</td>
                    <td>
                      {animal ? (
                        <>
                          <strong>{animal.nome}</strong>{' '}
                          <span className="muted">({animal.especie})</span>
                        </>
                      ) : (
                        `Animal #${sol.animal_id}`
                      )}
                    </td>
                    {isAdmin && (
                      <td>
                        {adotante ? (
                          <>
                            Perfil #{adotante.id}{' '}
                            <span className="muted">({adotante.tipo_moradia})</span>
                          </>
                        ) : (
                          `Perfil #${sol.adotante_id}`
                        )}
                      </td>
                    )}
                    <td>
                      <span className={`badge ${st.cls}`}>{st.text}</span>
                    </td>
                    <td>{formatarData(sol.data_solicitacao)}</td>
                    {isAdmin && (
                      <td className="muted">
                        {sol.observacoes_admin || '—'}
                      </td>
                    )}
                    <td>
                      <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap' }}>
                        {podeAnalisar && (
                          <button
                            type="button"
                            className="btn btn-primary btn-sm"
                            onClick={() => openAnalise(sol)}
                          >
                            Atualizar status
                          </button>
                        )}
                        {sol.status === 'pendente' && (
                          <button
                            type="button"
                            className="btn btn-danger btn-sm"
                            onClick={() => handleCancelar(sol)}
                          >
                            Cancelar
                          </button>
                        )}
                        {!podeAnalisar && sol.status !== 'pendente' && (
                          <span className="muted" style={{ fontSize: '0.82rem' }}>
                            Finalizada
                          </span>
                        )}
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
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

      {editing && (
        <div className="modal-backdrop" onClick={() => setEditing(null)}>
          <div className="modal" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h2 className="modal-title">Solicitação #{editing.id}</h2>
              <button
                type="button"
                className="btn btn-sm"
                onClick={() => setEditing(null)}
              >
                <X size={15} />
              </button>
            </div>

            {modalError && <div className="alert alert-error">{modalError}</div>}

            <form onSubmit={handleAtualizar} className="stack">
              <div className="field">
                <label htmlFor="sol-status">Novo status</label>
                <select
                  id="sol-status"
                  className="select"
                  value={novoStatus}
                  onChange={(e) => setNovoStatus(e.target.value)}
                >
                  {(TRANSICOES_PERMITIDAS[editing.status] || []).map((opt) => (
                    <option key={opt.value} value={opt.value}>
                      {opt.label}
                    </option>
                  ))}
                </select>
              </div>

              <div className="field">
                <label htmlFor="sol-obs">Observações da ONG (opcional)</label>
                <textarea
                  id="sol-obs"
                  rows={3}
                  className="textarea"
                  value={observacoes}
                  onChange={(e) => setObservacoes(e.target.value)}
                  maxLength={1000}
                  placeholder="Ex.: Entrevista agendada para sexta-feira."
                />
              </div>

              <div className="modal-footer">
                <button
                  type="button"
                  className="btn"
                  onClick={() => setEditing(null)}
                >
                  Fechar
                </button>
                <button
                  type="submit"
                  className="btn btn-primary"
                  disabled={saving}
                >
                  {saving ? 'Salvando...' : 'Confirmar'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}

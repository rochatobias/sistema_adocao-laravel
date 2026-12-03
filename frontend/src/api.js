const TOKEN_KEY = 'adocao_token';
const USER_KEY = 'adocao_user';

export function getSavedSession() {
  const token = localStorage.getItem(TOKEN_KEY);
  const rawUser = localStorage.getItem(USER_KEY);
  if (!token || !rawUser) return null;

  try {
    return { token, usuario: JSON.parse(rawUser) };
  } catch {
    return null;
  }
}

export function saveSession(token, usuario) {
  localStorage.setItem(TOKEN_KEY, token);
  localStorage.setItem(USER_KEY, JSON.stringify(usuario));
}

export function clearSession() {
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);
}

export class ApiError extends Error {
  constructor(message, status, errors = null) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

async function request(path, options = {}) {
  const session = getSavedSession();
  const headers = {
    Accept: 'application/json',
    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(session?.token ? { Authorization: `Bearer ${session.token}` } : {}),
    ...options.headers,
  };

  const response = await fetch(`/api${path}`, {
    ...options,
    headers,
  });

  if (response.status === 204) {
    return null;
  }

  let payload = null;
  const contentType = response.headers.get('content-type') || '';
  if (contentType.includes('application/json')) {
    payload = await response.json();
  }

  if (!response.ok) {
    const firstFieldError = payload?.errors
      ? Object.values(payload.errors).flat()[0]
      : null;
    const message = firstFieldError || payload?.message || `Erro ${response.status}`;
    throw new ApiError(message, response.status, payload?.errors || null);
  }

  return payload;
}

export const api = {
  status: () => request('/status'),

  login: (email, password) =>
    request('/tokens', {
      method: 'POST',
      body: JSON.stringify({ email, password, device_name: 'web' }),
    }),

  logout: () => request('/tokens/atual', { method: 'DELETE' }),

  // Animais
  listarAnimais: (params = {}) => {
    const query = new URLSearchParams();
    if (params.status) query.set('status', params.status);
    if (params.page) query.set('page', String(params.page));
    if (params.per_page) query.set('per_page', String(params.per_page));
    const qs = query.toString();
    return request(`/animais${qs ? `?${qs}` : ''}`);
  },
  criarAnimal: (dados) =>
    request('/animais', { method: 'POST', body: JSON.stringify(dados) }),
  atualizarAnimal: (id, dados) =>
    request(`/animais/${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
  excluirAnimal: (id) => request(`/animais/${id}`, { method: 'DELETE' }),

  // Adotantes
  listarAdotantes: (page = 1) => request(`/adotantes?page=${page}`),
  criarAdotante: (dados) =>
    request('/adotantes', { method: 'POST', body: JSON.stringify(dados) }),
  atualizarAdotante: (id, dados) =>
    request(`/adotantes/${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
  excluirAdotante: (id) => request(`/adotantes/${id}`, { method: 'DELETE' }),

  // Solicitações
  listarSolicitacoes: (page = 1) => request(`/solicitacoes?page=${page}`),
  criarSolicitacao: (dados) =>
    request('/solicitacoes', { method: 'POST', body: JSON.stringify(dados) }),
  atualizarSolicitacao: (id, dados) =>
    request(`/solicitacoes/${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
  cancelarSolicitacao: (id) =>
    request(`/solicitacoes/${id}`, { method: 'DELETE' }),

  // ViaCEP
  consultarCep: (cep) => request(`/localidades/cep/${cep}`),
};

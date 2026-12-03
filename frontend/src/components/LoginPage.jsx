import { useState } from 'react';
import { Moon, PawPrint, Sun } from 'lucide-react';
import { api } from '../api';

export function LoginPage({ onLogin, theme, onToggleTheme }) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await api.login(email, password);
      onLogin(res.data.token, res.data.usuario);
    } catch (err) {
      setError(err.message || 'Não foi possível entrar.');
    } finally {
      setLoading(false);
    }
  }

  function fillDemo(demoEmail) {
    setEmail(demoEmail);
    setPassword('senha1234');
    setError('');
  }

  return (
    <div className="login-page">
      <div className="login-box">
        <div className="login-header">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
            <span className="brand-mark">
              <PawPrint size={16} />
            </span>
            <button
              type="button"
              className="btn btn-sm"
              onClick={onToggleTheme}
              title={theme === 'dark' ? 'Modo claro' : 'Modo escuro'}
              aria-label={theme === 'dark' ? 'Ativar modo claro' : 'Ativar modo escuro'}
            >
              {theme === 'dark' ? <Sun size={14} /> : <Moon size={14} />}
            </button>
          </div>
          <h1>Sistema de Adoção</h1>
          <p>Entre com sua conta para acessar o catálogo e as solicitações.</p>
        </div>

        {error && <div className="alert alert-error">{error}</div>}

        <form onSubmit={handleSubmit} className="stack">
          <div className="field">
            <label htmlFor="email">E-mail</label>
            <input
              id="email"
              type="email"
              className="input"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="nome@exemplo.com"
              required
              autoFocus
            />
          </div>

          <div className="field">
            <label htmlFor="password">Senha</label>
            <input
              id="password"
              type="password"
              className="input"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              placeholder="Sua senha"
              required
            />
          </div>

          <button type="submit" className="btn btn-primary" disabled={loading}>
            {loading ? 'Entrando...' : 'Entrar'}
          </button>
        </form>

        <div className="demo-box">
          <p className="demo-label">Contas de demonstração (seeder):</p>
          <div className="demo-actions">
            <button
              type="button"
              className="btn btn-sm"
              onClick={() => fillDemo('admin@example.test')}
            >
              Preencher Admin
            </button>
            <button
              type="button"
              className="btn btn-sm"
              onClick={() => fillDemo('adotante@example.test')}
            >
              Preencher Adotante
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

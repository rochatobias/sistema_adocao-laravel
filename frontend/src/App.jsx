import { useEffect, useState } from 'react';
import { LogOut, Moon, PawPrint, Sun } from 'lucide-react';
import { api, clearSession, getSavedSession, saveSession } from './api';
import { LoginPage } from './components/LoginPage';
import { AnimaisView } from './components/AnimaisView';
import { SolicitacoesView } from './components/SolicitacoesView';
import { AdotantesView } from './components/AdotantesView';

const THEME_KEY = 'adocao_theme';

function getInitialTheme() {
  const saved = localStorage.getItem(THEME_KEY);
  if (saved === 'dark' || saved === 'light') return saved;
  return window.matchMedia?.('(prefers-color-scheme: dark)').matches
    ? 'dark'
    : 'light';
}

export default function App() {
  const [session, setSession] = useState(() => getSavedSession());
  const [tab, setTab] = useState('animais');
  const [theme, setTheme] = useState(getInitialTheme);

  useEffect(() => {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem(THEME_KEY, theme);
  }, [theme]);

  function toggleTheme() {
    setTheme((prev) => (prev === 'dark' ? 'light' : 'dark'));
  }

  function handleLogin(token, usuario) {
    saveSession(token, usuario);
    setSession({ token, usuario });
    setTab('animais');
  }

  async function handleLogout() {
    try {
      await api.logout();
    } catch {
      // Mesmo se o token já tiver expirado, limpamos a sessão local.
    } finally {
      clearSession();
      setSession(null);
    }
  }

  if (!session) {
    return (
      <LoginPage
        onLogin={handleLogin}
        theme={theme}
        onToggleTheme={toggleTheme}
      />
    );
  }

  const { usuario } = session;
  const isAdmin = usuario.tipo === 'admin';

  return (
    <div>
      <header className="topbar">
        <div className="container topbar-inner">
          <div style={{ display: 'flex', alignItems: 'center', gap: 20, flexWrap: 'wrap' }}>
            <div className="brand">
              <span className="brand-mark">
                <PawPrint size={16} />
              </span>
              <span>Sistema de Adoção</span>
            </div>

            <nav className="nav" aria-label="Navegação principal">
              <button
                type="button"
                className={`nav-btn ${tab === 'animais' ? 'active' : ''}`}
                onClick={() => setTab('animais')}
              >
                Animais
              </button>
              <button
                type="button"
                className={`nav-btn ${tab === 'solicitacoes' ? 'active' : ''}`}
                onClick={() => setTab('solicitacoes')}
              >
                Solicitações
              </button>
              <button
                type="button"
                className={`nav-btn ${tab === 'adotantes' ? 'active' : ''}`}
                onClick={() => setTab('adotantes')}
              >
                {isAdmin ? 'Adotantes' : 'Meu perfil'}
              </button>
            </nav>
          </div>

          <div className="user-bar">
            <span>{usuario.name}</span>
            <span className="user-role">{usuario.tipo}</span>
            <button
              type="button"
              className="btn btn-sm"
              onClick={toggleTheme}
              title={theme === 'dark' ? 'Modo claro' : 'Modo escuro'}
              aria-label={theme === 'dark' ? 'Ativar modo claro' : 'Ativar modo escuro'}
            >
              {theme === 'dark' ? <Sun size={14} /> : <Moon size={14} />}
            </button>
            <button type="button" className="btn btn-sm" onClick={handleLogout}>
              <LogOut size={14} />
              Sair
            </button>
          </div>
        </div>
      </header>

      <main className="container main">
        {tab === 'animais' && (
          <AnimaisView
            usuario={usuario}
            onGoToPerfil={() => setTab('adotantes')}
          />
        )}
        {tab === 'solicitacoes' && <SolicitacoesView usuario={usuario} />}
        {tab === 'adotantes' && <AdotantesView usuario={usuario} />}
      </main>
    </div>
  );
}

import { Link, NavLink, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { useTheme } from '../useTheme'

const ROTULO_CONTA = {
  competidor: 'Competidor',
  competidor_responsavel: 'Competidor + Responsável',
  responsavel: 'Responsável',
  organizador: 'Organizador',
}

const TIPOS_COM_INSCRICOES = ['competidor', 'competidor_responsavel', 'responsavel']
const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']

export default function Header() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const [tema, alternarTema] = useTheme()

  async function sair() {
    await logout()
    navigate('/')
  }

  const escuro = tema === 'dark'
  const rotuloTema = escuro ? 'Ativar tema claro' : 'Ativar tema escuro'

  return (
    <nav className="ff-nav">
      <div className="ff-nav-interno">
        <Link to="/" className="ff-wordmark">
          <span className="ff-simbolo">FF</span>
          Fight<em>Flow</em>
        </Link>

        <NavLink to="/mural">Mural</NavLink>
        {user && TIPOS_COM_INSCRICOES.includes(user.tipo_conta) && (
          <NavLink to="/minhas-inscricoes">Minhas inscrições</NavLink>
        )}
        {user?.tipo_conta === 'organizador' && (
          <NavLink to="/dashboard">Meus eventos</NavLink>
        )}

        <button
          type="button"
          className="ff-btn-icone"
          onClick={alternarTema}
          aria-label={rotuloTema}
          title={rotuloTema}
        >
          {escuro ? '◑' : '◐'}
        </button>

        {user ? (
          <>
            <span className="ff-nav-divisor" aria-hidden="true" />
            <div className="ff-nav-conta">
              {TIPOS_QUE_COMPETEM.includes(user.tipo_conta) ? (
                <Link to={`/atletas/${user.id}`}>{user.name}</Link>
              ) : (
                user.name
              )}
              <span>{ROTULO_CONTA[user.tipo_conta] ?? user.tipo_conta}</span>
            </div>
            <button type="button" className="ff-btn ff-btn--secundario" onClick={sair}>
              Sair
            </button>
          </>
        ) : (
          <Link to="/login" className="ff-btn ff-btn--secundario">
            Entrar
          </Link>
        )}
      </div>
    </nav>
  )
}

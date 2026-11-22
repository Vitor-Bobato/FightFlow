import { useRef, useState } from 'react'
import { Link, NavLink, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { useTheme } from '../useTheme'
import { ROTULO_CONTA } from '../utils/formato'

const TIPOS_COM_INSCRICOES = ['competidor', 'competidor_responsavel', 'responsavel']
const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']

export default function Header() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const { pathname } = useLocation()
  const [tema, alternarTema] = useTheme()
  // A gaveta guarda a rota em que foi aberta: mudar de tela já a fecha.
  const [gavetaEm, setGavetaEm] = useState(null)
  const botaoMenu = useRef(null)
  const gavetaAberta = gavetaEm === pathname

  async function sair() {
    await logout()
    navigate('/')
  }

  const escuro = tema === 'dark'
  const rotuloTema = escuro ? 'Ativar tema claro' : 'Ativar tema escuro'

  function fecharComEsc(evento) {
    if (evento.key === 'Escape' && gavetaAberta) {
      setGavetaEm(null)
      botaoMenu.current?.focus()
    }
  }

  const links = (
    <>
      <NavLink to="/mural">Mural</NavLink>
      {user && TIPOS_COM_INSCRICOES.includes(user.tipo_conta) && (
        <NavLink to="/minhas-inscricoes">Minhas inscrições</NavLink>
      )}
      {user?.tipo_conta === 'organizador' && <NavLink to="/dashboard">Meus eventos</NavLink>}
      {user && <NavLink to="/meus-dados">Meus dados</NavLink>}
    </>
  )

  const conta = user ? (
    <>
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
  )

  return (
    <nav className="ff-nav" onKeyDown={fecharComEsc}>
      <div className="ff-nav-interno">
        <Link to="/" className="ff-wordmark">
          <span className="ff-simbolo">FF</span>
          Fight<em>Flow</em>
        </Link>

        {links}

        <button
          type="button"
          className="ff-btn-icone"
          onClick={alternarTema}
          aria-label={rotuloTema}
          title={rotuloTema}
        >
          {escuro ? '◑' : '◐'}
        </button>

        <button
          type="button"
          ref={botaoMenu}
          className="ff-btn-icone ff-nav-menu"
          aria-expanded={gavetaAberta}
          aria-controls="ff-gaveta"
          onClick={() => setGavetaEm(gavetaAberta ? null : pathname)}
        >
          {gavetaAberta ? 'Fechar' : 'Menu'}
        </button>

        {user && <span className="ff-nav-divisor" aria-hidden="true" />}
        {conta}
      </div>

      {gavetaAberta && (
        <div id="ff-gaveta" className="ff-gaveta" onClick={() => setGavetaEm(null)}>
          {links}
          {user && TIPOS_QUE_COMPETEM.includes(user.tipo_conta) && (
            <NavLink to={`/atletas/${user.id}`}>Meu perfil de atleta</NavLink>
          )}
          {user ? (
            <>
              <div className="ff-gaveta-conta">
                {user.name}
                <span>{ROTULO_CONTA[user.tipo_conta] ?? user.tipo_conta}</span>
              </div>
              <button type="button" onClick={sair}>
                Sair
              </button>
            </>
          ) : (
            <Link to="/login">Entrar</Link>
          )}
        </div>
      )}
    </nav>
  )
}

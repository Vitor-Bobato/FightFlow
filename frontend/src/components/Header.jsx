import { useEffect, useRef, useState } from 'react'
import { Link, NavLink, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { useTheme } from '../useTheme'
import { ROTULO_CONTA } from '../utils/formato'
import Logo from './Logo'

const TIPOS_COM_INSCRICOES = ['competidor', 'competidor_responsavel', 'responsavel']
const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']

export default function Header() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const { pathname } = useLocation()
  const [tema, alternarTema] = useTheme()
  // A gaveta guarda a rota em que foi aberta: mudar de tela já a fecha.
  const [gavetaEm, setGavetaEm] = useState(null)
  // Ao fechar, a gaveta fica na tela durante a animação de saída e só depois
  // sai do DOM.
  const [fechando, setFechando] = useState(false)
  const botaoMenu = useRef(null)
  const gavetaAberta = gavetaEm === pathname
  const gavetaVisivel = gavetaAberta && !fechando

  function concluirFechamento() {
    setGavetaEm(null)
    setFechando(false)
  }

  function abrirGaveta() {
    setFechando(false)
    setGavetaEm(pathname)
  }

  function fecharGaveta() {
    if (!gavetaAberta) return
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) concluirFechamento()
    else setFechando(true)
  }

  // Se a animação de saída não rodar (a janela alargou no meio, por exemplo),
  // a gaveta sai mesmo assim.
  useEffect(() => {
    if (!fechando) return undefined
    const temporizador = setTimeout(() => {
      setGavetaEm(null)
      setFechando(false)
    }, 400)
    return () => clearTimeout(temporizador)
  }, [fechando])

  async function sair() {
    await logout()
    navigate('/')
  }

  const escuro = tema === 'dark'
  const rotuloTema = escuro ? 'Ativar tema claro' : 'Ativar tema escuro'

  function fecharComEsc(evento) {
    if (evento.key === 'Escape' && gavetaAberta) {
      fecharGaveta()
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
        <Link to="/" className="ff-wordmark" aria-label="FightFlow, página inicial">
          <Logo />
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
          aria-expanded={gavetaVisivel}
          aria-controls="ff-gaveta"
          onClick={() => (gavetaVisivel ? fecharGaveta() : abrirGaveta())}
        >
          {gavetaVisivel ? 'Fechar' : 'Menu'}
        </button>

        {user && <span className="ff-nav-divisor" aria-hidden="true" />}
        {conta}
      </div>

      {gavetaAberta && (
        <div
          id="ff-gaveta"
          className={fechando ? 'ff-gaveta ff-gaveta--fechando' : 'ff-gaveta'}
          onClick={fecharGaveta}
          onAnimationEnd={(evento) => {
            if (fechando && evento.target === evento.currentTarget) concluirFechamento()
          }}
        >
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

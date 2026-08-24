import { Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'

export default function Home() {
  const { user, logout } = useAuth()

  if (user) {
    return (
      <div>
        <h1>FightFlow</h1>
        <p>Logado como {user.name} ({user.tipo_conta})</p>
        {user.tipo_conta === 'organizador' && (
          <p>
            <Link to="/dashboard">Meus eventos</Link>
          </p>
        )}
        <button onClick={logout}>Sair</button>
      </div>
    )
  }

  return (
    <div>
      <h1>FightFlow</h1>
      <p>
        <Link to="/login">Entrar</Link> ou <Link to="/cadastro">Cadastre-se</Link>
      </p>
    </div>
  )
}

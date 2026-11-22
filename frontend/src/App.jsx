import { Route, Routes } from 'react-router-dom'
import Header from './components/Header'
import Home from './pages/Home'
import Cadastro from './pages/Cadastro'
import Login from './pages/Login'
import RecuperarSenha from './pages/RecuperarSenha'
import RedefinirSenha from './pages/RedefinirSenha'
import Dashboard from './pages/Dashboard'
import CriarEvento from './pages/CriarEvento'
import EditarEvento from './pages/EditarEvento'
import Mural from './pages/Mural'
import EventoPublico from './pages/EventoPublico'
import MinhasInscricoes from './pages/MinhasInscricoes'
import Chaveamento from './pages/Chaveamento'
import PerfilAtleta from './pages/PerfilAtleta'
import MeusDados from './pages/MeusDados'

function App() {
  return (
    <>
      <Header />
      <main className="app-main">
        <Routes>
          <Route path="/" element={<Home />} />
          <Route path="/cadastro" element={<Cadastro />} />
          <Route path="/login" element={<Login />} />
          <Route path="/recuperar-senha" element={<RecuperarSenha />} />
          <Route path="/reset-password" element={<RedefinirSenha />} />
          <Route path="/dashboard" element={<Dashboard />} />
          <Route path="/eventos/novo" element={<CriarEvento />} />
          <Route path="/eventos/:id/editar" element={<EditarEvento />} />
          <Route path="/eventos/:id/chaveamento" element={<Chaveamento />} />
          <Route path="/mural" element={<Mural />} />
          <Route path="/eventos/:id" element={<EventoPublico />} />
          <Route path="/minhas-inscricoes" element={<MinhasInscricoes />} />
          <Route path="/atletas/:id" element={<PerfilAtleta />} />
          <Route path="/meus-dados" element={<MeusDados />} />
        </Routes>
      </main>
    </>
  )
}

export default App

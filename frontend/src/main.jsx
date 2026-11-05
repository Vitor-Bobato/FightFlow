import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { createBrowserRouter, RouterProvider } from 'react-router-dom'
import './fightflow-theme.css'
import './index.css'
import App from './App.jsx'
import { AuthProvider } from './context/AuthContext.jsx'

// Aplica o tema salvo antes da primeira pintura, para não piscar claro no escuro.
// Mesma chave que o hook useTheme usa.
if (localStorage.getItem('ff-tema') === 'dark') {
  document.documentElement.dataset.theme = 'dark'
}

// As rotas continuam declaradas no App. O roteador de dados existe para o
// aviso de alterações não salvas, que depende de useBlocker.
const router = createBrowserRouter([
  {
    path: '*',
    element: (
      <AuthProvider>
        <App />
      </AuthProvider>
    ),
  },
])

createRoot(document.getElementById('root')).render(
  <StrictMode>
    <RouterProvider router={router} />
  </StrictMode>,
)

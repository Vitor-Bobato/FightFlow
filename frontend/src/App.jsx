import { useEffect, useState } from 'react'

function App() {
  const [status, setStatus] = useState('carregando...')

  useEffect(() => {
    fetch('http://localhost:8000/api/test')
      .then((res) => res.json())
      .then((data) => setStatus(data.message))
      .catch((err) => setStatus('erro: ' + err.message))
  }, [])

  return (
    <div>
      <h1>FightFlow</h1>
      <p>Status do backend: {status}</p>
    </div>
  )
}

export default App
import { useEffect, useState } from 'react'

export function useTheme() {
  const [tema, setTema] = useState(() => localStorage.getItem('ff-tema') || 'light')

  useEffect(() => {
    document.documentElement.dataset.theme = tema === 'dark' ? 'dark' : ''
    localStorage.setItem('ff-tema', tema)
  }, [tema])

  return [tema, () => setTema(t => (t === 'dark' ? 'light' : 'dark'))]
}

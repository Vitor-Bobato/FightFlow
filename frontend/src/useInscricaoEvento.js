import { useEffect, useState } from 'react'
import { useAuth } from './context/useAuth'
import { api } from './services/api'

const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']
const TIPOS_COM_ATLETAS = ['responsavel', 'competidor_responsavel']

/**
 * Estado da inscrição em um evento, compartilhado pelo mural e pelo detalhe
 * público: quem pode se inscrever, o evento aberto no modal e o aviso de
 * resultado.
 */
export function useInscricaoEvento() {
  const { user, token } = useAuth()
  const [atletasVinculados, setAtletasVinculados] = useState([])
  const [eventoInscricao, setEventoInscricao] = useState(null)
  const [toast, setToast] = useState(null)

  const compete = Boolean(user) && TIPOS_QUE_COMPETEM.includes(user.tipo_conta)
  const gerenciaAtletas = Boolean(user) && TIPOS_COM_ATLETAS.includes(user.tipo_conta)
  const podeInscrever = compete || (gerenciaAtletas && atletasVinculados.length > 0)

  useEffect(() => {
    if (token && TIPOS_COM_ATLETAS.includes(user?.tipo_conta)) {
      api.atletasVinculados(token).then(setAtletasVinculados).catch(() => setAtletasVinculados([]))
    }
  }, [token, user?.tipo_conta])

  useEffect(() => {
    if (!toast) return
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  function aoConcluirInscricao(inscricao) {
    setEventoInscricao(null)
    setToast({
      tipo: 'sucesso',
      texto:
        inscricao.status === 'confirmada'
          ? 'Inscrição confirmada!'
          : 'Inscrição registrada. Aguardando o organizador confirmar o pagamento.',
    })
  }

  return {
    atletasVinculados,
    aoConcluirInscricao,
    compete,
    eventoInscricao,
    gerenciaAtletas,
    podeInscrever,
    setEventoInscricao,
    toast,
  }
}

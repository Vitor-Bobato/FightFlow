import { useNavigate } from 'react-router-dom'

/**
 * Botão de voltar padrão do sistema. Volta uma entrada no histórico, ou seja,
 * para a tela de onde a pessoa veio, e não para uma rota fixa.
 *
 * Quando a tela foi aberta direto pela URL (link compartilhado, aba nova,
 * F5 na primeira página da sessão) não existe entrada anterior, e aí ele cai
 * no destino de `para`, que cada página informa como o lugar mais provável.
 */
export default function BotaoVoltar({ para = '/', rotulo = 'Voltar', className = '' }) {
  const navigate = useNavigate()

  function voltar() {
    // O React Router numera as entradas do histórico em history.state.idx.
    // idx 0 (ou ausente) é a primeira entrada da sessão: não há para onde voltar.
    const indice = window.history.state?.idx ?? 0
    if (indice > 0) navigate(-1)
    else navigate(para, { replace: true })
  }

  return (
    <button type="button" className={`ff-voltar ${className}`.trim()} onClick={voltar}>
      <span className="ff-voltar-seta" aria-hidden="true">←</span>
      {rotulo}
    </button>
  )
}

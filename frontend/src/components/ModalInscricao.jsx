import { useMemo, useState } from 'react'
import { api } from '../services/api'

const TERMO_APTIDAO =
  'Declaro estar em plenas condições físicas e de saúde para competir neste evento de esportes de combate, ' +
  'assumindo os riscos inerentes à prática. Declaro que as informações fornecidas são verdadeiras e que ' +
  'competirei na categoria de peso escolhida, comprometendo-me a bater o peso na pesagem oficial.'

const TIPOS_QUE_COMPETEM = ['competidor', 'competidor_responsavel']

export default function ModalInscricao({ evento, user, token, atletasVinculados = [], onFechar, onSucesso }) {
  const opcoesAtleta = useMemo(() => {
    const lista = []
    if (TIPOS_QUE_COMPETEM.includes(user.tipo_conta)) {
      lista.push({ id: user.id, nome: 'Eu mesmo', sexo: user.sexo })
    }
    for (const atleta of atletasVinculados) {
      lista.push({ id: atleta.id, nome: atleta.name, sexo: atleta.sexo })
    }
    return lista
  }, [atletasVinculados, user])

  const [atletaId, setAtletaId] = useState(() => String(opcoesAtleta[0]?.id ?? ''))
  const [modalidadeId, setModalidadeId] = useState('')
  const [categoriaId, setCategoriaId] = useState('')
  const [academia, setAcademia] = useState('')
  const [aceite, setAceite] = useState(false)
  const [enviando, setEnviando] = useState(false)
  const [erros, setErros] = useState({})
  const [erroGeral, setErroGeral] = useState('')

  const atletaEscolhido = opcoesAtleta.find((opcao) => String(opcao.id) === atletaId)
  const categorias = useMemo(
    () => (evento.categorias_peso || []).filter((categoria) => categoria.sexo === atletaEscolhido?.sexo),
    [evento.categorias_peso, atletaEscolhido],
  )
  const taxa = Number(evento.taxa_inscricao) || 0
  const mostrarSeletorAtleta = opcoesAtleta.length > 1
  const soEuMesmo = opcoesAtleta.length === 1 && opcoesAtleta[0].id === user.id

  function trocarAtleta(valor) {
    setAtletaId(valor)
    setCategoriaId('')
  }

  async function enviar(event) {
    event.preventDefault()
    setErros({})
    setErroGeral('')
    setEnviando(true)

    try {
      const inscricao = await api.criarInscricao(
        evento.id,
        {
          atleta_id: Number(atletaId),
          modalidade_id: Number(modalidadeId),
          categoria_peso_id: Number(categoriaId),
          aceite_termo_aptidao: aceite,
          academia_declarada: academia.trim() || null,
        },
        token,
      )
      onSucesso(inscricao)
    } catch (erro) {
      if (erro.status === 422 && erro.errors) {
        setErros(erro.errors)
        setErroGeral(erro.errors.evento?.[0] || erro.errors.atleta_id?.[0] || '')
      } else {
        setErroGeral(erro.message)
      }
    } finally {
      setEnviando(false)
    }
  }

  const erroDe = (campo) => erros[campo]?.[0]

  return (
    <div className="overlay-modal">
      <div className="modal-form">
        <h2>Inscrição: {evento.nome}</h2>

        {erroGeral && <div className="form-error">{erroGeral}</div>}

        {opcoesAtleta.length === 0 ? (
          <>
            <p>Você não tem atletas vinculados para inscrever neste evento.</p>
            <div className="acoes-modal">
              <button type="button" onClick={onFechar}>Fechar</button>
            </div>
          </>
        ) : (
          <form onSubmit={enviar}>
            {mostrarSeletorAtleta && (
              <div className="form-field">
                <label htmlFor="ins-atleta">Quem vai competir</label>
                <select
                  id="ins-atleta"
                  value={atletaId}
                  onChange={(e) => trocarAtleta(e.target.value)}
                  required
                >
                  {opcoesAtleta.map((opcao) => (
                    <option key={opcao.id} value={opcao.id}>{opcao.nome}</option>
                  ))}
                </select>
              </div>
            )}

            {!mostrarSeletorAtleta && !soEuMesmo && (
              <p>Inscrevendo: <strong>{opcoesAtleta[0].nome}</strong></p>
            )}

            <div className="form-field">
              <label htmlFor="ins-modalidade">Modalidade</label>
              <select
                id="ins-modalidade"
                value={modalidadeId}
                onChange={(e) => setModalidadeId(e.target.value)}
                required
              >
                <option value="" disabled>Selecione</option>
                {evento.modalidades.map((modalidade) => (
                  <option key={modalidade.id} value={modalidade.id}>{modalidade.nome}</option>
                ))}
              </select>
              {erroDe('modalidade_id') && <span className="field-error">{erroDe('modalidade_id')}</span>}
            </div>

            <div className="form-field">
              <label htmlFor="ins-categoria">Categoria de peso</label>
              {categorias.length === 0 ? (
                <span className="field-error">
                  Este evento não tem categoria de peso para o perfil selecionado.
                </span>
              ) : (
                <select
                  id="ins-categoria"
                  value={categoriaId}
                  onChange={(e) => setCategoriaId(e.target.value)}
                  required
                >
                  <option value="" disabled>Selecione</option>
                  {categorias.map((categoria) => (
                    <option key={categoria.id} value={categoria.id}>
                      {categoria.nome}
                      {categoria.peso_maximo_kg ? ` (até ${categoria.peso_maximo_kg} kg)` : ''}
                    </option>
                  ))}
                </select>
              )}
              {erroDe('categoria_peso_id') && (
                <span className="field-error">{erroDe('categoria_peso_id')}</span>
              )}
            </div>

            <div className="form-field">
              <label htmlFor="ins-academia">Academia (opcional)</label>
              <input
                id="ins-academia"
                type="text"
                maxLength={120}
                value={academia}
                onChange={(e) => setAcademia(e.target.value)}
              />
            </div>

            <div className="termo-aptidao">
              <p>{TERMO_APTIDAO}</p>
              <label>
                <input
                  type="checkbox"
                  checked={aceite}
                  onChange={(e) => setAceite(e.target.checked)}
                />
                Li e aceito o termo de aptidão
              </label>
              {erroDe('aceite_termo_aptidao') && (
                <span className="field-error">{erroDe('aceite_termo_aptidao')}</span>
              )}
            </div>

            {taxa > 0 && (
              <p className="aviso-taxa">
                Este evento cobra taxa de R$ {taxa.toFixed(2)}. A inscrição fica pendente até o
                organizador confirmar o pagamento.
              </p>
            )}

            <div className="acoes-modal">
              <button type="button" onClick={onFechar} disabled={enviando}>Cancelar</button>
              <button
                type="submit"
                className="botao-confirmar"
                disabled={enviando || !aceite || categorias.length === 0}
              >
                {enviando ? 'Enviando...' : 'Confirmar inscrição'}
              </button>
            </div>
          </form>
        )}
      </div>
    </div>
  )
}

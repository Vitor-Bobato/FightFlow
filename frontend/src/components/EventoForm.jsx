import { useEffect, useRef, useState } from 'react'
import { useBlocker } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import { inputLocalParaIso } from '../utils/datas'
import ModalSairSemSalvar from './ModalSairSemSalvar'
import '../styles/blocos.css'
import '../styles/evento-form.css'

const CAMPOS_INICIAIS = {
  nome: '',
  descricao: '',
  local: '',
  data_inicio: '',
  inscricoes_inicio: '',
  inscricoes_fim: '',
  limite_vagas: '',
  taxa_inscricao: '',
  status: 'rascunho',
  telefone_evento: '',
  email_evento: '',
  redes_sociais_evento: '',
  modalidade_ids: [],
  categoria_peso_ids: [],
}

const SEXOS = [
  { valor: 'masculino', rotulo: 'Masculino' },
  { valor: 'feminino', rotulo: 'Feminino' },
]

function faixaPeso(categoria) {
  if (!categoria.peso_maximo_kg) return null
  const fmt = (valor) => String(valor).replace('.', ',')
  const min = Number(categoria.peso_minimo_kg)
  const max = fmt(categoria.peso_maximo_kg)
  return min ? `${fmt(categoria.peso_minimo_kg)}–${max} kg` : `até ${max} kg`
}

export default function EventoForm({ valoresIniciais, onSubmit, enviando, erroGeral, erros = {}, textoBotao }) {
  const { token } = useAuth()
  const [campos, setCampos] = useState(() => ({ ...CAMPOS_INICIAIS, ...valoresIniciais }))
  const [camposOriginais] = useState(campos)
  const [modalidades, setModalidades] = useState([])
  const [categoriasPeso, setCategoriasPeso] = useState([])
  const formulario = useRef(null)

  // Durante o envio o bloqueio cai: é o próprio salvar que leva para outra tela.
  const alterado = JSON.stringify(campos) !== JSON.stringify(camposOriginais)
  const bloqueio = useBlocker(alterado && !enviando)

  useEffect(() => {
    if (!alterado) return undefined
    const avisar = (evento) => evento.preventDefault()
    window.addEventListener('beforeunload', avisar)
    return () => window.removeEventListener('beforeunload', avisar)
  }, [alterado])

  useEffect(() => {
    api.listarModalidades(token).then(setModalidades).catch(() => setModalidades([]))
    api.listarCategoriasPeso(token).then(setCategoriasPeso).catch(() => setCategoriasPeso([]))
  }, [token])

  function atualizarCampo(nome, valor) {
    setCampos((prev) => ({ ...prev, [nome]: valor }))
  }

  function alternarNaLista(nomeCampo, id) {
    setCampos((prev) => {
      const lista = prev[nomeCampo]
      const jaTem = lista.includes(id)
      return {
        ...prev,
        [nomeCampo]: jaTem ? lista.filter((item) => item !== id) : [...lista, id],
      }
    })
  }

  function erroDoCampo(nome) {
    return erros[nome]?.[0]
  }

  function classeCampo(nome) {
    return erroDoCampo(nome) ? 'ff-field ff-field--erro' : 'ff-field'
  }

  function enviarFormulario(event) {
    event.preventDefault()
    const payload = {
      ...campos,
      inscricoes_inicio: inputLocalParaIso(campos.inscricoes_inicio),
      inscricoes_fim: inputLocalParaIso(campos.inscricoes_fim),
      limite_vagas: campos.limite_vagas === '' ? null : Number(campos.limite_vagas),
      taxa_inscricao: campos.taxa_inscricao === '' ? null : Number(campos.taxa_inscricao),
    }

    onSubmit(payload)
  }

  function salvarAoSair() {
    bloqueio.reset()
    formulario.current.requestSubmit()
  }

  return (
    <form className="form-blocos" ref={formulario} onSubmit={enviarFormulario}>
      {erroGeral && <div className="evf-erro-geral">{erroGeral}</div>}

      <section className="bloco">
        <h2 className="bloco-titulo">
          <span className="bloco-num ff-num">1</span>
          O evento
        </h2>

        <div className={classeCampo('nome')}>
          <label htmlFor="nome">Nome do evento</label>
          <input
            id="nome"
            type="text"
            value={campos.nome}
            onChange={(e) => atualizarCampo('nome', e.target.value)}
            required
          />
          {erroDoCampo('nome') && <span className="ff-erro">{erroDoCampo('nome')}</span>}
        </div>

        <div className={classeCampo('descricao')}>
          <label htmlFor="descricao">Descrição (opcional)</label>
          <input
            id="descricao"
            type="text"
            value={campos.descricao || ''}
            onChange={(e) => atualizarCampo('descricao', e.target.value)}
          />
          {erroDoCampo('descricao') && <span className="ff-erro">{erroDoCampo('descricao')}</span>}
        </div>

        <div className={classeCampo('local')}>
          <label htmlFor="local">Local</label>
          <input
            id="local"
            type="text"
            value={campos.local}
            onChange={(e) => atualizarCampo('local', e.target.value)}
            required
          />
          {erroDoCampo('local') && <span className="ff-erro">{erroDoCampo('local')}</span>}
        </div>

        <div className="evf-linha">
          <div className={classeCampo('data_inicio')}>
            <label htmlFor="data_inicio">Data do evento</label>
            <input
              id="data_inicio"
              type="date"
              value={campos.data_inicio}
              onChange={(e) => atualizarCampo('data_inicio', e.target.value)}
              required
            />
            {erroDoCampo('data_inicio') && (
              <span className="ff-erro">{erroDoCampo('data_inicio')}</span>
            )}
          </div>

          <div className={classeCampo('status')}>
            <label htmlFor="status">Status</label>
            <select
              id="status"
              value={campos.status}
              onChange={(e) => atualizarCampo('status', e.target.value)}
            >
              <option value="rascunho">Rascunho</option>
              <option value="publicado">Publicado</option>
              <option value="cancelado">Cancelado</option>
            </select>
            <span className="ff-ajuda">Rascunho não aparece no mural público.</span>
            {erroDoCampo('status') && <span className="ff-erro">{erroDoCampo('status')}</span>}
          </div>
        </div>
      </section>

      <section className="bloco">
        <h2 className="bloco-titulo">
          <span className="bloco-num ff-num">2</span>
          Inscrições
        </h2>

        <div className="evf-linha">
          <div className={classeCampo('inscricoes_inicio')}>
            <label htmlFor="inscricoes_inicio">Início das inscrições</label>
            <input
              id="inscricoes_inicio"
              type="datetime-local"
              value={campos.inscricoes_inicio}
              onChange={(e) => atualizarCampo('inscricoes_inicio', e.target.value)}
              required
            />
            <span className="ff-ajuda">Horário de Brasília.</span>
            {erroDoCampo('inscricoes_inicio') && (
              <span className="ff-erro">{erroDoCampo('inscricoes_inicio')}</span>
            )}
          </div>

          <div className={classeCampo('inscricoes_fim')}>
            <label htmlFor="inscricoes_fim">Fim das inscrições</label>
            <input
              id="inscricoes_fim"
              type="datetime-local"
              value={campos.inscricoes_fim}
              onChange={(e) => atualizarCampo('inscricoes_fim', e.target.value)}
              required
            />
            <span className="ff-ajuda">Horário de Brasília.</span>
            {erroDoCampo('inscricoes_fim') && (
              <span className="ff-erro">{erroDoCampo('inscricoes_fim')}</span>
            )}
          </div>
        </div>

        <div className="evf-linha">
          <div className={classeCampo('limite_vagas')}>
            <label htmlFor="limite_vagas">Limite de vagas (opcional)</label>
            <input
              id="limite_vagas"
              type="number"
              min="1"
              value={campos.limite_vagas}
              onChange={(e) => atualizarCampo('limite_vagas', e.target.value)}
            />
            <span className="ff-ajuda">Conta só inscrições confirmadas. Vazio = sem limite.</span>
            {erroDoCampo('limite_vagas') && (
              <span className="ff-erro">{erroDoCampo('limite_vagas')}</span>
            )}
          </div>

          <div className={classeCampo('taxa_inscricao')}>
            <label htmlFor="taxa_inscricao">Taxa de inscrição em R$ (opcional)</label>
            <input
              id="taxa_inscricao"
              type="number"
              min="0"
              step="0.01"
              value={campos.taxa_inscricao}
              onChange={(e) => atualizarCampo('taxa_inscricao', e.target.value)}
            />
            <span className="ff-ajuda">Vazio ou zero = evento gratuito, inscrição já nasce confirmada.</span>
            {erroDoCampo('taxa_inscricao') && (
              <span className="ff-erro">{erroDoCampo('taxa_inscricao')}</span>
            )}
          </div>
        </div>
      </section>

      <section className="bloco">
        <h2 className="bloco-titulo">
          <span className="bloco-num ff-num">3</span>
          Modalidades e categorias
        </h2>

        <div className={classeCampo('modalidade_ids')}>
          <label>Modalidades aceitas</label>
          <div className="evf-chips">
            {modalidades.map((modalidade) => (
              <button
                key={modalidade.id}
                type="button"
                className="evf-chip"
                aria-pressed={campos.modalidade_ids.includes(modalidade.id)}
                onClick={() => alternarNaLista('modalidade_ids', modalidade.id)}
              >
                {modalidade.nome}
              </button>
            ))}
          </div>
          {erroDoCampo('modalidade_ids') && (
            <span className="ff-erro">{erroDoCampo('modalidade_ids')}</span>
          )}
        </div>

        <div className={classeCampo('categoria_peso_ids')}>
          <label>Categorias de peso aceitas (opcional)</label>
          <span className="ff-ajuda">Agrupadas por sexo. Marque as que o evento vai aceitar.</span>
          {SEXOS.map(({ valor, rotulo }) => {
            const doSexo = categoriasPeso.filter((categoria) => categoria.sexo === valor)
            if (doSexo.length === 0) return null
            return (
              <div className="evf-grupo" key={valor}>
                <span className="ff-kicker">{rotulo}</span>
                <div className="evf-chips">
                  {doSexo.map((categoria) => {
                    const faixa = faixaPeso(categoria)
                    return (
                      <button
                        key={categoria.id}
                        type="button"
                        className="evf-chip"
                        aria-pressed={campos.categoria_peso_ids.includes(categoria.id)}
                        onClick={() => alternarNaLista('categoria_peso_ids', categoria.id)}
                      >
                        {categoria.nome}
                        {faixa ? ` · ${faixa}` : ''}
                      </button>
                    )
                  })}
                </div>
              </div>
            )
          })}
          {erroDoCampo('categoria_peso_ids') && (
            <span className="ff-erro">{erroDoCampo('categoria_peso_ids')}</span>
          )}
        </div>
      </section>

      <section className="bloco">
        <h2 className="bloco-titulo">
          <span className="bloco-num ff-num">4</span>
          Contato
        </h2>

        <div className={classeCampo('telefone_evento')}>
          <label htmlFor="telefone_evento">Telefone de contato do evento</label>
          <input
            id="telefone_evento"
            type="text"
            placeholder="(42) 99999-0000"
            value={campos.telefone_evento}
            onChange={(e) => atualizarCampo('telefone_evento', e.target.value)}
            required
          />
          <span className="ff-ajuda">Aparece no cartão do mural. É o contato do evento, não o seu.</span>
          {erroDoCampo('telefone_evento') && (
            <span className="ff-erro">{erroDoCampo('telefone_evento')}</span>
          )}
        </div>

        <div className={classeCampo('email_evento')}>
          <label htmlFor="email_evento">E-mail de contato do evento (opcional)</label>
          <input
            id="email_evento"
            type="email"
            value={campos.email_evento || ''}
            onChange={(e) => atualizarCampo('email_evento', e.target.value)}
          />
          {erroDoCampo('email_evento') && (
            <span className="ff-erro">{erroDoCampo('email_evento')}</span>
          )}
        </div>

        <div className={classeCampo('redes_sociais_evento')}>
          <label htmlFor="redes_sociais_evento">Rede social do evento (opcional)</label>
          <input
            id="redes_sociais_evento"
            type="text"
            placeholder="https://instagram.com/seu-evento"
            value={campos.redes_sociais_evento || ''}
            onChange={(e) => atualizarCampo('redes_sociais_evento', e.target.value)}
          />
          {erroDoCampo('redes_sociais_evento') && (
            <span className="ff-erro">{erroDoCampo('redes_sociais_evento')}</span>
          )}
        </div>
      </section>

      <div className="evf-acoes">
        <button type="submit" className="ff-btn ff-btn--primario" disabled={enviando}>
          {enviando ? 'Salvando...' : textoBotao}
        </button>
      </div>

      {bloqueio.state === 'blocked' && (
        <ModalSairSemSalvar
          textoSalvar={textoBotao}
          onContinuar={bloqueio.reset}
          onDescartar={bloqueio.proceed}
          onSalvar={salvarAoSair}
        />
      )}
    </form>
  )
}

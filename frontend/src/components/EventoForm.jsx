import { useEffect, useState } from 'react'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import '../styles/forms.css'
import '../styles/eventos.css'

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

export default function EventoForm({ valoresIniciais, onSubmit, enviando, erroGeral, erros = {}, textoBotao }) {
  const { token } = useAuth()
  const [campos, setCampos] = useState(() => ({ ...CAMPOS_INICIAIS, ...valoresIniciais }))
  const [modalidades, setModalidades] = useState([])
  const [categoriasPeso, setCategoriasPeso] = useState([])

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

  function enviarFormulario(event) {
    event.preventDefault()

    const payload = {
      ...campos,
      limite_vagas: campos.limite_vagas === '' ? null : Number(campos.limite_vagas),
      taxa_inscricao: campos.taxa_inscricao === '' ? null : Number(campos.taxa_inscricao),
    }

    onSubmit(payload)
  }

  return (
    <form onSubmit={enviarFormulario} className="form-container" style={{ maxWidth: 640 }}>
      {erroGeral && <div className="form-error">{erroGeral}</div>}

      <div className="form-field">
        <label htmlFor="nome">Nome do evento</label>
        <input
          id="nome"
          type="text"
          value={campos.nome}
          onChange={(e) => atualizarCampo('nome', e.target.value)}
          required
        />
        {erroDoCampo('nome') && <span className="field-error">{erroDoCampo('nome')}</span>}
      </div>

      <div className="form-field">
        <label htmlFor="descricao">Descrição (opcional)</label>
        <input
          id="descricao"
          type="text"
          value={campos.descricao || ''}
          onChange={(e) => atualizarCampo('descricao', e.target.value)}
        />
        {erroDoCampo('descricao') && <span className="field-error">{erroDoCampo('descricao')}</span>}
      </div>

      <div className="form-field">
        <label htmlFor="local">Local</label>
        <input
          id="local"
          type="text"
          value={campos.local}
          onChange={(e) => atualizarCampo('local', e.target.value)}
          required
        />
        {erroDoCampo('local') && <span className="field-error">{erroDoCampo('local')}</span>}
      </div>

      <div className="form-field">
        <label htmlFor="data_inicio">Data do evento</label>
        <input
          id="data_inicio"
          type="date"
          value={campos.data_inicio}
          onChange={(e) => atualizarCampo('data_inicio', e.target.value)}
          required
        />
        {erroDoCampo('data_inicio') && <span className="field-error">{erroDoCampo('data_inicio')}</span>}
      </div>

      <div className="form-field">
        <label htmlFor="inscricoes_inicio">Início das inscrições</label>
        <input
          id="inscricoes_inicio"
          type="datetime-local"
          value={campos.inscricoes_inicio}
          onChange={(e) => atualizarCampo('inscricoes_inicio', e.target.value)}
          required
        />
        {erroDoCampo('inscricoes_inicio') && (
          <span className="field-error">{erroDoCampo('inscricoes_inicio')}</span>
        )}
      </div>

      <div className="form-field">
        <label htmlFor="inscricoes_fim">Fim das inscrições</label>
        <input
          id="inscricoes_fim"
          type="datetime-local"
          value={campos.inscricoes_fim}
          onChange={(e) => atualizarCampo('inscricoes_fim', e.target.value)}
          required
        />
        {erroDoCampo('inscricoes_fim') && <span className="field-error">{erroDoCampo('inscricoes_fim')}</span>}
      </div>

      <div className="form-field">
        <label htmlFor="limite_vagas">Limite de vagas (opcional)</label>
        <input
          id="limite_vagas"
          type="number"
          min="1"
          value={campos.limite_vagas}
          onChange={(e) => atualizarCampo('limite_vagas', e.target.value)}
        />
        {erroDoCampo('limite_vagas') && <span className="field-error">{erroDoCampo('limite_vagas')}</span>}
      </div>

      <div className="form-field">
        <label htmlFor="taxa_inscricao">Taxa de inscrição em R$ (opcional)</label>
        <input
          id="taxa_inscricao"
          type="number"
          min="0"
          step="0.01"
          value={campos.taxa_inscricao}
          onChange={(e) => atualizarCampo('taxa_inscricao', e.target.value)}
        />
        {erroDoCampo('taxa_inscricao') && <span className="field-error">{erroDoCampo('taxa_inscricao')}</span>}
      </div>

      <div className="form-field">
        <label htmlFor="status">Status</label>
        <select id="status" value={campos.status} onChange={(e) => atualizarCampo('status', e.target.value)}>
          <option value="rascunho">Rascunho</option>
          <option value="publicado">Publicado</option>
          <option value="cancelado">Cancelado</option>
        </select>
        {erroDoCampo('status') && <span className="field-error">{erroDoCampo('status')}</span>}
      </div>

      <div className="form-field">
        <label htmlFor="telefone_evento">Telefone de contato do evento</label>
        <input
          id="telefone_evento"
          type="text"
          placeholder="(42) 99999-0000"
          value={campos.telefone_evento}
          onChange={(e) => atualizarCampo('telefone_evento', e.target.value)}
          required
        />
        {erroDoCampo('telefone_evento') && (
          <span className="field-error">{erroDoCampo('telefone_evento')}</span>
        )}
      </div>

      <div className="form-field">
        <label htmlFor="email_evento">E-mail de contato do evento (opcional)</label>
        <input
          id="email_evento"
          type="email"
          value={campos.email_evento || ''}
          onChange={(e) => atualizarCampo('email_evento', e.target.value)}
        />
        {erroDoCampo('email_evento') && <span className="field-error">{erroDoCampo('email_evento')}</span>}
      </div>

      <div className="form-field">
        <label htmlFor="redes_sociais_evento">Rede social do evento (opcional)</label>
        <input
          id="redes_sociais_evento"
          type="text"
          placeholder="https://instagram.com/seu-evento"
          value={campos.redes_sociais_evento || ''}
          onChange={(e) => atualizarCampo('redes_sociais_evento', e.target.value)}
        />
        {erroDoCampo('redes_sociais_evento') && (
          <span className="field-error">{erroDoCampo('redes_sociais_evento')}</span>
        )}
      </div>

      <div className="form-field">
        <label>Modalidades aceitas</label>
        <div className="grupo-checkboxes">
          {modalidades.map((modalidade) => (
            <label key={modalidade.id}>
              <input
                type="checkbox"
                checked={campos.modalidade_ids.includes(modalidade.id)}
                onChange={() => alternarNaLista('modalidade_ids', modalidade.id)}
              />
              {modalidade.nome}
            </label>
          ))}
        </div>
        {erroDoCampo('modalidade_ids') && <span className="field-error">{erroDoCampo('modalidade_ids')}</span>}
      </div>

      <div className="form-field">
        <label>Categorias de peso aceitas (opcional)</label>
        <div className="grupo-checkboxes">
          {categoriasPeso.map((categoria) => (
            <label key={categoria.id}>
              <input
                type="checkbox"
                checked={campos.categoria_peso_ids.includes(categoria.id)}
                onChange={() => alternarNaLista('categoria_peso_ids', categoria.id)}
              />
              {categoria.nome} ({categoria.sexo})
            </label>
          ))}
        </div>
      </div>

      <button type="submit" disabled={enviando}>
        {enviando ? 'Salvando...' : textoBotao}
      </button>
    </form>
  )
}

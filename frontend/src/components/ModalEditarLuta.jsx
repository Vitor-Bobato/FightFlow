import { useState } from 'react'
import { api } from '../services/api'

/**
 * Edição completa de uma luta já estabelecida. Resolve o imprevisto de véspera
 * — lesão, desistência, atleta de última hora — sem obrigar a refazer o
 * pareamento inteiro. Só aparece com o chaveamento destravado.
 *
 * O aviso sobre a origem não é detalhe: a luta editada deixa de ser saída do
 * algoritmo e passa a valer como decisão manual, o que também é o que a protege
 * de um refazer posterior.
 */
export default function ModalEditarLuta({
  luta,
  opcoes,
  modalidades,
  categorias,
  token,
  onVoltar,
  onSalva,
}) {
  const [inscA, setInscA] = useState(String(luta.atleta_a?.inscricao_id ?? ''))
  const [inscB, setInscB] = useState(String(luta.atleta_b?.inscricao_id ?? ''))
  const [modalidade, setModalidade] = useState(String(luta.modalidade?.id ?? ''))
  const [categoria, setCategoria] = useState(String(luta.categoria_peso?.id ?? ''))
  const [salvando, setSalvando] = useState(false)
  const [erros, setErros] = useState({})

  // O recorte por sexo é do backend; aqui a lista só evita oferecer o par
  // impossível antes de o organizador enviar.
  const sexoA = opcoes.find((o) => String(o.id) === inscA)?.sexo
  const opcoesB = sexoA ? opcoes.filter((o) => o.sexo === sexoA) : opcoes

  const erro = (campo) => erros[campo]?.[0]

  async function salvar(event) {
    event.preventDefault()
    setErros({})
    setSalvando(true)
    try {
      await api.editarLuta(
        luta.id,
        {
          inscricao_a_id: Number(inscA),
          inscricao_b_id: Number(inscB),
          modalidade_id: Number(modalidade),
          categoria_peso_id: categoria === '' ? null : Number(categoria),
        },
        token,
      )
      onSalva()
    } catch (e) {
      if (e.status === 422 && e.errors) setErros(e.errors)
      else setErros({ luta: [e.message] })
    } finally {
      setSalvando(false)
    }
  }

  return (
    <div className="ff-backdrop">
      <form
        className="ff-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="chav-editar-titulo"
        onSubmit={salvar}
      >
        <h2 id="chav-editar-titulo">Editar luta</h2>
        <p>
          Trocar quem luta, a modalidade ou a categoria. A luta passa a valer como{' '}
          <strong>decisão sua</strong>, e não mais como pareamento do algoritmo, então deixa de
          mostrar a diferença de cartel e <strong>sobrevive a um refazer</strong>.
        </p>

        <div className="ff-field">
          <label htmlFor="chav-edit-a">Atleta A</label>
          <select id="chav-edit-a" value={inscA} onChange={(e) => setInscA(e.target.value)} required>
            <option value="">Selecione</option>
            {opcoes.map((o) => (
              <option key={o.id} value={o.id}>
                {o.rotulo}
              </option>
            ))}
          </select>
          {erro('inscricao_a_id') && <span className="ff-erro">{erro('inscricao_a_id')}</span>}
        </div>

        <div className="ff-field">
          <label htmlFor="chav-edit-b">Atleta B</label>
          <select id="chav-edit-b" value={inscB} onChange={(e) => setInscB(e.target.value)} required>
            <option value="">Selecione</option>
            {opcoesB.map((o) => (
              <option key={o.id} value={o.id}>
                {o.rotulo}
              </option>
            ))}
          </select>
          {erro('inscricao_b_id') && <span className="ff-erro">{erro('inscricao_b_id')}</span>}
        </div>

        <div className="ff-field">
          <label htmlFor="chav-edit-modalidade">Modalidade</label>
          <select
            id="chav-edit-modalidade"
            value={modalidade}
            onChange={(e) => setModalidade(e.target.value)}
            required
          >
            <option value="">Selecione</option>
            {modalidades.map((m) => (
              <option key={m.id} value={m.id}>
                {m.nome}
              </option>
            ))}
          </select>
          {erro('modalidade_id') && <span className="ff-erro">{erro('modalidade_id')}</span>}
        </div>

        <div className="ff-field">
          <label htmlFor="chav-edit-categoria">Categoria de peso</label>
          <select
            id="chav-edit-categoria"
            value={categoria}
            onChange={(e) => setCategoria(e.target.value)}
          >
            <option value="">Sem categoria</option>
            {categorias.map((c) => (
              <option key={c.id} value={c.id}>
                {c.nome}
              </option>
            ))}
          </select>
          <span className="ff-ajuda">
            Sem categoria é o normal numa luta montada à mão, que ignora o recorte de peso.
          </span>
          {erro('categoria_peso_id') && <span className="ff-erro">{erro('categoria_peso_id')}</span>}
        </div>

        {erro('inscricoes') && <div className="ff-erro">{erro('inscricoes')}</div>}
        {erro('luta') && <div className="ff-erro">{erro('luta')}</div>}

        <div className="ff-modal-acoes">
          <button
            type="button"
            className="ff-btn ff-btn--secundario"
            onClick={onVoltar}
            disabled={salvando}
          >
            Voltar
          </button>
          <button type="submit" className="ff-btn ff-btn--primario" disabled={salvando}>
            {salvando ? 'Salvando...' : 'Salvar luta'}
          </button>
        </div>
      </form>
    </div>
  )
}

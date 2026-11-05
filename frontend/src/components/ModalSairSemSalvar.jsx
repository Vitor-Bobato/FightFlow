import '../styles/evento-organizador.css'

export default function ModalSairSemSalvar({ textoSalvar, onContinuar, onDescartar, onSalvar }) {
  return (
    <div className="ff-backdrop">
      <div className="ff-modal ff-modal--largo" role="dialog" aria-modal="true" aria-labelledby="sair-sem-salvar-titulo">
        <h2 id="sair-sem-salvar-titulo">Alterações não salvas</h2>
        <p className="evo-modal-texto">
          Você mexeu neste evento e ainda não salvou. Se sair agora, o que foi alterado se perde.
        </p>
        <div className="ff-modal-acoes evo-modal-acoes-tres">
          <button type="button" className="ff-btn ff-btn--secundario" onClick={onContinuar}>
            Continuar editando
          </button>
          <button type="button" className="ff-btn ff-btn--perigo" onClick={onDescartar}>
            Descartar
          </button>
          <button type="button" className="ff-btn ff-btn--primario" onClick={onSalvar}>
            {textoSalvar}
          </button>
        </div>
      </div>
    </div>
  )
}

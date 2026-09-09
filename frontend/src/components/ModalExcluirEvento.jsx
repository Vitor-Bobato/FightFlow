import '../styles/evento-organizador.css'

export default function ModalExcluirEvento({ evento, excluindo, onVoltar, onConfirmar }) {
  return (
    <div className="ff-backdrop">
      <div className="ff-modal" role="dialog" aria-modal="true" aria-labelledby="excluir-evento-titulo">
        <h2 id="excluir-evento-titulo">Excluir evento</h2>
        <p className="evo-modal-texto">
          Excluir <strong>{evento.nome}</strong>? As inscrições dos atletas e o chaveamento já
          gerado são apagados junto. Não dá para desfazer.
        </p>
        <div className="ff-modal-acoes">
          <button type="button" className="ff-btn ff-btn--secundario" onClick={onVoltar} disabled={excluindo}>
            Voltar
          </button>
          <button
            type="button"
            className="ff-btn ff-btn--perigo-solido"
            onClick={onConfirmar}
            disabled={excluindo}
          >
            {excluindo ? 'Excluindo...' : 'Excluir evento'}
          </button>
        </div>
      </div>
    </div>
  )
}

// Logo do FightFlow: o punho vazado num paralelogramo dourado e o nome em
// Anton inclinado. O punho é o desenho original em PNG usado como máscara, e a
// cor dele e do paralelogramo vem dos tokens, então a logo acompanha o claro e
// o escuro sem precisar de duas versões.
export default function Logo() {
  return (
    <span className="ff-logo">
      <span className="ff-logo-simbolo" aria-hidden="true">
        <svg viewBox="0 0 48 40" focusable="false">
          <polygon className="ff-logo-fundo" points="8,0 48,0 40,40 0,40" />
        </svg>
        <span className="ff-logo-punho" />
      </span>
      <span className="ff-logo-nome" aria-hidden="true">
        FIGHT<em>FLOW</em>
      </span>
    </span>
  )
}

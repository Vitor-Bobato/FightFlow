import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { partesData } from '../utils/datas'
import '../styles/carrossel-eventos.css'

const INTERVALO_MS = 5000
const COPIAS = 3
const ESQUELETOS = 4

// Largura de uma volta do trilho: `quantidade` cartões mais os espaços entre eles.
function larguraDaVolta(trilho, quantidade) {
  const primeiro = trilho.firstElementChild
  if (!primeiro) return 0
  const espaco = parseFloat(getComputedStyle(trilho).columnGap) || 0
  return quantidade * (primeiro.getBoundingClientRect().width + espaco)
}

// Mantém o scroll dentro da cópia do meio. As três cópias são idênticas, então
// pular uma volta inteira para frente ou para trás não muda o que se vê.
function recentrar(trilho, quantidade) {
  const volta = larguraDaVolta(trilho, quantidade)
  if (!volta) return
  if (trilho.scrollLeft < volta) trilho.scrollLeft += volta
  else if (trilho.scrollLeft >= volta * 2) trilho.scrollLeft -= volta
}

function rolar(trilho, passo) {
  if (!trilho) return
  trilho.scrollBy({ left: passo * larguraDaVolta(trilho, 1), behavior: 'smooth' })
}

// Enquanto a lista não chega, cartões vazios no mesmo formato ocupam o lugar
// do carrossel, para a tela não pular quando os eventos aparecerem.
function CartaoEsqueleto() {
  return (
    <li className="cev-item" aria-hidden="true">
      <span className="ff-card cev-card cev-esqueleto">
        <span className="cev-data cev-esqueleto-data" />
        <span className="cev-corpo">
          <span className="cev-selos">
            <span className="ff-skeleton cev-esqueleto-selo" />
            <span className="ff-skeleton cev-esqueleto-selo" />
          </span>
          <span className="cev-esqueleto-linhas">
            <span className="ff-skeleton cev-esqueleto-nome" />
            <span className="ff-skeleton cev-esqueleto-nome cev-esqueleto-curta" />
          </span>
          <span className="cev-esqueleto-linhas cev-esqueleto-linhas--sub">
            <span className="ff-skeleton cev-esqueleto-sub" />
            <span className="ff-skeleton cev-esqueleto-sub cev-esqueleto-curta" />
          </span>
        </span>
      </span>
    </li>
  )
}

export default function CarrosselEventos({ eventos, carregando = false }) {
  const trilhoRef = useRef(null)
  const [pausado, setPausado] = useState(false)
  const [loop, setLoop] = useState(false)
  const quantidade = eventos.length

  // O loop só liga quando uma volta é mais larga que a área visível. Se os
  // cartões cabem todos, não há o que rolar.
  useEffect(() => {
    const trilho = trilhoRef.current
    if (!trilho) return undefined
    const observador = new ResizeObserver(() => {
      setLoop(quantidade >= 2 && larguraDaVolta(trilho, quantidade) > trilho.clientWidth)
    })
    observador.observe(trilho)
    return () => observador.disconnect()
  }, [quantidade])

  // Com o loop ligado, começa na cópia do meio e recentra sempre que o scroll
  // para, para haver sempre cartão dos dois lados.
  useEffect(() => {
    const trilho = trilhoRef.current
    if (!loop || !trilho) return undefined
    trilho.scrollLeft = larguraDaVolta(trilho, quantidade)
    let temporizador
    const aoParar = () => recentrar(trilho, quantidade)
    const aoRolar = () => {
      clearTimeout(temporizador)
      temporizador = setTimeout(aoParar, 150)
    }
    trilho.addEventListener('scroll', aoRolar)
    trilho.addEventListener('scrollend', aoParar)
    return () => {
      clearTimeout(temporizador)
      trilho.removeEventListener('scroll', aoRolar)
      trilho.removeEventListener('scrollend', aoParar)
    }
  }, [loop, quantidade])

  // Auto-play: avança sozinho, pausa enquanto o usuário está em cima (mouse,
  // foco ou toque) e não roda para quem pediu movimento reduzido no sistema.
  useEffect(() => {
    if (!loop || pausado) return undefined
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return undefined
    const temporizador = setInterval(() => rolar(trilhoRef.current, 1), INTERVALO_MS)
    return () => clearInterval(temporizador)
  }, [loop, pausado])

  if (!carregando && quantidade === 0) return null

  // Sem loop, uma cópia só. Com loop, três: a do meio é a "real", as outras
  // duas são clones que ficam fora do leitor de tela e da navegação por Tab.
  const itens = loop
    ? Array.from({ length: COPIAS }, (_, copia) => eventos.map((evento) => ({ evento, copia }))).flat()
    : eventos.map((evento) => ({ evento, copia: 1 }))

  return (
    <section
      className="cev"
      aria-roledescription="carrossel"
      aria-label="Eventos em breve"
      aria-busy={carregando || undefined}
      onMouseEnter={() => setPausado(true)}
      onMouseLeave={() => setPausado(false)}
      onFocus={() => setPausado(true)}
      onBlur={() => setPausado(false)}
      onTouchStart={() => setPausado(true)}
    >
      <div className="cev-cab">
        <p className="ff-kicker">Em breve</p>
        <div className="cev-setas">
          <button
            type="button"
            className="ff-btn-icone"
            onClick={() => rolar(trilhoRef.current, -1)}
            aria-label="Evento anterior"
            disabled={carregando}
          >
            ‹
          </button>
          <button
            type="button"
            className="ff-btn-icone"
            onClick={() => rolar(trilhoRef.current, 1)}
            aria-label="Próximo evento"
            disabled={carregando}
          >
            ›
          </button>
        </div>
      </div>
      <ul className="cev-trilho" ref={trilhoRef}>
        {carregando &&
          Array.from({ length: ESQUELETOS }, (_, i) => <CartaoEsqueleto key={`esqueleto-${i}`} />)}
        {itens.map(({ evento, copia }) => {
          const clone = copia !== 1
          const data = partesData(evento.data_inicio)
          return (
            <li className="cev-item" key={`${copia}-${evento.id}`} aria-hidden={clone || undefined}>
              <Link
                to={`/eventos/${evento.id}`}
                className="ff-card cev-card"
                tabIndex={clone ? -1 : undefined}
              >
                {data && (
                  <span className="cev-data">
                    <span className="ff-num cev-data-dia">{data.dia}</span>
                    <span className="cev-data-mes">{data.mes}</span>
                  </span>
                )}
                <span className="cev-corpo">
                  <span className="cev-selos">
                    <span className={evento.inscricoes_abertas ? 'ff-selo ff-selo--ok' : 'ff-selo'}>
                      {evento.inscricoes_abertas ? 'Inscrições abertas' : 'Inscrições encerradas'}
                    </span>
                    <span className={evento.chaveamento_publicado ? 'ff-selo ff-selo--ok' : 'ff-selo'}>
                      {evento.chaveamento_publicado
                        ? 'Card de lutas divulgado'
                        : 'Card de lutas não divulgado'}
                    </span>
                  </span>
                  <span className="cev-nome">{evento.nome}</span>
                  <span className="cev-sub">
                    {evento.local}
                    {evento.modalidades?.length > 0 &&
                      ` · ${evento.modalidades.map((m) => m.nome).join(', ')}`}
                  </span>
                </span>
              </Link>
            </li>
          )
        })}
      </ul>
    </section>
  )
}

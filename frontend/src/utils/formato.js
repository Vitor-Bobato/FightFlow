// Helpers de formatação de texto para a interface.

export function soDigitos(valor) {
  return (valor ?? '').replace(/\D/g, '')
}

// Máscara de celular brasileiro: (XX) 9XXXX-XXXX. O backend recebe só os 11 dígitos.
export function mascaraTelefone(valor) {
  const d = soDigitos(valor).slice(0, 11)
  if (d.length <= 2) return d
  if (d.length <= 7) return `(${d.slice(0, 2)}) ${d.slice(2)}`
  return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`
}

// Data (YYYY-MM-DD) de N anos atrás a partir de hoje, para limitar o seletor
// de data de nascimento.
export function dataAnosAtras(anos) {
  const hoje = new Date()
  const d = new Date(hoje.getFullYear() - anos, hoje.getMonth(), hoje.getDate())
  return d.toISOString().slice(0, 10)
}

// Cartel no formato vitórias-derrotas, como aparece na placa do card de luta.
export function cartel(atleta) {
  if (!atleta) return ''
  return `${atleta.vitorias}-${atleta.derrotas}`
}

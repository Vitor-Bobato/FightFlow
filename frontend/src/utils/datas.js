// Formatação de datas no padrão brasileiro, fuso de Brasília.
//
// O backend guarda tudo em UTC. Há dois tipos de valor:
//   - data de calendário (dia do evento, nascimento): vem como "AAAA-MM-DD",
//     sem hora. Não pode passar por new Date(), que a interpretaria como
//     meia-noite UTC e recuaria um dia em quem está a oeste de Greenwich.
//   - momento real (abertura de inscrições, geração do chaveamento): vem como
//     ISO com hora e "Z". Aí sim converte para o horário de Brasília.

const FUSO = 'America/Sao_Paulo'

const MESES = ['JAN', 'FEV', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OUT', 'NOV', 'DEZ']

// "AAAA-MM-DD..." -> "DD/MM/AAAA", sem tocar em fuso.
export function formatarData(valor) {
  if (!valor) return ''
  const [ano, mes, dia] = valor.slice(0, 10).split('-')
  return `${dia}/${mes}/${ano}`
}

// "AAAA-MM-DD..." -> { dia: "17", mes: "OUT", ano: "2026" } para a placa do mural.
export function partesData(valor) {
  if (!valor) return null
  const [ano, mes, dia] = valor.slice(0, 10).split('-')
  return { dia, mes: MESES[Number(mes) - 1] ?? '', ano }
}

// O dia de hoje em Brasília como "AAAA-MM-DD", para comparar com data de calendário.
export function hojeEmBrasilia() {
  return new Date().toLocaleDateString('en-CA', { timeZone: FUSO })
}

// ISO com hora -> "DD/MM/AAAA HH:MM" no horário de Brasília.
export function formatarDataHora(valor) {
  if (!valor) return ''
  return new Date(valor).toLocaleString('pt-BR', {
    timeZone: FUSO,
    dateStyle: 'short',
    timeStyle: 'short',
  })
}

// Deslocamento de America/Sao_Paulo em relação ao UTC, em minutos, para um
// instante dado. É -180 (UTC-3) desde que o Brasil aboliu o horário de verão,
// mas calcular evita depender disso.
function offsetFusoMinutos(instante) {
  const emFuso = new Date(instante.toLocaleString('en-US', { timeZone: FUSO }))
  const emUtc = new Date(instante.toLocaleString('en-US', { timeZone: 'UTC' }))
  return Math.round((emFuso - emUtc) / 60000)
}

// ISO em UTC ("...Z") -> "AAAA-MM-DDTHH:MM" na hora de Brasília, para preencher
// um <input type="datetime-local">. O input não tem fuso, então o valor precisa
// já vir na hora de parede que o organizador espera ver.
export function isoParaInputLocal(iso) {
  if (!iso) return ''
  const instante = new Date(iso)
  if (Number.isNaN(instante.getTime())) return ''
  // 'sv-SE' formata como "AAAA-MM-DD HH:MM"
  return new Intl.DateTimeFormat('sv-SE', {
    timeZone: FUSO,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  })
    .format(instante)
    .replace(' ', 'T')
}

// "AAAA-MM-DDTHH:MM" (hora de Brasília digitada no input) -> ISO em UTC, para
// enviar ao backend, que guarda tudo em UTC.
export function inputLocalParaIso(valor) {
  if (!valor) return ''
  const [data, hora] = valor.split('T')
  if (!data || !hora) return ''
  const [ano, mes, dia] = data.split('-').map(Number)
  const [h, min] = hora.split(':').map(Number)
  // trata os números como se fossem UTC, depois corrige pelo offset do fuso
  const comoUtc = Date.UTC(ano, mes - 1, dia, h, min)
  const offset = offsetFusoMinutos(new Date(comoUtc))
  return new Date(comoUtc - offset * 60000).toISOString()
}

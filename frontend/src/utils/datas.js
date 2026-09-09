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

// ISO com hora -> "DD/MM/AAAA HH:MM" no horário de Brasília.
export function formatarDataHora(valor) {
  if (!valor) return ''
  return new Date(valor).toLocaleString('pt-BR', {
    timeZone: FUSO,
    dateStyle: 'short',
    timeStyle: 'short',
  })
}

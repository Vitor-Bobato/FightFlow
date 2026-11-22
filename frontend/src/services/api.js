const API_URL = 'http://localhost:8000/api'

async function request(path, { method = 'GET', body, token } = {}) {
  const headers = { 'Content-Type': 'application/json', Accept: 'application/json' }
  if (token) headers.Authorization = `Bearer ${token}`

  const response = await fetch(`${API_URL}${path}`, {
    method,
    headers,
    body: body ? JSON.stringify(body) : undefined,
  })

  const data = await response.json().catch(() => null)

  if (!response.ok) {
    const error = new Error(data?.message || 'Erro na requisição')
    error.status = response.status
    error.errors = data?.errors
    throw error
  }

  return data
}

export const api = {
  register: (payload) => request('/register', { method: 'POST', body: payload }),
  login: (payload) => request('/login', { method: 'POST', body: payload }),
  logout: (token) => request('/logout', { method: 'POST', token }),
  forgotPassword: (payload) => request('/forgot-password', { method: 'POST', body: payload }),
  resetPassword: (payload) => request('/reset-password', { method: 'POST', body: payload }),
  meusDados: (token) => request('/meus-dados', { token }),
  atualizarMeusDados: (payload, token) => request('/meus-dados', { method: 'PUT', body: payload, token }),

  // Painel do organizador. A vista escolhe o conjunto ('ativos' por padrao no
  // backend): ativos, rascunhos, passados ou cancelados.
  listarEventos: (token, vista) =>
    request(`/eventos${vista ? `?vista=${vista}` : ''}`, { token }),
  buscarEvento: (id, token) => request(`/eventos/${id}`, { token }),
  criarEvento: (payload, token) => request('/eventos', { method: 'POST', body: payload, token }),
  atualizarEvento: (id, payload, token) => request(`/eventos/${id}`, { method: 'PUT', body: payload, token }),
  excluirEvento: (id, token) => request(`/eventos/${id}`, { method: 'DELETE', token }),

  listarModalidades: (token) => request('/modalidades', { token }),
  listarCategoriasPeso: (token) => request('/categorias-peso', { token }),

  inscricoesDoEvento: (eventoId, token) => request(`/eventos/${eventoId}/inscricoes`, { token }),

  statusChaveamento: (eventoId, token) => request(`/eventos/${eventoId}/chaveamento`, { token }),
  gerarChaveamento: (eventoId, token) =>
    request(`/eventos/${eventoId}/chaveamento`, { method: 'POST', token }),
  publicarChaveamento: (eventoId, publicado, token) =>
    request(`/eventos/${eventoId}/chaveamento/publicacao`, {
      method: 'PATCH',
      body: { publicado },
      token,
    }),
  // Travar congela a composição do card: nada que mude quem luta com quem
  // passa enquanto estiver travado.
  travarChaveamento: (eventoId, travado, token) =>
    request(`/eventos/${eventoId}/chaveamento/trava`, {
      method: 'PATCH',
      body: { travado },
      token,
    }),
  // Reabre a janela de inscrição, para o atleta de última hora entrar pelo
  // caminho normal.
  reabrirInscricoes: (eventoId, inscricoesFim, token) =>
    request(`/eventos/${eventoId}/inscricoes/reabertura`, {
      method: 'PATCH',
      body: { inscricoes_fim: inscricoesFim },
      token,
    }),
  criarLutaCasada: (eventoId, payload, token) =>
    request(`/eventos/${eventoId}/lutas-casadas`, { method: 'POST', body: payload, token }),
  editarLuta: (lutaId, payload, token) =>
    request(`/lutas/${lutaId}`, { method: 'PATCH', body: payload, token }),
  removerLuta: (lutaId, token) => request(`/lutas/${lutaId}`, { method: 'DELETE', token }),
  confirmarLuta: (lutaId, payload, token) =>
    request(`/lutas/${lutaId}/confirmacao`, { method: 'PATCH', body: payload, token }),
  registrarResultadoLuta: (lutaId, resultado, token) =>
    request(`/lutas/${lutaId}/resultado`, { method: 'PATCH', body: { resultado }, token }),

  atletasVinculados: (token) => request('/atletas-vinculados', { token }),
  criarInscricao: (eventoId, payload, token) =>
    request(`/eventos/${eventoId}/inscricoes`, { method: 'POST', body: payload, token }),
  minhasInscricoes: (token) => request('/minhas-inscricoes', { token }),
  cancelarInscricao: (id, payload, token) =>
    request(`/inscricoes/${id}/cancelar`, { method: 'PATCH', body: payload, token }),

  listarEventosPublicos: (filtros = {}) => {
    const query = new URLSearchParams(
      Object.fromEntries(Object.entries(filtros).filter(([, valor]) => valor))
    ).toString()
    return request(`/eventos-publicos${query ? `?${query}` : ''}`)
  },
  eventoPublico: (id) => request(`/eventos-publicos/${id}`),

  perfilAtleta: (id) => request(`/atletas/${id}`),
}

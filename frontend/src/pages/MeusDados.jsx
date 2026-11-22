import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { api } from '../services/api'
import BotaoVoltar from '../components/BotaoVoltar'
import { formatarData } from '../utils/datas'
import { ROTULO_CONTA, dataAnosAtras, mascaraTelefone, soDigitos } from '../utils/formato'
import '../styles/blocos.css'
import '../styles/meus-dados.css'

const NASCIMENTO_MAX = dataAnosAtras(18)
const NASCIMENTO_MIN = dataAnosAtras(120)

const ROTULO_SEXO = { masculino: 'Masculino', feminino: 'Feminino' }

function camposDe(dados) {
  return {
    name: dados.name,
    email: dados.email,
    telefone: mascaraTelefone(dados.telefone),
    cpf: dados.cpf,
    data_nascimento: dados.data_nascimento,
    sexo: dados.sexo,
  }
}

export default function MeusDados() {
  const { token, atualizarUsuario } = useAuth()
  const [dados, setDados] = useState(null)
  const [campos, setCampos] = useState(null)
  const [senhaAtual, setSenhaAtual] = useState('')
  const [erroCarga, setErroCarga] = useState('')
  const [erros, setErros] = useState({})
  const [erroGeral, setErroGeral] = useState('')
  const [enviando, setEnviando] = useState(false)
  const [toast, setToast] = useState(null)

  useEffect(() => {
    if (!token) return undefined
    let vivo = true
    api
      .meusDados(token)
      .then((resposta) => {
        if (!vivo) return
        setDados(resposta)
        setCampos(camposDe(resposta))
      })
      .catch((e) => vivo && setErroCarga(e.message))
    return () => {
      vivo = false
    }
  }, [token])

  useEffect(() => {
    if (!toast) return undefined
    const temporizador = setTimeout(() => setToast(null), 3500)
    return () => clearTimeout(temporizador)
  }, [toast])

  if (!token) {
    return (
      <div className="md-pagina">
        <p>
          Você precisa <Link to="/login">entrar</Link> para ver os seus dados.
        </p>
      </div>
    )
  }

  if (erroCarga) {
    return (
      <div className="md-pagina">
        <div className="md-aviso md-aviso--perigo">{erroCarga}</div>
      </div>
    )
  }

  if (!dados) {
    return (
      <div className="md-pagina">
        <p className="md-carregando">
          <span className="ff-spinner" aria-hidden="true" /> Carregando…
        </p>
      </div>
    )
  }

  const travada = dados.identificacao_travada
  // trocar o e-mail pede a senha atual, porque o e-mail é o caminho da recuperação
  const emailMudou = campos.email.trim() !== dados.email

  function atualizarCampo(nome, valor) {
    setCampos((prev) => ({ ...prev, [nome]: valor }))
  }

  function erroDoCampo(nome) {
    return erros[nome]?.[0]
  }

  function classeCampo(nome) {
    return erroDoCampo(nome) ? 'ff-field ff-field--erro' : 'ff-field'
  }

  async function salvar(event) {
    event.preventDefault()
    setErros({})
    setErroGeral('')
    setEnviando(true)
    const { cpf, data_nascimento, sexo, ...nomeEContato } = campos
    const payload = {
      ...nomeEContato,
      telefone: soDigitos(campos.telefone),
      ...(emailMudou ? { senha_atual: senhaAtual } : {}),
    }
    try {
      const resposta = await api.atualizarMeusDados(
        travada ? payload : { ...payload, cpf, data_nascimento, sexo },
        token,
      )
      setDados(resposta)
      setCampos(camposDe(resposta))
      setSenhaAtual('')
      atualizarUsuario({
        name: resposta.name,
        email: resposta.email,
        telefone: resposta.telefone,
        data_nascimento: resposta.data_nascimento,
        sexo: resposta.sexo,
      })
      setToast({ tipo: 'sucesso', texto: 'Seus dados foram salvos.' })
    } catch (erro) {
      if (erro.status === 422 && erro.errors) {
        setErros(erro.errors)
      } else if (erro.status === 429) {
        setErroGeral('Muitas tentativas. Aguarde um minuto e tente de novo.')
      } else {
        setErroGeral(erro.message)
      }
    } finally {
      setEnviando(false)
    }
  }

  return (
    <div className="md-pagina">
      {toast && (
        <div
          className={`ff-toast ff-toast--flutuante ${toast.tipo === 'sucesso' ? 'ff-toast--ok' : 'ff-toast--perigo'}`}
          role="status"
        >
          {toast.texto}
        </div>
      )}

      <BotaoVoltar />
      <h1>Meus dados</h1>
      <p className="md-intro">Confira os dados da sua conta e corrija o que estiver errado.</p>

      {erroGeral && <div className="md-aviso md-aviso--perigo">{erroGeral}</div>}

      <form className="form-blocos" onSubmit={salvar}>
        <section className="bloco">
          <h2 className="bloco-titulo">
            <span className="bloco-num ff-num">1</span>
            Quem é você
          </h2>

          <div className={classeCampo('name')}>
            <label htmlFor="name">Nome</label>
            <input
              id="name"
              autoComplete="name"
              type="text"
              value={campos.name}
              onChange={(e) => atualizarCampo('name', e.target.value)}
              maxLength={60}
              required
            />
            <span className="ff-ajuda">
              Apenas letras, espaços, ponto, apóstrofo ou hífen. Até 60 caracteres.
            </span>
            {erroDoCampo('name') && <span className="ff-erro">{erroDoCampo('name')}</span>}
          </div>

          {travada ? (
            <>
              <p className="md-aviso">
                Você já se inscreveu em um evento, então CPF, data de nascimento e sexo não mudam
                mais por aqui: eles identificam quem competiu e definem a categoria de peso das suas
                inscrições. Se algum deles estiver errado, procure o suporte.
              </p>
              <dl className="md-fixos">
                <div>
                  <dt>CPF</dt>
                  <dd>{dados.cpf}</dd>
                </div>
                <div>
                  <dt>Data de nascimento</dt>
                  <dd>{formatarData(dados.data_nascimento)}</dd>
                </div>
                <div>
                  <dt>Sexo</dt>
                  <dd>{ROTULO_SEXO[dados.sexo]}</dd>
                </div>
              </dl>
            </>
          ) : (
            <>
              <div className={classeCampo('cpf')}>
                <label htmlFor="cpf">CPF</label>
                <input
                  id="cpf"
                  type="text"
                  inputMode="numeric"
                  value={campos.cpf}
                  onChange={(e) => atualizarCampo('cpf', soDigitos(e.target.value).slice(0, 11))}
                  maxLength={11}
                  required
                />
                <span className="ff-ajuda">Apenas números, 11 dígitos. Sem ponto ou traço.</span>
                {erroDoCampo('cpf') && <span className="ff-erro">{erroDoCampo('cpf')}</span>}
              </div>

              <div className={classeCampo('data_nascimento')}>
                <label htmlFor="data_nascimento">Data de nascimento</label>
                <input
                  id="data_nascimento"
                  autoComplete="bday"
                  type="date"
                  value={campos.data_nascimento}
                  onChange={(e) => atualizarCampo('data_nascimento', e.target.value)}
                  min={NASCIMENTO_MIN}
                  max={NASCIMENTO_MAX}
                  required
                />
                <span className="ff-ajuda">É necessário ter no mínimo 18 anos.</span>
                {erroDoCampo('data_nascimento') && (
                  <span className="ff-erro">{erroDoCampo('data_nascimento')}</span>
                )}
              </div>

              <div className={classeCampo('sexo')}>
                <label id="sexo-rotulo">Sexo</label>
                <div className="ff-seg" role="group" aria-labelledby="sexo-rotulo">
                  <button
                    type="button"
                    aria-pressed={campos.sexo === 'masculino'}
                    onClick={() => atualizarCampo('sexo', 'masculino')}
                  >
                    Masculino
                  </button>
                  <button
                    type="button"
                    aria-pressed={campos.sexo === 'feminino'}
                    onClick={() => atualizarCampo('sexo', 'feminino')}
                  >
                    Feminino
                  </button>
                </div>
                <span className="ff-ajuda">
                  Define as categorias de peso disponíveis nas suas inscrições.
                </span>
                {erroDoCampo('sexo') && <span className="ff-erro">{erroDoCampo('sexo')}</span>}
              </div>

              <p className="md-aviso">
                CPF, data de nascimento e sexo podem ser corrigidos até a sua primeira inscrição em
                um evento. Depois disso, eles não mudam mais.
              </p>
            </>
          )}

          <dl className="md-fixos">
            <div>
              <dt>Tipo de conta</dt>
              <dd>{ROTULO_CONTA[dados.tipo_conta] ?? dados.tipo_conta}</dd>
            </div>
          </dl>
          <span className="ff-ajuda">O tipo de conta é escolhido no cadastro e não muda depois.</span>
        </section>

        <section className="bloco">
          <h2 className="bloco-titulo">
            <span className="bloco-num ff-num">2</span>
            Contato
          </h2>

          <div className={classeCampo('email')}>
            <label htmlFor="email">E-mail</label>
            <input
              id="email"
              autoComplete="email"
              spellCheck={false}
              type="email"
              value={campos.email}
              onChange={(e) => atualizarCampo('email', e.target.value)}
              required
            />
            <span className="ff-ajuda">
              Você usa este e-mail para entrar. Se trocar, entre com o novo da próxima vez.
            </span>
            {erroDoCampo('email') && <span className="ff-erro">{erroDoCampo('email')}</span>}
          </div>

          {emailMudou && (
            <div className={classeCampo('senha_atual')}>
              <label htmlFor="senha_atual">Senha atual</label>
              <input
                id="senha_atual"
                type="password"
                autoComplete="current-password"
                value={senhaAtual}
                onChange={(e) => setSenhaAtual(e.target.value)}
                required
              />
              <span className="ff-ajuda">
                Para trocar o e-mail, confirme que é você digitando a sua senha.
              </span>
              {erroDoCampo('senha_atual') && (
                <span className="ff-erro">{erroDoCampo('senha_atual')}</span>
              )}
            </div>
          )}

          <div className={classeCampo('telefone')}>
            <label htmlFor="telefone">Telefone (opcional)</label>
            <input
              id="telefone"
              autoComplete="tel"
              type="text"
              inputMode="numeric"
              placeholder="(00) 00000-0000"
              value={campos.telefone}
              onChange={(e) => atualizarCampo('telefone', mascaraTelefone(e.target.value))}
              maxLength={15}
            />
            <span className="ff-ajuda">Opcional. Celular com DDD.</span>
            {erroDoCampo('telefone') && <span className="ff-erro">{erroDoCampo('telefone')}</span>}
          </div>
        </section>

        <section className="bloco">
          <h2 className="bloco-titulo">
            <span className="bloco-num ff-num">3</span>
            Senha
          </h2>
          <p className="md-texto">
            A senha não aparece aqui. Para trocar, peça um link de redefinição no seu e-mail.
          </p>
          <Link to="/recuperar-senha" className="ff-btn ff-btn--secundario md-trocar-senha">
            Trocar senha
          </Link>
        </section>

        <div className="md-acoes">
          <button type="submit" className="ff-btn ff-btn--primario" disabled={enviando}>
            {enviando ? 'Salvando…' : 'Salvar alterações'}
          </button>
        </div>
      </form>
    </div>
  )
}

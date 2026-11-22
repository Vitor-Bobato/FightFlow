import { useState } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { dataAnosAtras, mascaraTelefone, soDigitos } from '../utils/formato'
import '../styles/blocos.css'
import '../styles/cadastro.css'

const NASCIMENTO_MAX = dataAnosAtras(18)
const NASCIMENTO_MIN = dataAnosAtras(120)

// A trilha lateral explica os quatro tipos antes da pessoa escolher no campo:
// o texto descreve o que cada tipo pode fazer no sistema.
const EXPLICACAO_TIPOS = [
  ['Competidor', 'Luta nos eventos e faz a própria inscrição, escolhendo modalidade e categoria de peso.'],
  ['Responsável', 'Não luta. Inscreve os atletas vinculados a ele e acompanha as inscrições deles.'],
  ['Competidor + Responsável', 'Faz os dois: compete e também inscreve os atletas vinculados.'],
  ['Organizador', 'Cria e publica eventos, confirma as inscrições e gera o chaveamento.'],
]

const TIPOS_CONTA = [
  { value: 'competidor', label: 'Competidor' },
  { value: 'competidor_responsavel', label: 'Competidor + Responsável' },
  { value: 'responsavel', label: 'Responsável' },
  { value: 'organizador', label: 'Organizador' },
]

const CAMPOS_INICIAIS = {
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  tipo_conta: '',
  cpf: '',
  telefone: '',
  data_nascimento: '',
  sexo: '',
}

export default function Cadastro() {
  const { register } = useAuth()
  const navigate = useNavigate()
  const [campos, setCampos] = useState(CAMPOS_INICIAIS)
  const [erros, setErros] = useState({})
  const [erroGeral, setErroGeral] = useState('')
  const [enviando, setEnviando] = useState(false)

  function atualizarCampo(nome, valor) {
    setCampos((prev) => ({ ...prev, [nome]: valor }))
  }

  async function enviarFormulario(event) {
    event.preventDefault()
    setErros({})
    setErroGeral('')
    setEnviando(true)
    try {
      await register({ ...campos, telefone: soDigitos(campos.telefone) })
      navigate('/')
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

  function erroDoCampo(nome) {
    return erros[nome]?.[0]
  }

  function classeCampo(nome) {
    return erroDoCampo(nome) ? 'ff-field ff-field--erro' : 'ff-field'
  }

  return (
    <div className="cadastro-pagina">
      <h1>Cadastro</h1>

      {erroGeral && <div className="cadastro-erro-geral">{erroGeral}</div>}

      <div className="ff-layout ff-layout--trilha-dir cadastro-layout">
        <div className="cadastro-corpo">
          <form className="form-blocos" onSubmit={enviarFormulario}>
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

              <div className={classeCampo('tipo_conta')}>
                <label htmlFor="tipo_conta">Tipo de conta</label>
                <select
                  id="tipo_conta"
                  value={campos.tipo_conta}
                  onChange={(e) => atualizarCampo('tipo_conta', e.target.value)}
                  required
                >
                  <option value="" disabled>
                    Selecione
                  </option>
                  {TIPOS_CONTA.map((tipo) => (
                    <option key={tipo.value} value={tipo.value}>
                      {tipo.label}
                    </option>
                  ))}
                </select>
                <span className="ff-ajuda">
                  Competidor luta; Responsável inscreve atletas vinculados; Organizador cria eventos.
                  Competidor + Responsável faz os dois.
                </span>
                {erroDoCampo('tipo_conta') && <span className="ff-erro">{erroDoCampo('tipo_conta')}</span>}
              </div>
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
                <span className="ff-ajuda">Você usa este e-mail para entrar na plataforma.</span>
                {erroDoCampo('email') && <span className="ff-erro">{erroDoCampo('email')}</span>}
              </div>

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
                Senha e confirmação
              </h2>

              <div className={classeCampo('password')}>
                <label htmlFor="password">Senha</label>
                <input
                  id="password"
                  autoComplete="new-password"
                  type="password"
                  value={campos.password}
                  onChange={(e) => atualizarCampo('password', e.target.value)}
                  minLength={8}
                  maxLength={128}
                  required
                />
                <span className="ff-ajuda">
                  De 8 a 128 caracteres, com ao menos uma maiúscula, uma minúscula e um número.
                </span>
                {erroDoCampo('password') && <span className="ff-erro">{erroDoCampo('password')}</span>}
              </div>

              <div className={classeCampo('password_confirmation')}>
                <label htmlFor="password_confirmation">Confirmar senha</label>
                <input
                  id="password_confirmation"
                  autoComplete="new-password"
                  type="password"
                  value={campos.password_confirmation}
                  onChange={(e) => atualizarCampo('password_confirmation', e.target.value)}
                  required
                />
                <span className="ff-ajuda">Repita a senha exatamente.</span>
                {erroDoCampo('password_confirmation') && (
                  <span className="ff-erro">{erroDoCampo('password_confirmation')}</span>
                )}
              </div>
            </section>

            <div className="cadastro-acoes">
              <button type="submit" className="ff-btn ff-btn--primario" disabled={enviando}>
                {enviando ? 'Cadastrando…' : 'Cadastrar'}
              </button>
            </div>
          </form>

          <div className="cadastro-links">
            Já tem conta? <Link to="/login">Entrar</Link>
          </div>
        </div>

        <aside className="cadastro-trilha ff-trilha-fixa">
          <div className="ff-painel">
            <h2 className="ff-kicker ff-painel-titulo">Os quatro tipos de conta</h2>
            <dl className="cadastro-tipos">
              {EXPLICACAO_TIPOS.map(([rotulo, texto]) => (
                <div key={rotulo}>
                  <dt>{rotulo}</dt>
                  <dd>{texto}</dd>
                </div>
              ))}
            </dl>
          </div>
        </aside>
      </div>
    </div>
  )
}

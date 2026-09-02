import { useState } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { useAuth } from '../context/useAuth'
import { dataAnosAtras, mascaraTelefone, soDigitos } from '../utils/formato'
import '../styles/forms.css'

const NASCIMENTO_MAX = dataAnosAtras(18)
const NASCIMENTO_MIN = dataAnosAtras(120)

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

  return (
    <div className="form-container">
      <h1>Cadastro</h1>

      {erroGeral && <div className="form-error">{erroGeral}</div>}

      <form onSubmit={enviarFormulario}>
        <div className="form-field">
          <label htmlFor="name">Nome</label>
          <input
            id="name"
            type="text"
            value={campos.name}
            onChange={(e) => atualizarCampo('name', e.target.value)}
            maxLength={60}
            required
          />
          <span className="field-hint">Apenas letras, espaços, ponto, apóstrofo ou hífen. Até 60 caracteres.</span>
          {erroDoCampo('name') && <span className="field-error">{erroDoCampo('name')}</span>}
        </div>

        <div className="form-field">
          <label htmlFor="email">E-mail</label>
          <input
            id="email"
            type="email"
            value={campos.email}
            onChange={(e) => atualizarCampo('email', e.target.value)}
            required
          />
          {erroDoCampo('email') && <span className="field-error">{erroDoCampo('email')}</span>}
        </div>

        <div className="form-field">
          <label htmlFor="tipo_conta">Tipo de conta</label>
          <select
            id="tipo_conta"
            value={campos.tipo_conta}
            onChange={(e) => atualizarCampo('tipo_conta', e.target.value)}
            required
          >
            <option value="" disabled>Selecione</option>
            {TIPOS_CONTA.map((tipo) => (
              <option key={tipo.value} value={tipo.value}>{tipo.label}</option>
            ))}
          </select>
          {erroDoCampo('tipo_conta') && <span className="field-error">{erroDoCampo('tipo_conta')}</span>}
        </div>

        <div className="form-field">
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
          <span className="field-hint">Apenas números, 11 dígitos. Sem ponto ou traço.</span>
          {erroDoCampo('cpf') && <span className="field-error">{erroDoCampo('cpf')}</span>}
        </div>

        <div className="form-field">
          <label htmlFor="telefone">Telefone (opcional)</label>
          <input
            id="telefone"
            type="text"
            inputMode="numeric"
            placeholder="(00) 00000-0000"
            value={campos.telefone}
            onChange={(e) => atualizarCampo('telefone', mascaraTelefone(e.target.value))}
            maxLength={15}
          />
          <span className="field-hint">Celular com DDD.</span>
          {erroDoCampo('telefone') && <span className="field-error">{erroDoCampo('telefone')}</span>}
        </div>

        <div className="form-field">
          <label htmlFor="data_nascimento">Data de nascimento</label>
          <input
            id="data_nascimento"
            type="date"
            value={campos.data_nascimento}
            onChange={(e) => atualizarCampo('data_nascimento', e.target.value)}
            min={NASCIMENTO_MIN}
            max={NASCIMENTO_MAX}
            required
          />
          <span className="field-hint">É necessário ter no mínimo 18 anos.</span>
          {erroDoCampo('data_nascimento') && (
            <span className="field-error">{erroDoCampo('data_nascimento')}</span>
          )}
        </div>

        <div className="form-field">
          <label htmlFor="sexo">Sexo</label>
          <select
            id="sexo"
            value={campos.sexo}
            onChange={(e) => atualizarCampo('sexo', e.target.value)}
            required
          >
            <option value="" disabled>Selecione</option>
            <option value="masculino">Masculino</option>
            <option value="feminino">Feminino</option>
          </select>
          {erroDoCampo('sexo') && <span className="field-error">{erroDoCampo('sexo')}</span>}
        </div>

        <div className="form-field">
          <label htmlFor="password">Senha</label>
          <input
            id="password"
            type="password"
            value={campos.password}
            onChange={(e) => atualizarCampo('password', e.target.value)}
            minLength={8}
            maxLength={128}
            required
          />
          <span className="field-hint">De 8 a 128 caracteres, com ao menos uma maiúscula, uma minúscula e um número.</span>
          {erroDoCampo('password') && <span className="field-error">{erroDoCampo('password')}</span>}
        </div>

        <div className="form-field">
          <label htmlFor="password_confirmation">Confirmar senha</label>
          <input
            id="password_confirmation"
            type="password"
            value={campos.password_confirmation}
            onChange={(e) => atualizarCampo('password_confirmation', e.target.value)}
            required
          />
        </div>

        <button type="submit" disabled={enviando}>
          {enviando ? 'Cadastrando...' : 'Cadastrar'}
        </button>
      </form>

      <div className="form-links">
        Já tem conta? <Link to="/login">Entrar</Link>
      </div>
    </div>
  )
}

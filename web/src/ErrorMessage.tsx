import { Show } from 'solid-js'
import { ApiError } from './api'

const GENERIC = 'Não foi possível concluir o pedido. Verifique a ligação e tente outra vez.'

const text = (error: Error) => {
  if (!(error instanceof ApiError)) return GENERIC
  if (error.status === 429) return 'Demasiadas tentativas. Espere um minuto.'
  if (error.status === 401 || error.status === 419) return 'A sessão terminou. Entre outra vez.'

  return error.message || GENERIC
}

export function ErrorMessage(props: { error: Error | null }) {
  return (
    <Show when={props.error}>
      {(error) => (
        <p role="alert" class="error">
          {text(error())}
        </p>
      )}
    </Show>
  )
}

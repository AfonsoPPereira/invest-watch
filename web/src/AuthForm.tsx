import { useMutation, useQueryClient } from '@tanstack/solid-query'
import { createSignal } from 'solid-js'
import { logIn, signUp, type Credentials } from './api'
import { ErrorMessage } from './ErrorMessage'

export function AuthForm() {
  const queryClient = useQueryClient()
  const [isNew, setIsNew] = createSignal(false)
  const enter = useMutation(() => ({
    mutationFn: (credentials: Credentials) => (isNew() ? signUp(credentials) : logIn(credentials)),
    onSuccess: (session) => queryClient.setQueryData(['session'], session),
  }))
  const submit = (event: SubmitEvent & { currentTarget: HTMLFormElement }) => {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    enter.mutate({ email: String(data.get('email')), password: String(data.get('password')) })
  }

  return (
    <form class="panel form" onSubmit={submit}>
      <p>Precisa de uma conta para guardar o risco que aceita e receber o top por email.</p>
      <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" required />
      </div>
      <div class="field">
        <label for="password">Palavra-passe</label>
        <input
          id="password"
          name="password"
          type="password"
          autocomplete={isNew() ? 'new-password' : 'current-password'}
          minLength={isNew() ? 12 : undefined}
          maxLength={72}
          aria-describedby={isNew() ? 'password-help' : undefined}
          required
        />
        {isNew() && (
          <p id="password-help" class="help">
            Pelo menos 12 caracteres.
          </p>
        )}
      </div>
      <ErrorMessage error={enter.error} />
      <button type="submit" disabled={enter.isPending}>
        {isNew() ? 'Criar conta' : 'Entrar'}
      </button>
      <button
        type="button"
        class="link"
        onClick={() => {
          setIsNew(!isNew())
          enter.reset()
        }}
      >
        {isNew() ? 'Já tenho conta' : 'Ainda não tenho conta'}
      </button>
    </form>
  )
}

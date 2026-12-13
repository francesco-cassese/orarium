import { act, fireEvent, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, expect, it, vi } from 'vitest'
import IngredientList from './IngredientList'
import { type Ingredient } from './api/ingredients.js'

const ingredients: Ingredient[] = [
  { id: 1, name: 'farina 00', unit: 'kg', price_cents: 120 },
  { id: 2, name: 'burro fresco', unit: 'kg', price_cents: 950 },
]

// Risposta simulata dell'API, nella stessa forma del backend: { data: [...], meta: { ... } }.
function respondWith(
  data: Ingredient[],
  meta = { current_page: 1, last_page: 1 },
) {
  return Promise.resolve({
    ok: true,
    json: () => Promise.resolve({ data, meta }),
  })
}

// `fetch` viene sostituita in beforeEach: va letta quando serve, non prima.
function mockedFetch() {
  return vi.mocked(fetch, { partial: true })
}

beforeEach(() => {
  vi.stubEnv('VITE_API_BASE_URL', 'http://api.test/api/v1')
  vi.stubGlobal('fetch', vi.fn())
})

afterEach(() => {
  vi.unstubAllEnvs()
  vi.unstubAllGlobals()
  vi.useRealTimers()
})

// La pagina mostra ogni ingrediente in una riga della tabella.
it('shows the ingredients in a table', async () => {
  mockedFetch().mockReturnValue(respondWith(ingredients))

  render(<IngredientList />)

  expect(
    await screen.findByRole('cell', { name: 'farina 00' }),
  ).toBeInTheDocument()
  expect(screen.getByRole('cell', { name: 'burro fresco' })).toBeInTheDocument()
  expect(screen.getByRole('cell', { name: /1,20/ })).toBeInTheDocument()
})

// I pezzi si mostrano come «pz»: `pc` è solo il codice dell'API. Le altre unità restano uguali.
it('shows pieces as pz and keeps the other units', async () => {
  mockedFetch().mockReturnValue(
    respondWith([
      { id: 3, name: 'uova', unit: 'pc', price_cents: 30 },
      { id: 4, name: 'farina 00', unit: 'kg', price_cents: 120 },
    ]),
  )

  render(<IngredientList />)

  expect(await screen.findByRole('cell', { name: 'pz' })).toBeInTheDocument()
  expect(screen.queryByRole('cell', { name: 'pc' })).not.toBeInTheDocument()
  expect(screen.getByRole('cell', { name: 'kg' })).toBeInTheDocument()
})

// Mentre la richiesta è in corso, la pagina mostra uno stato di caricamento.
it('shows a loading state while the list is loading', () => {
  mockedFetch().mockReturnValue(new Promise(() => {}))

  render(<IngredientList />)

  expect(screen.getByRole('status')).toBeInTheDocument()
})

// Se la richiesta fallisce, la pagina mostra un messaggio di errore.
it('shows an error when the request fails', async () => {
  mockedFetch().mockRejectedValue(new Error('rete'))

  render(<IngredientList />)

  expect(await screen.findByRole('alert')).toBeInTheDocument()
})

// Digitando nella ricerca, la pagina chiede all'API solo gli ingredienti con quel testo.
it('asks the API with the search text', async () => {
  mockedFetch().mockReturnValue(respondWith([]))

  render(<IngredientList />)
  await userEvent.type(
    screen.getByRole('searchbox', { name: 'Cerca' }),
    'farina 00',
  )

  await waitFor(() => {
    expect(fetch).toHaveBeenLastCalledWith(
      'http://api.test/api/v1/ingredients?search=farina+00&page=1',
    )
  })
})

// All'apertura la lista chiede la prima pagina.
it('asks for the first page', () => {
  mockedFetch().mockReturnValue(respondWith(ingredients))

  render(<IngredientList />)

  expect(fetch).toHaveBeenCalledWith(
    'http://api.test/api/v1/ingredients?page=1',
  )
})

// Il paginatore dice a che pagina sei e quante ce ne sono.
it('shows the current page and the last page', async () => {
  mockedFetch().mockReturnValue(
    respondWith(ingredients, { current_page: 1, last_page: 3 }),
  )

  render(<IngredientList />)

  await screen.findByText('Pagina 1 di 3')
})

// Alla prima pagina non si può tornare indietro, ma si può andare avanti.
it('disables Indietro on the first page', async () => {
  mockedFetch().mockReturnValue(
    respondWith(ingredients, { current_page: 1, last_page: 3 }),
  )

  render(<IngredientList />)

  await screen.findByText('Pagina 1 di 3')

  expect(screen.getByRole('button', { name: 'Indietro' })).toBeDisabled()
  expect(screen.getByRole('button', { name: 'Avanti' })).toBeEnabled()
})

// All'ultima pagina non si può andare avanti.
it('disables Avanti on the last page', async () => {
  mockedFetch().mockReturnValue(
    respondWith(ingredients, { current_page: 3, last_page: 3 }),
  )

  render(<IngredientList />)

  await screen.findByText('Pagina 3 di 3')

  expect(screen.getByRole('button', { name: 'Indietro' })).toBeEnabled()
  expect(screen.getByRole('button', { name: 'Avanti' })).toBeDisabled()
})

// Il clic su Avanti chiede la pagina successiva.
it('asks for the next page when Avanti is clicked', async () => {
  mockedFetch().mockReturnValue(
    respondWith(ingredients, { current_page: 1, last_page: 3 }),
  )

  render(<IngredientList />)

  await screen.findByText('Pagina 1 di 3')

  const utente = userEvent.setup()

  await utente.click(screen.getByRole('button', { name: 'Avanti' }))

  expect(fetch).toHaveBeenLastCalledWith(
    'http://api.test/api/v1/ingredients?page=2',
  )
})

// Cambiare il testo cercato riporta alla prima pagina.
it('goes back to the first page when the search text changes', async () => {
  mockedFetch().mockReturnValue(
    respondWith(ingredients, { current_page: 1, last_page: 3 }),
  )

  render(<IngredientList />)

  await screen.findByText('Pagina 1 di 3')

  const utente = userEvent.setup()

  await utente.click(screen.getByRole('button', { name: 'Avanti' }))

  await utente.type(screen.getByLabelText('Cerca'), 'farina')

  await waitFor(() => {
    expect(fetch).toHaveBeenLastCalledWith(
      'http://api.test/api/v1/ingredients?search=farina&page=1',
    )
  })
})

// Il clic su Indietro chiede la pagina precedente.
it('asks for the previous page when Indietro is clicked', async () => {
  mockedFetch()
    .mockReturnValueOnce(
      respondWith(ingredients, { current_page: 1, last_page: 3 }),
    )
    .mockReturnValue(
      respondWith(ingredients, { current_page: 2, last_page: 3 }),
    )

  render(<IngredientList />)

  await screen.findByText('Pagina 1 di 3')

  const utente = userEvent.setup()

  await utente.click(screen.getByRole('button', { name: 'Avanti' }))

  await screen.findByText('Pagina 2 di 3')

  await utente.click(screen.getByRole('button', { name: 'Indietro' }))

  expect(fetch).toHaveBeenLastCalledWith(
    'http://api.test/api/v1/ingredients?page=1',
  )
  expect(fetch).toHaveBeenCalledTimes(3)
})

// Digitando «far» senza pause, la pagina non chiede ancora nulla con search=: aspetta che l'utente smetta.
it('does not ask the API with the search text while the user is still typing', () => {
  vi.useFakeTimers()
  mockedFetch().mockReturnValue(respondWith([]))

  render(<IngredientList />)
  const campo = screen.getByRole('searchbox', { name: 'Cerca' })

  fireEvent.change(campo, { target: { value: 'f' } })
  act(() => {
    vi.advanceTimersByTime(100)
  })
  fireEvent.change(campo, { target: { value: 'fa' } })
  act(() => {
    vi.advanceTimersByTime(100)
  })
  fireEvent.change(campo, { target: { value: 'far' } })
  act(() => {
    vi.advanceTimersByTime(100)
  })

  expect(fetch).not.toHaveBeenCalledWith(expect.stringContaining('search='))
})

// Dopo la pausa c'è una sola richiesta con «far», e in tutto fetch è chiamato due volte: all'apertura e per la ricerca.
// Attesa di 300 ms dall'ultima modifica: più lunga della pausa di 100 ms tra una modifica e l'altra, più corta di un'attesa che sembri lenta.
it('asks the API once for the final search text', () => {
  vi.useFakeTimers()
  mockedFetch().mockReturnValue(respondWith([]))

  render(<IngredientList />)
  const campo = screen.getByRole('searchbox', { name: 'Cerca' })

  fireEvent.change(campo, { target: { value: 'f' } })
  act(() => {
    vi.advanceTimersByTime(100)
  })
  fireEvent.change(campo, { target: { value: 'fa' } })
  act(() => {
    vi.advanceTimersByTime(100)
  })
  fireEvent.change(campo, { target: { value: 'far' } })

  act(() => {
    vi.advanceTimersByTime(299)
  })
  expect(fetch).not.toHaveBeenCalledWith(expect.stringContaining('search='))

  act(() => {
    vi.advanceTimersByTime(1)
  })
  expect(
    mockedFetch().mock.calls.filter(
      ([url]) => url === 'http://api.test/api/v1/ingredients?search=far&page=1',
    ),
  ).toHaveLength(1)
  expect(fetch).toHaveBeenCalledTimes(2)
})

// Dalla pagina 2, cambiare la ricerca chiede la pagina 1 solo dopo l'attesa.
it('waits before asking the API after the search text changes from page 2', async () => {
  mockedFetch()
    .mockReturnValueOnce(
      respondWith(ingredients, { current_page: 1, last_page: 3 }),
    )
    .mockReturnValueOnce(
      respondWith(ingredients, { current_page: 2, last_page: 3 }),
    )
    .mockReturnValue(respondWith([]))

  render(<IngredientList />)
  await screen.findByText('Pagina 1 di 3')

  const utente = userEvent.setup()
  await utente.click(screen.getByRole('button', { name: 'Avanti' }))
  await screen.findByText('Pagina 2 di 3')

  vi.useFakeTimers()
  mockedFetch().mockClear()

  fireEvent.change(screen.getByRole('searchbox', { name: 'Cerca' }), {
    target: { value: 'f' },
  })
  expect(fetch).not.toHaveBeenCalled()

  act(() => {
    vi.advanceTimersByTime(300)
  })
  expect(fetch).toHaveBeenCalledTimes(1)
  expect(fetch).toHaveBeenCalledWith(
    'http://api.test/api/v1/ingredients?search=f&page=1',
  )
})

// Dalla pagina 2, il timer che parte all'apertura non riporta la pagina a 1.
it('keeps the page after the timer started on mount has ended', async () => {
  mockedFetch()
    .mockReturnValueOnce(
      respondWith(ingredients, { current_page: 1, last_page: 3 }),
    )
    .mockReturnValueOnce(
      respondWith(ingredients, { current_page: 2, last_page: 3 }),
    )
    .mockReturnValue(
      respondWith(ingredients, { current_page: 2, last_page: 3 }),
    )

  render(<IngredientList />)
  await screen.findByText('Pagina 1 di 3')

  const utente = userEvent.setup()
  await utente.click(screen.getByRole('button', { name: 'Avanti' }))
  await screen.findByText('Pagina 2 di 3')

  await new Promise((resolve) => setTimeout(resolve, 400))

  expect(screen.getByText('Pagina 2 di 3')).toBeInTheDocument()
  expect(fetch).toHaveBeenCalledTimes(2)
  expect(fetch).toHaveBeenLastCalledWith(
    'http://api.test/api/v1/ingredients?page=2',
  )
})

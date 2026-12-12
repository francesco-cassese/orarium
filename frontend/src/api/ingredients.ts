/**
 * Un ingrediente, come lo restituisce l'API nel campo `data`.
 */
export interface Ingredient {
  id: number
  name: string
  unit: 'g' | 'kg' | 'ml' | 'l' | 'pc'
  /** Prezzo di una unità, in centesimi (120 = 1,20 €). */
  price_cents: number
}

/**
 * Una pagina di ingredienti: le righe in `data` e i dati di paginazione in `meta`
 * (es. `current_page`, `last_page`), come li restituisce l'API.
 */
export interface IngredientPage {
  data: Ingredient[]
  meta: { current_page: number; last_page: number }
}

/**
 * @param search Testo da cercare nel nome; vuoto per la lista intera.
 * @param page Numero della pagina da richiedere.
 */
async function fetchIngredients(
  search: string,
  page = 1,
): Promise<IngredientPage> {
  const params = new URLSearchParams()
  if (search) params.append('search', search)
  params.append('page', String(page))

  const url = `${import.meta.env.VITE_API_BASE_URL}/ingredients?${params.toString()}`

  const response = await fetch(url)

  if (!response.ok) {
    throw new Error(`Request failed with status ${response.status}`)
  }

  // Il corpo della risposta non viene controllato a runtime: ci si fida dell'API.
  const body = (await response.json()) as IngredientPage

  return { data: body.data, meta: body.meta }
}

export default fetchIngredients

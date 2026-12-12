/**
 * @param unit Codice dell'unità come arriva dall'API: g, kg, ml, l, pc.
 * @returns L'unità da mostrare: «pz» per i pezzi, gli altri codici restano uguali.
 */
function formatUnit(unit: string): string {
  return unit === 'pc' ? 'pz' : unit
}

export default formatUnit

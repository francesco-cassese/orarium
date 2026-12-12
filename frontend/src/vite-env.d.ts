// Tipo delle variabili d'ambiente di Vite (guida «Env Variables and Modes»).
// Qui non ci vogliono istruzioni import: romperebbero l'estensione dei tipi.
interface ImportMetaEnv {
  readonly VITE_API_BASE_URL: string
}

interface ImportMeta {
  readonly env: ImportMetaEnv
}

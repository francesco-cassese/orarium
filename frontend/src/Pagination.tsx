interface PaginationProps {
  /** Pagina corrente (da 1). */
  currentPage: number
  /** Numero dell'ultima pagina disponibile. */
  lastPage: number
  /**
   * Chiamata al clic su Indietro con il numero della pagina precedente
   * (currentPage - 1) e al clic su Avanti con il numero della pagina
   * successiva (currentPage + 1).
   */
  onPageChange: (page: number) => void
}

function Pagination({ currentPage, lastPage, onPageChange }: PaginationProps) {
  return (
    <nav aria-label="Paginazione">
      <p>
        Pagina {currentPage} di {lastPage}
      </p>
      <button
        type="button"
        disabled={currentPage <= 1}
        onClick={() => onPageChange(currentPage - 1)}
      >
        Indietro
      </button>
      <button
        type="button"
        disabled={currentPage >= lastPage}
        onClick={() => onPageChange(currentPage + 1)}
      >
        Avanti
      </button>
    </nav>
  )
}
export default Pagination

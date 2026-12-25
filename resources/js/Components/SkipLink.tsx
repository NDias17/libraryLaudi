/** Primeira paragem do teclado; o destino é o `<main id="conteudo">`. */
export default function SkipLink() {
    return (
        <a
            href="#conteudo"
            className="lm-btn lm-btn-danger sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-5 focus:py-3"
        >
            Saltar para o conteúdo
        </a>
    );
}

import { Head } from '@inertiajs/react';
import { PdfPageViewer } from '../../spike/pdfjs/PdfPageViewer';

interface PdfTestProps {
    ebook: string;
    page: number;
    pageUrl: string;
}

export default function PdfTest({ ebook, page, pageUrl }: PdfTestProps) {
    return (
        <>
            <Head title="Spike PDF.js" />

            <main className="mx-auto max-w-4xl px-4 py-6">
                <header className="mb-4">
                    <h1 className="text-xl font-semibold text-gray-900">
                        Spike PDF.js
                    </h1>
                    <p className="mt-1 text-sm text-gray-700">
                        Ebook <code>{ebook}</code>, página {page}.
                    </p>
                    <p className="mt-1 text-xs text-gray-500">
                        Protótipo disponível apenas em ambientes local e
                        testing. A página é servida pela rota{' '}
                        <code>leitor.pagina</code>, com as regras de
                        autorização, degustação e cache da Issue #26.
                    </p>
                </header>

                <PdfPageViewer key={pageUrl} pageUrl={pageUrl} />
            </main>
        </>
    );
}

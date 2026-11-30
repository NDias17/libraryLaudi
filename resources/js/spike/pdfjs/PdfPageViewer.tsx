import { TextLayer } from 'pdfjs-dist';
import React, { useEffect, useRef, useState } from 'react';
import { usePdfPage } from './usePdfPage';

interface ResourceSizes {
    pdfBytes?: number;
    workerBytes?: number;
}

const formatMs = (value?: number): string =>
    typeof value === 'number' ? `${value.toFixed(0)} ms` : '—';

const formatBytes = (value?: number): string =>
    typeof value === 'number' && value > 0
        ? `${(value / 1024).toFixed(1)} KB`
        : '—';

const resourceSize = (entry?: PerformanceResourceTiming): number | undefined =>
    entry
        ? entry.encodedBodySize || entry.transferSize || undefined
        : undefined;

function readResourceSizes(pageUrl: string): ResourceSizes {
    if (typeof performance === 'undefined') {
        return {};
    }

    const entries = performance.getEntriesByType(
        'resource',
    ) as PerformanceResourceTiming[];
    const pdfEntry = entries.find(
        (entry) => entry.name === pageUrl || entry.name.endsWith(pageUrl),
    );
    const workerEntry = entries.find((entry) =>
        /pdf\.worker/i.test(entry.name),
    );

    return {
        pdfBytes: resourceSize(pdfEntry),
        workerBytes: resourceSize(workerEntry),
    };
}

const viewerStyles = `
.pdf-spike-page {
  position: relative;
  margin: 0 auto;
  background: #fff;
  box-shadow: 0 1px 4px rgba(42, 28, 19, 0.18);
}
.pdf-spike-page canvas {
  display: block;
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
}
.pdf-spike-text-layer {
  position: absolute;
  inset: 0;
  z-index: 1;
  overflow: hidden;
  line-height: 1;
  text-align: initial;
  letter-spacing: normal;
  word-spacing: normal;
  text-size-adjust: none;
  forced-color-adjust: none;
  transform-origin: 0 0;
  user-select: text;
  -webkit-user-select: text;
  -webkit-touch-callout: default;
  --min-font-size: 1;
  --text-scale-factor: calc(var(--total-scale-factor) * var(--min-font-size));
  --min-font-size-inv: calc(1 / var(--min-font-size));
}
.pdf-spike-text-layer span {
  position: absolute;
  color: transparent;
  white-space: pre;
  cursor: text;
  transform-origin: 0% 0%;
  --font-height: 0;
  font-size: calc(var(--text-scale-factor) * var(--font-height));
  --scale-x: 1;
  --rotate: 0deg;
  transform: rotate(var(--rotate)) scaleX(var(--scale-x))
    scale(var(--min-font-size-inv));
}
.pdf-spike-text-layer ::selection {
  background: rgba(81, 59, 45, 0.28);
}
`;

export const PdfPageViewer: React.FC<{
    pageUrl: string;
    className?: string;
}> = ({ pageUrl, className }) => {
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const textLayerRef = useRef<HTMLDivElement | null>(null);
    const { loading, error, page, viewport, textContent, metrics, reload } =
        usePdfPage(pageUrl);

    const [renderMs, setRenderMs] = useState<number | null>(null);
    const [textLayerMs, setTextLayerMs] = useState<number | null>(null);
    const [renderError, setRenderError] = useState<Error | null>(null);
    const [textLayerError, setTextLayerError] = useState<Error | null>(null);
    const [resources, setResources] = useState<ResourceSizes>({});

    useEffect(() => {
        if (!page || !viewport || !canvasRef.current) {
            return;
        }

        let cancelled = false;
        const canvas = canvasRef.current;
        const pixelRatio = window.devicePixelRatio || 1;

        canvas.width = Math.floor(viewport.width * pixelRatio);
        canvas.height = Math.floor(viewport.height * pixelRatio);
        canvas.style.width = `${viewport.width}px`;
        canvas.style.height = `${viewport.height}px`;

        setRenderMs(null);
        setRenderError(null);

        const startedAt = performance.now();
        const task = page.render({
            canvas,
            viewport,
            transform:
                pixelRatio === 1
                    ? undefined
                    : [pixelRatio, 0, 0, pixelRatio, 0, 0],
        });

        task.promise
            .then(() => {
                if (!cancelled) {
                    setRenderMs(performance.now() - startedAt);
                }
            })
            .catch((reason: unknown) => {
                if (cancelled) {
                    return;
                }
                if (
                    reason instanceof Error &&
                    reason.name === 'RenderingCancelledException'
                ) {
                    return;
                }
                setRenderError(
                    reason instanceof Error
                        ? reason
                        : new Error('Falha ao renderizar a página.'),
                );
            });

        return () => {
            cancelled = true;
            task.cancel();
        };
    }, [page, viewport]);

    useEffect(() => {
        if (!page || !viewport || !textLayerRef.current) {
            return;
        }

        let cancelled = false;
        const container = textLayerRef.current;

        container.replaceChildren();
        container.style.setProperty(
            '--total-scale-factor',
            String(viewport.scale * (viewport.userUnit || 1)),
        );
        container.style.setProperty('--scale-round-x', '1px');
        container.style.setProperty('--scale-round-y', '1px');

        setTextLayerMs(null);
        setTextLayerError(null);

        const startedAt = performance.now();
        const textLayer = new TextLayer({
            textContentSource: textContent ?? page.streamTextContent(),
            container,
            viewport,
        });

        textLayer
            .render()
            .then(() => {
                if (!cancelled) {
                    setTextLayerMs(performance.now() - startedAt);
                }
            })
            .catch((reason: unknown) => {
                if (cancelled) {
                    return;
                }
                setTextLayerError(
                    reason instanceof Error
                        ? reason
                        : new Error('Falha ao preparar a camada de texto.'),
                );
            });

        return () => {
            cancelled = true;
            textLayer.cancel();
            container.replaceChildren();
        };
    }, [page, viewport, textContent]);

    useEffect(() => {
        if (renderMs === null) {
            return;
        }

        const timer = window.setTimeout(() => {
            setResources(readResourceSizes(pageUrl));
        }, 0);

        return () => window.clearTimeout(timer);
    }, [renderMs, textLayerMs, pageUrl]);

    if (loading) {
        return (
            <p className="text-sm text-gray-700">A carregar o documento PDF…</p>
        );
    }

    if (error) {
        return (
            <div className="rounded border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                <p className="font-semibold">
                    Não foi possível carregar a página.
                </p>
                <p className="mt-1">{error.message}</p>
                <button
                    type="button"
                    className="mt-3 rounded bg-red-900 px-3 py-1.5 text-white"
                    onClick={reload}
                >
                    Tentar novamente
                </button>
            </div>
        );
    }

    if (!viewport) {
        return <p className="text-sm text-gray-700">Página indisponível.</p>;
    }

    return (
        <div className={className}>
            <style>{viewerStyles}</style>

            {renderError && (
                <div className="mb-3 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-900">
                    <p className="font-semibold">
                        Falha ao renderizar o canvas.
                    </p>
                    <p className="mt-1">{renderError.message}</p>
                </div>
            )}

            {textLayerError && (
                <div className="mb-3 rounded border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                    A camada de texto não pôde ser preparada. A página continua
                    visível, mas a selecção de texto pode não funcionar.
                </div>
            )}

            <div
                className="pdf-spike-page"
                style={{ width: viewport.width, height: viewport.height }}
                role="document"
                aria-label="Página PDF"
            >
                <canvas ref={canvasRef} aria-hidden="true" />
                <div
                    ref={textLayerRef}
                    className="pdf-spike-text-layer"
                    data-text-layer="true"
                />
            </div>

            <section
                aria-label="Medições do carregamento"
                className="mt-4 rounded border border-gray-200 bg-white p-3 text-sm"
            >
                <h2 className="font-semibold text-gray-900">Medições</h2>
                <dl className="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-gray-700">
                    <dt>Documento</dt>
                    <dd>{formatMs(metrics.documentMs)}</dd>
                    <dt>Obtenção da página</dt>
                    <dd>{formatMs(metrics.pageMs)}</dd>
                    <dt>Renderização</dt>
                    <dd>{formatMs(renderMs ?? undefined)}</dd>
                    <dt>Camada de texto</dt>
                    <dd>{formatMs(textLayerMs ?? undefined)}</dd>
                    <dt>PDF transferido</dt>
                    <dd>{formatBytes(resources.pdfBytes)}</dd>
                    <dt>Worker PDF.js</dt>
                    <dd>{formatBytes(resources.workerBytes)}</dd>
                </dl>
                <button
                    type="button"
                    className="mt-3 rounded border border-gray-300 px-3 py-1.5 text-gray-800"
                    onClick={reload}
                >
                    Repetir medição
                </button>
            </section>
        </div>
    );
};

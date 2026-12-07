import type { SeoData } from '@/types/seo';
import { Head } from '@inertiajs/react';

export default function Seo({ seo }: { seo: SeoData }) {
    return (
        <Head>
            <title>{seo.title}</title>
            <meta name="description" content={seo.description} />
            {/*
                O `<meta name="robots">` é emitido pelo `app.blade.php` a partir
                desta mesma prop, incluindo nas páginas privadas que não passam
                por SSR. Emitir aqui também duplicava a meta no `<head>`.
            */}
            <link rel="canonical" href={seo.canonical} />

            <meta property="og:site_name" content={seo.site_name} />
            <meta property="og:type" content={seo.type} />
            <meta property="og:title" content={seo.title} />
            <meta property="og:description" content={seo.description} />
            <meta property="og:url" content={seo.canonical} />
            {seo.image !== null && (
                <meta property="og:image" content={seo.image} />
            )}

            <meta name="twitter:card" content="summary_large_image" />
            <meta name="twitter:title" content={seo.title} />
            <meta name="twitter:description" content={seo.description} />
            {seo.image !== null && (
                <meta name="twitter:image" content={seo.image} />
            )}

            {seo.json_ld_html !== null && (
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{ __html: seo.json_ld_html }}
                />
            )}
        </Head>
    );
}

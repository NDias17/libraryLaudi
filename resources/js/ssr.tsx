import { createInertiaApp, type ResolvedComponent } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import ReactDOMServer from 'react-dom/server';

const appName = import.meta.env.VITE_APP_NAME || 'Laudi Maison';

createServer(
    (page) =>
        createInertiaApp({
            page,
            render: ReactDOMServer.renderToString,
            // O `SeoData` já inclui o nome do site nos títulos das páginas
            // públicas; só as páginas sem `Seo` recebem o sufixo.
            title: (title) =>
                title.includes(appName) ? title : `${title} - ${appName}`,
            resolve: (name) =>
                resolvePageComponent(
                    `./Pages/${name}.tsx`,
                    import.meta.glob<{ default: ResolvedComponent }>(
                        './Pages/**/*.tsx',
                    ),
                ).then((component) => component.default),
            setup({ App, props }) {
                return <App {...props} />;
            },
        }),
    {
        host: process.env.INERTIA_SSR_HOST ?? '127.0.0.1',
        port: 13714,
        // Em produção há 2 vCPUs; um único processo Node serializa todos os
        // renders SSR. O cluster usa os workers disponíveis no contentor.
        cluster: process.env.INERTIA_SSR_CLUSTER === 'true',
    },
);

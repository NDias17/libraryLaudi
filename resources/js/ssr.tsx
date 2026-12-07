import { createInertiaApp, type ResolvedComponent } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import ReactDOMServer from 'react-dom/server';
import { route as ziggyRoute } from 'ziggy-js';

const appName = import.meta.env.VITE_APP_NAME || 'Laudi Maison';

createServer(
    (page) => {
        // `@routes` não corre dentro do processo Node; a configuração do Ziggy
        // chega pelas props partilhadas e é aplicada antes do primeiro render.
        const ziggy = (page.props as { ziggy?: Record<string, unknown> }).ziggy;

        globalThis.route = ((
            name: string,
            params?: unknown,
            absolute?: boolean,
        ) =>
            ziggyRoute(
                name,
                params as never,
                absolute,
                ziggy as never,
            )) as typeof ziggyRoute;

        return createInertiaApp({
            page,
            render: ReactDOMServer.renderToString,
            title: (title) => `${title} - ${appName}`,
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
        });
    },
    { host: process.env.INERTIA_SSR_HOST ?? '127.0.0.1', port: 13714 },
);

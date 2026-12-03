import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

export default function Welcome({ auth }: PageProps) {
    return (
        <>
            <Head title="Biblioteca de Ebooks" />

            <div className="min-h-screen bg-[#faf7f2] text-stone-900">
                <header className="mx-auto flex max-w-5xl items-center justify-between px-6 py-6">
                    <span className="text-lg font-semibold tracking-wide">
                        Laudi Maison
                    </span>

                    <nav className="flex items-center gap-4 text-sm">
                        {auth.user ? (
                            <Link
                                href={route('dashboard')}
                                className="rounded-md px-3 py-2 font-medium text-stone-700 transition hover:text-stone-950"
                            >
                                A minha conta
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href={route('login')}
                                    className="rounded-md px-3 py-2 font-medium text-stone-700 transition hover:text-stone-950"
                                >
                                    Entrar
                                </Link>
                                <Link
                                    href={route('register')}
                                    className="rounded-md bg-stone-900 px-4 py-2 font-medium text-white transition hover:bg-stone-700"
                                >
                                    Criar conta
                                </Link>
                            </>
                        )}
                    </nav>
                </header>

                <main className="mx-auto flex max-w-5xl flex-col justify-center px-6 py-24 sm:py-32">
                    <p className="mb-4 text-sm font-medium tracking-[0.2em] text-amber-700 uppercase">
                        Biblioteca de Ebooks
                    </p>
                    <h1 className="max-w-3xl text-4xl leading-tight font-semibold sm:text-6xl">
                        Beleza que se lê, página a página.
                    </h1>
                    <p className="mt-6 max-w-2xl text-lg leading-relaxed text-stone-600">
                        Ebooks de maquilhagem da Laudi Maison, para ler
                        directamente no telemóvel. Descobre os livros já
                        publicados na biblioteca.
                    </p>

                    <div className="mt-10 flex flex-wrap gap-3">
                        <Link
                            href={route('biblioteca.index')}
                            className="rounded-md bg-stone-900 px-5 py-3 font-medium text-white transition hover:bg-stone-700"
                        >
                            Explorar biblioteca
                        </Link>
                        <Link
                            href={
                                auth.user
                                    ? route('dashboard')
                                    : route('register')
                            }
                            className="rounded-md border border-stone-300 px-5 py-3 font-medium text-stone-800 transition hover:border-stone-500"
                        >
                            {auth.user
                                ? 'Ir para a minha conta'
                                : 'Começar agora'}
                        </Link>
                        {!auth.user && (
                            <Link
                                href={route('login')}
                                className="rounded-md px-5 py-3 font-medium text-stone-700 transition hover:text-stone-950"
                            >
                                Já tenho conta
                            </Link>
                        )}
                    </div>
                </main>
            </div>
        </>
    );
}

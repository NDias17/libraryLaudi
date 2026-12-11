import type {
    PublicContent,
    PublicNavigation,
    PublicSite,
} from '@/types/public';
import { Link } from '@inertiajs/react';

interface SiteFooterProps {
    site: PublicSite;
    navigation: PublicNavigation;
    content: PublicContent;
    provisional: boolean;
}

export default function SiteFooter({
    site,
    navigation,
    content,
    provisional,
}: SiteFooterProps) {
    const instagram = content['landing.footer.instagram_url'];
    const tiktok = content['landing.footer.tiktok_url'];
    const whatsapp = content['landing.footer.whatsapp_url'];

    return (
        <footer className="bg-[#EFDFC6] px-4 pt-14 pb-10 sm:px-6 lg:px-8">
            <div className="mx-auto max-w-7xl">
                <div className="grid gap-10 border-b border-[#513B2D]/15 pb-12 md:grid-cols-12">
                    <div className="md:col-span-5">
                        <Link
                            href={navigation.home}
                            className="font-landing-display block text-xl font-semibold text-[#513B2D]"
                        >
                            {site.name}
                        </Link>
                        <p className="font-landing-ui mt-3 max-w-sm text-sm leading-6 text-[#2A1C13]/70">
                            {content['landing.footer.description']}
                        </p>
                    </div>

                    <div className="md:col-span-2">
                        <h2 className="font-landing-ui text-[11px] font-bold tracking-[0.08em] text-[#513B2D] uppercase">
                            Biblioteca
                        </h2>
                        <ul className="mt-4 space-y-3">
                            <li>
                                <a
                                    href={`${navigation.home}#biblioteca`}
                                    className="font-landing-ui text-[13px] font-medium text-[#2A1C13]/70 transition hover:text-[#513B2D]"
                                >
                                    Livros em destaque
                                </a>
                            </li>
                            <li>
                                <Link
                                    href={navigation.library}
                                    className="font-landing-ui text-[13px] font-medium text-[#2A1C13]/70 transition hover:text-[#513B2D]"
                                >
                                    Catálogo
                                </Link>
                            </li>
                            <li>
                                <a
                                    href={`${navigation.home}#como-funciona`}
                                    className="font-landing-ui text-[13px] font-medium text-[#2A1C13]/70 transition hover:text-[#513B2D]"
                                >
                                    Como funciona
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div className="md:col-span-2">
                        <h2 className="font-landing-ui text-[11px] font-bold tracking-[0.08em] text-[#513B2D] uppercase">
                            Ajuda
                        </h2>
                        <ul className="mt-4 space-y-3">
                            <li>
                                <a
                                    href={`${navigation.home}#contacto`}
                                    className="font-landing-ui text-[13px] font-medium text-[#2A1C13]/70 transition hover:text-[#513B2D]"
                                >
                                    Contacto
                                </a>
                            </li>
                            <li>
                                <Link
                                    href={
                                        navigation.account === navigation.login
                                            ? navigation.login
                                            : navigation.account
                                    }
                                    className="font-landing-ui text-[13px] font-medium text-[#2A1C13]/70 transition hover:text-[#513B2D]"
                                >
                                    {navigation.account === navigation.login
                                        ? 'Entrar'
                                        : 'A minha conta'}
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div className="md:col-span-3">
                        <h2 className="font-landing-ui text-[11px] font-bold tracking-[0.08em] text-[#513B2D] uppercase">
                            Legal
                        </h2>
                        <ul className="mt-4 space-y-3">
                            <li>
                                <a
                                    href={content['landing.footer.legal_url']}
                                    className="font-landing-ui text-[13px] font-medium text-[#2A1C13]/70 transition hover:text-[#513B2D]"
                                >
                                    {content['landing.footer.legal_label']}
                                </a>
                            </li>
                            <li>
                                <a
                                    href={content['landing.footer.privacy_url']}
                                    className="font-landing-ui text-[13px] font-medium text-[#2A1C13]/70 transition hover:text-[#513B2D]"
                                >
                                    {content['landing.footer.privacy_label']}
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div className="flex flex-col items-center justify-between gap-4 pt-8 md:flex-row">
                    <p className="font-landing-ui text-sm text-[#2A1C13]/70">
                        {content['landing.footer.copyright']}
                    </p>

                    {(instagram !== null ||
                        tiktok !== null ||
                        whatsapp !== null) && (
                        <div className="flex items-center gap-5">
                            {instagram !== null && (
                                <a
                                    href={instagram}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="font-landing-ui text-sm font-medium text-[#513B2D] underline-offset-4 hover:underline"
                                >
                                    Instagram
                                </a>
                            )}
                            {tiktok !== null && (
                                <a
                                    href={tiktok}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="font-landing-ui text-sm font-medium text-[#513B2D] underline-offset-4 hover:underline"
                                >
                                    TikTok
                                </a>
                            )}
                            {whatsapp !== null && (
                                <a
                                    href={whatsapp}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="font-landing-ui text-sm font-medium text-[#513B2D] underline-offset-4 hover:underline"
                                >
                                    WhatsApp
                                </a>
                            )}
                        </div>
                    )}
                </div>

                {provisional && (
                    <p className="font-landing-ui mt-8 border-t border-[#513B2D]/15 pt-6 text-center text-xs leading-5 text-[#2A1C13]/75">
                        Conteúdo provisório: copy, contactos, preços, imagens e
                        textos legais aguardam validação da Laura.
                    </p>
                )}
            </div>
        </footer>
    );
}

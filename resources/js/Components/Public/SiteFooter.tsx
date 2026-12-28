import BrandMark from '@/Components/ui/BrandMark';
import type {
    PublicContent,
    PublicNavigation,
    PublicSite,
} from '@/types/public';
import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

interface SiteFooterProps {
    site: PublicSite;
    navigation: PublicNavigation;
    content: PublicContent;
    provisional: boolean;
    isAuthenticated: boolean;
    variant?: 'full' | 'compact';
}

const footerLinkClass =
    'lm-press inline-flex min-h-11 items-center text-[15px] text-white hover:text-pessego hover:underline hover:underline-offset-4';

function FooterHeading({ children }: { children: ReactNode }) {
    return (
        <strong className="text-pessego text-[15px] font-bold">
            {children}
        </strong>
    );
}

export default function SiteFooter({
    site,
    navigation,
    content,
    provisional,
    isAuthenticated,
    variant = 'full',
}: SiteFooterProps) {
    const instagram = content['landing.footer.instagram_url'];
    const whatsapp = content['landing.footer.whatsapp_url'];
    const contactNumber = content['landing.contact.whatsapp_number'];
    const supportEmail = content['landing.contact.email'].trim();
    const contactWhatsapp =
        contactNumber !== null && contactNumber.trim() !== ''
            ? `https://wa.me/${contactNumber.replace(/\D/g, '')}`
            : null;

    if (variant === 'compact') {
        return (
            <footer className="bg-ameixa px-5 py-8 text-white md:px-10">
                <div className="mx-auto flex max-w-[1440px] flex-wrap items-center justify-between gap-4">
                    <Link
                        href={navigation.home}
                        className="lm-press inline-flex min-h-11 items-center"
                    >
                        <BrandMark
                            tone="light"
                            name={site.name}
                            className="text-[19px]"
                        />
                    </Link>
                    <span className="text-[15px] text-white/90">
                        {supportEmail !== '' && (
                            <>
                                <a
                                    href={`mailto:${supportEmail}`}
                                    className="hover:text-pessego text-white underline underline-offset-4"
                                >
                                    {supportEmail}
                                </a>
                                {(contactWhatsapp !== null ||
                                    content[
                                        'landing.contact.location'
                                    ].trim() !== '') && (
                                    <span aria-hidden="true"> · </span>
                                )}
                            </>
                        )}
                        {contactWhatsapp !== null ? (
                            <a
                                href={contactWhatsapp}
                                target="_blank"
                                rel="noreferrer"
                                className="hover:text-pessego text-white underline underline-offset-4"
                            >
                                {content['landing.contact.whatsapp_label']}
                            </a>
                        ) : supportEmail === '' ? (
                            content['landing.contact.pending_label']
                        ) : null}
                        {contactWhatsapp !== null &&
                            content['landing.contact.location'].trim() !==
                                '' && <span aria-hidden="true"> · </span>}
                        {content['landing.contact.location'].trim() !== '' && (
                            <span>{content['landing.contact.location']}</span>
                        )}
                        .
                    </span>
                    <span className="flex flex-wrap items-center text-[15px]">
                        <a
                            href={content['landing.footer.legal_url']}
                            className={footerLinkClass}
                        >
                            {content['landing.footer.legal_label']}
                        </a>
                        <span aria-hidden="true" className="pr-1">
                            ,
                        </span>
                        <a
                            href={content['landing.footer.privacy_url']}
                            className={footerLinkClass}
                        >
                            {content['landing.footer.privacy_label']}
                        </a>
                    </span>
                </div>
                {provisional && (
                    <p className="mx-auto mt-6 max-w-[1440px] border-t border-white/15 pt-5 text-center text-xs leading-5 text-white/75">
                        Conteúdo provisório: copy, contactos, preços, imagens e
                        textos legais aguardam validação da Laura.
                    </p>
                )}
            </footer>
        );
    }

    return (
        <footer className="bg-ameixa px-5 py-10 text-white md:px-16 md:py-[72px]">
            <div className="mx-auto flex max-w-[1440px] flex-col gap-7">
                <div className="flex flex-wrap justify-between gap-8">
                    <div className="flex max-w-[320px] flex-col gap-3">
                        <Link
                            href={navigation.home}
                            className="lm-press inline-flex min-h-11 items-center"
                        >
                            <BrandMark
                                tone="light"
                                name={site.name}
                                className="text-[21px]"
                            />
                        </Link>
                        <span className="text-[15px] leading-6 text-white/90">
                            {content['landing.footer.description']}
                        </span>
                    </div>

                    <nav
                        aria-label="Biblioteca"
                        className="flex flex-col gap-0.5"
                    >
                        <FooterHeading>Biblioteca</FooterHeading>
                        <Link
                            href={navigation.library}
                            className={footerLinkClass}
                        >
                            Explorar biblioteca
                        </Link>
                        {isAuthenticated ? (
                            navigation.account_native ? (
                                <a
                                    href={navigation.account}
                                    className={footerLinkClass}
                                >
                                    {navigation.account_label}
                                </a>
                            ) : (
                                <Link
                                    href={navigation.account}
                                    className={footerLinkClass}
                                >
                                    {navigation.account_label}
                                </Link>
                            )
                        ) : (
                            <Link
                                href={navigation.register}
                                className={footerLinkClass}
                            >
                                Criar conta
                            </Link>
                        )}
                    </nav>

                    <nav aria-label="Ajuda" className="flex flex-col gap-0.5">
                        <FooterHeading>Ajuda</FooterHeading>
                        <a
                            href={`${navigation.home}#como`}
                            className={footerLinkClass}
                        >
                            Como funciona
                        </a>
                        <a
                            href={`${navigation.home}#faq`}
                            className={footerLinkClass}
                        >
                            Perguntas frequentes
                        </a>
                        <a
                            href={`${navigation.home}#contacto`}
                            className={footerLinkClass}
                        >
                            Contacto
                        </a>
                        {supportEmail !== '' && (
                            <a
                                href={`mailto:${supportEmail}`}
                                className={footerLinkClass}
                            >
                                {supportEmail}
                            </a>
                        )}
                    </nav>

                    <nav aria-label="Legal" className="flex flex-col gap-0.5">
                        <FooterHeading>Legal</FooterHeading>
                        <a
                            href={content['landing.footer.legal_url']}
                            className={footerLinkClass}
                        >
                            {content['landing.footer.legal_label']}
                        </a>
                        <a
                            href={content['landing.footer.privacy_url']}
                            className={footerLinkClass}
                        >
                            {content['landing.footer.privacy_label']}
                        </a>
                    </nav>
                </div>

                <div className="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                    <span className="text-sm text-white/85">
                        {content['landing.footer.copyright']}
                    </span>
                    {(instagram !== null || whatsapp !== null) && (
                        <div className="flex items-center gap-5">
                            {instagram !== null && (
                                <a
                                    href={instagram}
                                    target="_blank"
                                    rel="noreferrer"
                                    className={footerLinkClass}
                                >
                                    Instagram
                                </a>
                            )}
                            {whatsapp !== null && (
                                <a
                                    href={whatsapp}
                                    target="_blank"
                                    rel="noreferrer"
                                    className={footerLinkClass}
                                >
                                    WhatsApp
                                </a>
                            )}
                        </div>
                    )}
                </div>

                {provisional && (
                    <p className="border-t border-white/15 pt-6 text-center text-xs leading-5 text-white/75">
                        Conteúdo provisório: copy, contactos, preços, imagens e
                        textos legais aguardam validação da Laura.
                    </p>
                )}
            </div>
        </footer>
    );
}

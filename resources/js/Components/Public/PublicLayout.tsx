import FlashToast from '@/Components/FlashToast';
import SiteFooter from '@/Components/Public/SiteFooter';
import SiteHeader from '@/Components/Public/SiteHeader';
import type {
    PublicContent,
    PublicNavigation,
    PublicSite,
} from '@/types/public';
import type { PropsWithChildren } from 'react';

interface PublicLayoutProps {
    site: PublicSite;
    navigation: PublicNavigation;
    content: PublicContent;
    isAuthenticated: boolean;
    provisional: boolean;
    hasMobileBar?: boolean;
}

export default function PublicLayout({
    site,
    navigation,
    content,
    isAuthenticated,
    provisional,
    hasMobileBar = false,
    children,
}: PropsWithChildren<PublicLayoutProps>) {
    return (
        <div
            className={`font-landing-ui min-h-screen bg-[#F9F5E9] text-[#2A1C13] antialiased ${
                hasMobileBar ? 'public-mobile-bar' : ''
            }`}
        >
            <a
                href="#conteudo"
                className="sr-only rounded-md bg-[#513B2D] px-4 py-3 text-[#F9F5E9] focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-[60]"
            >
                Saltar para o conteúdo
            </a>

            <SiteHeader
                site={site}
                navigation={navigation}
                isAuthenticated={isAuthenticated}
            />

            <FlashToast />

            <main id="conteudo" className="lm-enter">
                {children}
            </main>

            <SiteFooter
                site={site}
                navigation={navigation}
                content={content}
                provisional={provisional}
            />
        </div>
    );
}

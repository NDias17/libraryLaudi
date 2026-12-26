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
    headerVariant?: 'landing' | 'default';
    headerWide?: boolean;
    footerVariant?: 'full' | 'compact' | 'none';
}

export default function PublicLayout({
    site,
    navigation,
    content,
    isAuthenticated,
    provisional,
    hasMobileBar = false,
    headerVariant = 'default',
    headerWide = false,
    footerVariant = 'full',
    children,
}: PropsWithChildren<PublicLayoutProps>) {
    return (
        <div
            className={`text-ameixa min-h-screen bg-white font-sans antialiased ${
                hasMobileBar ? 'public-mobile-bar' : ''
            }`}
        >
            <div className="flex min-h-screen flex-col">
                <a
                    href="#conteudo"
                    className="bg-ameixa sr-only rounded-full px-4 py-3 text-white focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-[60]"
                >
                    Saltar para o conteúdo
                </a>

                <SiteHeader
                    site={site}
                    navigation={navigation}
                    isAuthenticated={isAuthenticated}
                    variant={headerVariant}
                    wide={headerWide}
                />

                <FlashToast />

                <main id="conteudo" className="lm-enter flex-1">
                    {children}
                </main>

                {footerVariant !== 'none' && (
                    <SiteFooter
                        site={site}
                        navigation={navigation}
                        content={content}
                        provisional={provisional}
                        isAuthenticated={isAuthenticated}
                        variant={footerVariant}
                    />
                )}
            </div>
        </div>
    );
}

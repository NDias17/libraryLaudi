import PublicLayout from '@/Components/Public/PublicLayout';
import Seo from '@/Components/Seo';
import type { PageProps } from '@/types';
import type {
    PublicContent,
    PublicNavigation,
    PublicSite,
} from '@/types/public';
import type { SeoData } from '@/types/seo';
import '../../../css/landing.css';

type LegalProps = PageProps<{
    site: PublicSite;
    content: PublicContent;
    navigation: PublicNavigation;
    provisional: boolean;
    title: string;
    body: string;
    seo: SeoData;
}>;

export default function Show({
    auth,
    body,
    content,
    navigation,
    provisional,
    seo,
    site,
    title,
}: LegalProps) {
    return (
        <PublicLayout
            site={site}
            navigation={navigation}
            content={content}
            isAuthenticated={auth.user !== null}
            provisional={provisional}
        >
            <Seo seo={seo} />

            <div className="mx-auto max-w-3xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
                <p className="font-landing-ui text-[11px] font-bold tracking-[0.18em] text-[#513B2D] uppercase">
                    Informação legal
                </p>
                <h1 className="font-landing-display mt-3 text-3xl font-semibold text-[#513B2D] sm:text-4xl">
                    {title}
                </h1>
                <p className="font-landing-editorial mt-6 text-lg leading-8 whitespace-pre-line text-[#2A1C13]/80">
                    {body}
                </p>
            </div>
        </PublicLayout>
    );
}

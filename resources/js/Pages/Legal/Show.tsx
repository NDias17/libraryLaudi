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
    const heading = title === 'Privacidade' ? 'Política de privacidade' : title;

    return (
        <PublicLayout
            site={site}
            navigation={navigation}
            content={content}
            isAuthenticated={auth.user !== null}
            provisional={provisional}
            footerVariant="compact"
        >
            <Seo seo={seo} />

            <div className="mx-auto flex w-full max-w-[720px] flex-col gap-5 px-5 py-10 md:px-10 md:py-10">
                <h1 className="font-display text-ameixa m-0 text-[30px] leading-[1.1] font-bold tracking-[-0.01em] md:text-[40px]">
                    {heading}
                </h1>
                <div className="bg-rubor text-ameixa rounded-2xl p-[18px]">
                    <strong>Texto em preparação.</strong>
                    <br />O conteúdo legal é fornecido e aprovado antes da
                    publicação.
                </div>
                <p className="text-secundario m-0 text-base leading-7 whitespace-pre-line">
                    {body}
                </p>
            </div>
        </PublicLayout>
    );
}

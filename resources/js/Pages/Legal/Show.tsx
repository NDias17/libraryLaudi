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
    published: boolean;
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
            footerVariant="compact"
        >
            <Seo seo={seo} />

            <article className="mx-auto flex w-full max-w-[760px] flex-col gap-6 px-5 py-10 md:px-10 md:py-14">
                <h1 className="font-display text-ameixa m-0 text-[30px] leading-[1.1] font-bold tracking-[-0.01em] md:text-[40px]">
                    {title}
                </h1>

                {provisional && (
                    <aside
                        className="bg-rubor text-ameixa rounded-2xl p-[18px]"
                        aria-label="Aviso sobre conteúdo provisório"
                    >
                        <strong>Conteúdo em preparação.</strong>
                        <p className="m-0 mt-2">
                            Esta informação ainda não está publicada como
                            versão final. Para esclarecimentos, utiliza os
                            canais oficiais da Laudi Maison.
                        </p>
                    </aside>
                )}

                <div className="text-secundario whitespace-pre-line text-base leading-7">
                    {body}
                </div>
            </article>
        </PublicLayout>
    );
}

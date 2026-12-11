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

function InlineText({ text }: { text: string }) {
    const parts = text.split(/(\*\*[^*]+\*\*|\[[^\]]+\]\([^)]+\))/g);

    return (
        <>
            {parts.map((part, index) => {
                const bold = part.match(/^\*\*([^*]+)\*\*$/);

                if (bold !== null) {
                    return (
                        <strong key={index} className="font-semibold">
                            {bold[1]}
                        </strong>
                    );
                }

                const link = part.match(/^\[([^\]]+)\]\(([^)]+)\)$/);

                if (link === null) {
                    return part;
                }

                const external = link[2].startsWith('http');

                return (
                    <a
                        key={index}
                        href={link[2]}
                        target={external ? '_blank' : undefined}
                        rel={external ? 'noreferrer' : undefined}
                        className="font-medium text-[#513B2D] underline underline-offset-4"
                    >
                        {link[1]}
                    </a>
                );
            })}
        </>
    );
}

function LegalBody({ body }: { body: string }) {
    const blocks = body
        .split(/\n\s*\n/)
        .map((block) => block.trim())
        .filter((block) => block !== '');

    return (
        <div className="font-landing-editorial mt-6 space-y-6 text-lg leading-8 text-[#2A1C13]/80">
            {blocks.map((block, index) => {
                const heading = block.match(/^##\s+(.+)$/);

                if (heading !== null) {
                    return (
                        <h2
                            key={index}
                            className="font-landing-display pt-2 text-2xl font-semibold text-[#513B2D]"
                        >
                            <InlineText text={heading[1]} />
                        </h2>
                    );
                }

                const lines = block.split('\n');
                const unordered = lines.every((line) => /^[-*]\s+/.test(line));
                const ordered = lines.every((line) => /^\d+\.\s+/.test(line));

                if (unordered || ordered) {
                    const items = lines.map((line) =>
                        line.replace(/^([-*]|\d+\.)\s+/, ''),
                    );

                    return ordered ? (
                        <ol key={index} className="list-decimal space-y-2 pl-6">
                            {items.map((item, itemIndex) => (
                                <li key={itemIndex}>
                                    <InlineText text={item} />
                                </li>
                            ))}
                        </ol>
                    ) : (
                        <ul key={index} className="list-disc space-y-2 pl-6">
                            {items.map((item, itemIndex) => (
                                <li key={itemIndex}>
                                    <InlineText text={item} />
                                </li>
                            ))}
                        </ul>
                    );
                }

                return (
                    <p key={index} className="whitespace-pre-line">
                        <InlineText text={block} />
                    </p>
                );
            })}
        </div>
    );
}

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
                <LegalBody body={body} />
            </div>
        </PublicLayout>
    );
}

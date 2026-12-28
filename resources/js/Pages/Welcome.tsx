import BookCover from '@/Components/Public/BookCover';
import PublicLayout from '@/Components/Public/PublicLayout';
import RatingSummary from '@/Components/Reviews/RatingSummary';
import Stars from '@/Components/Reviews/Stars';
import Seo from '@/Components/Seo';
import BrandMark from '@/Components/ui/BrandMark';
import type { PageProps } from '@/types';
import type {
    FeaturedBook,
    PublicContent,
    PublicMedia,
    PublicNavigation,
    PublicSite,
} from '@/types/public';
import type { LandingTestimonial } from '@/types/reviews';
import type { SeoData } from '@/types/seo';
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import '../../css/landing.css';

type LandingProps = PageProps<{
    site: PublicSite;
    content: PublicContent;
    navigation: PublicNavigation;
    featuredBooks: FeaturedBook[];
    testimonials: LandingTestimonial[];
    sampleUrl: string;
    media: PublicMedia;
    provisional: boolean;
    seo: SeoData;
}>;

type ToneKey =
    'inicio' | 'notas' | 'streak' | 'medalhas' | 'amostra' | 'cupoes';

interface Tone {
    key: ToneKey;
    label: string;
    background: string;
    foreground: string;
    smear: string;
    dot: string;
}

const TONES: Tone[] = [
    {
        key: 'inicio',
        label: 'Início',
        background: '#C2185B',
        foreground: '#FFFFFF',
        smear: '#D63A75',
        dot: '#C2185B',
    },
    {
        key: 'notas',
        label: 'Notas',
        background: '#FFC2D4',
        foreground: '#2E0F33',
        smear: '#FFD6E2',
        dot: '#FFC2D4',
    },
    {
        key: 'streak',
        label: 'Streak',
        background: '#FF9A62',
        foreground: '#2E0F33',
        smear: '#FFB38A',
        dot: '#FF9A62',
    },
    {
        key: 'medalhas',
        label: 'Medalhas',
        background: '#FFE4EC',
        foreground: '#2E0F33',
        smear: '#FFC2D4',
        dot: '#FFE4EC',
    },
    {
        key: 'amostra',
        label: 'Amostra',
        background: '#2E0F33',
        foreground: '#FFFFFF',
        smear: '#4A1D52',
        dot: '#8E1244',
    },
    {
        key: 'cupoes',
        label: 'Cupões',
        background: '#FFFFFF',
        foreground: '#2E0F33',
        smear: '#FFE4EC',
        dot: '#FFFFFF',
    },
];

const NOTE_COLORS = [
    { label: 'Rosa', hex: '#FFC2D4' },
    { label: 'Pêssego', hex: '#FF9A62' },
    { label: 'Framboesa', hex: '#C2185B' },
    { label: 'Ameixa', hex: '#2E0F33' },
];

const MEDAL_NAMES = [
    'Cinco dias',
    'Dez dias',
    'Vinte dias',
    'Trinta dias',
    'Sessenta dias',
    'Cem dias',
    'Primeira página',
    'Primeiro livro',
    '100 páginas',
    '500 páginas',
];

const RIBBON_ITEMS = [
    'Notas na margem',
    'Sublinhados a cores',
    'Sequência de leitura',
    'Medalhas',
    'Amostra antes de comprar',
    'Acesso vitalício',
    'No telemóvel, sem instalar',
];

const SPINE_TONES = [
    { background: '#C2185B', foreground: '#FFFFFF' },
    { background: '#FF9A62', foreground: '#2E0F33' },
    { background: '#2E0F33', foreground: '#FFFFFF' },
    { background: '#FFC2D4', foreground: '#2E0F33' },
];

const SPINE_SIZES = [
    { width: 74, height: 300 },
    { width: 62, height: 262 },
    { width: 84, height: 322 },
    { width: 56, height: 280 },
];

const priceFormatter = new Intl.NumberFormat('pt-PT', {
    maximumFractionDigits: 0,
    useGrouping: 'always',
});

function formatPrice(value: number): string {
    return `${priceFormatter.format(value)} Kz`;
}

function formatPages(value: number): string {
    return `${value} ${value === 1 ? 'página' : 'páginas'}`;
}

function BookIcon({ className = '' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
        >
            <path d="M12 6c-3-2-6-2-9-1v13c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zM12 6v13" />
        </svg>
    );
}

function EyeIcon() {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
            className="flex-none"
        >
            <path d="M3 12s3-6 9-6 9 6 9 6-3 6-9 6-9-6-9-6zM12 10a2 2 0 100 4 2 2 0 000-4z" />
        </svg>
    );
}

function PlusIcon({ size = 18 }: { size?: number }) {
    return (
        <svg
            width={size}
            height={size}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
            className="flex-none"
        >
            <path d="M12 5v14M5 12h14" />
        </svg>
    );
}

function LockIcon({ className = '' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
        >
            <path d="M6 11h12v9H6zM9 11V8a3 3 0 016 0v3" />
        </svg>
    );
}

function ChatIcon({ className = '' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
        >
            <path d="M4 5h16v11H9l-5 4z" />
        </svg>
    );
}

function MailIcon({ className = '' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
        >
            <path d="M4 6h16v12H4zM4 7l8 6 8-6" />
        </svg>
    );
}

function PaletteShowcase({
    content,
    featuredBooks,
    media,
    sampleUrl,
    secondaryLabel,
    secondaryUrl,
}: {
    content: PublicContent;
    featuredBooks: FeaturedBook[];
    media: PublicMedia;
    sampleUrl: string;
    secondaryLabel: string;
    secondaryUrl: string;
}) {
    const [activeTone, setActiveTone] = useState<ToneKey>('inicio');
    const [marked, setMarked] = useState(false);
    const [noteColorIndex, setNoteColorIndex] = useState(1);
    const [pagesToday, setPagesToday] = useState(0);
    const [earnedMedals, setEarnedMedals] = useState<boolean[]>(() =>
        MEDAL_NAMES.map(() => false),
    );
    const [samplePage, setSamplePage] = useState(1);
    const [couponRevealed, setCouponRevealed] = useState(false);

    const tone = TONES.find((item) => item.key === activeTone) ?? TONES[0];
    const firstBook = featuredBooks[0] ?? null;
    const emptyStageTitle =
        content['landing.books.empty_message'].replace(/[.\s]+$/u, '').trim() ||
        'Laudi Maison';
    const sampleTitle = firstBook?.title ?? emptyStageTitle;
    const sampleOpen = samplePage < 3;
    const sampleProgress = Math.min(100, samplePage * 33.4);
    const streakMessage =
        pagesToday >= 5
            ? 'Dia cumprido. A sequência começou.'
            : 'de 5 páginas hoje';
    const noteColor = NOTE_COLORS[noteColorIndex];

    const toneHeading = (() => {
        switch (activeTone) {
            case 'notas':
                return 'Sublinha. Anota.';
            case 'streak':
                return 'Cinco páginas. Todos os dias.';
            case 'medalhas':
                return 'Colecciona medalhas.';
            case 'amostra':
                return content['landing.sample.title'];
            case 'cupoes':
                return 'Quem lê, ganha.';
            default:
                return content['landing.hero.title'];
        }
    })();

    return (
        <section
            aria-labelledby="landing-tone-title"
            className="relative box-border flex min-h-[620px] flex-col overflow-hidden px-4 pt-4 pb-4 md:min-h-[780px] md:px-16 md:pt-12 md:pb-7"
            style={{
                backgroundColor: tone.background,
                color: tone.foreground,
            }}
        >
            <svg
                key={tone.key}
                aria-hidden="true"
                viewBox="0 0 1200 800"
                preserveAspectRatio="none"
                className="lm-palette-smear pointer-events-none absolute inset-0 h-full w-full"
            >
                <path
                    d="M-80 640C180 520 260 700 520 540S760 160 1280 90"
                    fill="none"
                    stroke={tone.smear}
                    strokeWidth="190"
                    strokeLinecap="round"
                    pathLength="100"
                    strokeDasharray="100"
                />
            </svg>

            <div className="relative mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-3 md:gap-6">
                <div className="flex flex-1 flex-wrap items-center justify-center gap-4 md:gap-12">
                    <div className="flex min-w-0 flex-1 basis-[300px] flex-col items-start gap-3.5 md:gap-5">
                        {activeTone === 'inicio' && (
                            <>
                                <h1
                                    id="landing-tone-title"
                                    className="lm-hero-reveal font-display m-0 text-[44px] leading-[0.95] font-bold tracking-[-0.03em] md:text-[72px]"
                                    style={{ animationDelay: '70ms' }}
                                >
                                    {toneHeading}
                                </h1>
                                <p
                                    className="lm-hero-reveal lm-hero-reveal--soft m-0 max-w-[24em] text-[17px] leading-6 md:text-[20px] md:leading-7"
                                    style={{ animationDelay: '140ms' }}
                                >
                                    {content['landing.hero.body']}
                                </p>
                                <div
                                    className="lm-hero-reveal flex flex-col items-start gap-2 md:gap-5"
                                    style={{ animationDelay: '210ms' }}
                                >
                                    <a
                                        href={
                                            content['landing.hero.primary_url']
                                        }
                                        className="lm-press text-ameixa inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full border-2 border-white bg-white px-6 text-base font-bold hover:brightness-95 focus-visible:outline-white"
                                    >
                                        <BookIcon className="h-[18px] w-[18px] flex-none" />
                                        {content['landing.hero.primary_label']}
                                    </a>
                                    <a
                                        href="#livros"
                                        className="lm-press inline-flex min-h-11 items-center font-bold text-inherit underline-offset-4 hover:underline focus-visible:outline-white"
                                    >
                                        Saltar para os livros
                                    </a>
                                </div>
                                <a
                                    href={secondaryUrl}
                                    className="lm-hero-reveal lm-hero-reveal--soft lm-press inline-flex min-h-11 items-center text-[15px] font-bold text-inherit underline underline-offset-4 focus-visible:outline-white"
                                    style={{ animationDelay: '280ms' }}
                                >
                                    {secondaryLabel}
                                </a>
                            </>
                        )}

                        {activeTone === 'notas' && (
                            <>
                                <h1
                                    id="landing-tone-title"
                                    className="lm-hero-reveal font-display m-0 text-[44px] leading-[0.95] font-bold tracking-[-0.03em] md:text-[72px]"
                                    style={{ animationDelay: '60ms' }}
                                >
                                    {toneHeading}
                                </h1>
                                <p
                                    className="lm-hero-reveal lm-hero-reveal--soft m-0 max-w-[24em] text-[19px]"
                                    style={{ animationDelay: '130ms' }}
                                >
                                    Marca um trecho, escolhe a cor e escreve. As
                                    notas são privadas e só tu as vês.
                                </p>
                            </>
                        )}

                        {activeTone === 'streak' && (
                            <>
                                <h1
                                    id="landing-tone-title"
                                    className="lm-hero-reveal font-display m-0 text-[44px] leading-[0.95] font-bold tracking-[-0.03em] md:text-[72px]"
                                    style={{ animationDelay: '60ms' }}
                                >
                                    {toneHeading}
                                </h1>
                                <p
                                    className="lm-hero-reveal lm-hero-reveal--soft m-0 max-w-[24em] text-[19px]"
                                    style={{ animationDelay: '130ms' }}
                                >
                                    Lê cinco páginas e o dia conta. A folga
                                    semanal permite uma pausa sem quebrar a
                                    sequência.
                                </p>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setPagesToday((value) =>
                                            value >= 5 ? 0 : value + 1,
                                        )
                                    }
                                    className="lm-hero-reveal lm-press bg-ameixa focus-visible:outline-ameixa inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full px-6 text-base font-bold text-white hover:brightness-110 focus-visible:outline-offset-2"
                                    style={{ animationDelay: '210ms' }}
                                >
                                    <PlusIcon />
                                    Ler uma página
                                </button>
                            </>
                        )}

                        {activeTone === 'medalhas' && (
                            <>
                                <h1
                                    id="landing-tone-title"
                                    className="lm-hero-reveal font-display m-0 text-[44px] leading-[0.95] font-bold tracking-[-0.03em] md:text-[72px]"
                                    style={{ animationDelay: '60ms' }}
                                >
                                    {toneHeading}
                                </h1>
                                <p
                                    className="lm-hero-reveal lm-hero-reveal--soft m-0 max-w-[24em] text-[19px]"
                                    style={{ animationDelay: '130ms' }}
                                >
                                    Dez medalhas por constância e por páginas
                                    lidas. São só tuas: não há rankings.
                                </p>
                                <strong
                                    className="lm-hero-reveal lm-hero-reveal--soft"
                                    style={{ animationDelay: '210ms' }}
                                >
                                    Toca numa para a virar.
                                </strong>
                            </>
                        )}

                        {activeTone === 'amostra' && (
                            <>
                                <p
                                    className="lm-hero-reveal lm-hero-reveal--soft m-0 text-[12px] font-bold tracking-[0.18em] uppercase opacity-85"
                                    style={{ animationDelay: '50ms' }}
                                >
                                    {content['landing.sample.eyebrow']}
                                </p>
                                <h1
                                    id="landing-tone-title"
                                    className="lm-hero-reveal font-display m-0 text-[44px] leading-[0.95] font-bold tracking-[-0.03em] md:text-[72px]"
                                    style={{ animationDelay: '110ms' }}
                                >
                                    {toneHeading}
                                </h1>
                                <p
                                    className="lm-hero-reveal lm-hero-reveal--soft m-0 max-w-[24em] text-[19px]"
                                    style={{ animationDelay: '180ms' }}
                                >
                                    {content['landing.sample.body']}
                                </p>
                                <div
                                    className="lm-hero-reveal flex flex-wrap items-center gap-x-6 gap-y-3"
                                    style={{ animationDelay: '240ms' }}
                                >
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setSamplePage((page) =>
                                                page >= 3 ? 1 : page + 1,
                                            )
                                        }
                                        aria-controls="sample-phone"
                                        className="lm-press text-ameixa inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full border-2 border-white bg-white px-6 text-base font-bold hover:brightness-95 focus-visible:outline-offset-2 focus-visible:outline-white"
                                    >
                                        <EyeIcon />
                                        {sampleOpen
                                            ? 'Virar a página'
                                            : 'Recomeçar'}
                                    </button>
                                    <a
                                        href={sampleUrl}
                                        className="lm-press inline-flex min-h-11 items-center font-bold text-inherit underline underline-offset-4 focus-visible:outline-white"
                                    >
                                        {content['landing.sample.cta_label']}
                                    </a>
                                </div>
                            </>
                        )}

                        {activeTone === 'cupoes' && (
                            <>
                                <h1
                                    id="landing-tone-title"
                                    className="lm-hero-reveal font-display m-0 text-[44px] leading-[0.95] font-bold tracking-[-0.03em] md:text-[72px]"
                                    style={{ animationDelay: '60ms' }}
                                >
                                    {toneHeading}
                                </h1>
                                <p
                                    className="lm-hero-reveal lm-hero-reveal--soft m-0 max-w-[24em] text-[19px]"
                                    style={{ animationDelay: '130ms' }}
                                >
                                    Benefícios emitidos quando um novo Ebook é
                                    publicado, para quem conquista medalhas de
                                    sequência.
                                </p>
                            </>
                        )}
                    </div>

                    <div className="flex min-w-0 flex-1 basis-[300px] justify-center">
                        {activeTone === 'inicio' && (
                            <div className="lm-hero-halo border-ameixa relative flex h-[230px] w-[230px] items-center justify-center rounded-full border-[10px] bg-[linear-gradient(150deg,#FFFFFF_0%,#FFE4EC_45%,#FFC2D4_100%)] md:h-[400px] md:w-[400px] md:border-[14px]">
                                {media.hero !== null ? (
                                    <img
                                        src={media.hero}
                                        alt={content['landing.hero.image_alt']}
                                        width={400}
                                        height={400}
                                        fetchPriority="high"
                                        decoding="async"
                                        className="h-full w-full rounded-full object-cover"
                                    />
                                ) : (
                                    <div className="lm-palette-float rotate-[-8deg]">
                                        <BookCover
                                            title={sampleTitle}
                                            coverUrl={
                                                firstBook?.cover_url ?? null
                                            }
                                            colorIndex={0}
                                            size="md"
                                            priority
                                        />
                                    </div>
                                )}
                            </div>
                        )}

                        {activeTone === 'notas' && (
                            <div
                                className="lm-hero-reveal lm-hero-reveal--art border-ameixa text-ameixa box-border flex w-full max-w-[400px] flex-col gap-3.5 rounded-[8px_28px_28px_8px] bg-white p-[26px] shadow-[inset_8px_0_0_#FFE4EC,0_24px_50px_rgba(46,15,51,0.3)]"
                                style={{ animationDelay: '220ms' }}
                            >
                                <span className="text-secundario text-[13px]">
                                    Página de demonstração
                                </span>
                                <span
                                    aria-hidden="true"
                                    className="bg-rubor h-2.5 rounded-[5px]"
                                />
                                <span
                                    aria-hidden="true"
                                    className="bg-rubor h-2.5 w-[86%] rounded-[5px]"
                                />
                                <button
                                    type="button"
                                    onClick={() => setMarked(true)}
                                    aria-pressed={marked}
                                    className="min-h-14 cursor-pointer rounded-lg p-2 text-left text-[21px] font-semibold"
                                    style={{
                                        backgroundColor: marked
                                            ? noteColor.hex
                                            : '#FFE4EC',
                                        color:
                                            marked && noteColorIndex > 1
                                                ? '#FFFFFF'
                                                : '#2E0F33',
                                    }}
                                >
                                    Toca nesta frase para a marcares.
                                </button>
                                {marked && (
                                    <div className="lm-pop bg-ameixa flex flex-col gap-3 rounded-[20px_20px_20px_4px] p-3.5 text-white">
                                        <strong>
                                            A tua nota, ao lado do texto
                                        </strong>
                                        <div className="flex gap-3">
                                            {NOTE_COLORS.map((color, index) => (
                                                <button
                                                    key={color.label}
                                                    type="button"
                                                    onClick={() =>
                                                        setNoteColorIndex(index)
                                                    }
                                                    aria-label={color.label}
                                                    aria-pressed={
                                                        noteColorIndex === index
                                                    }
                                                    className="h-11 w-11 cursor-pointer rounded-full border-[3px] border-white focus-visible:outline-white"
                                                    style={{
                                                        backgroundColor:
                                                            color.hex,
                                                        boxShadow:
                                                            noteColorIndex ===
                                                            index
                                                                ? '0 0 0 2px #FFFFFF'
                                                                : '0 0 0 2px transparent',
                                                    }}
                                                />
                                            ))}
                                        </div>
                                    </div>
                                )}
                                <span
                                    aria-hidden="true"
                                    className="bg-rubor h-2.5 rounded-[5px]"
                                />
                                <span
                                    aria-hidden="true"
                                    className="bg-rubor h-2.5 w-[60%] rounded-[5px]"
                                />
                            </div>
                        )}

                        {activeTone === 'streak' && (
                            <div
                                className="lm-hero-reveal lm-hero-reveal--art flex flex-col items-center gap-[18px]"
                                style={{ animationDelay: '220ms' }}
                            >
                                <span
                                    className="font-display text-[110px] leading-[0.8] font-bold tracking-[-0.01em] md:text-[190px]"
                                    aria-live="polite"
                                >
                                    {pagesToday}
                                </span>
                                <strong className="text-lg">
                                    {streakMessage}
                                </strong>
                                <div
                                    aria-hidden="true"
                                    className="flex items-end gap-2.5"
                                >
                                    {[78, 96, 108, 98, 70].map(
                                        (height, index) => (
                                            <span
                                                key={height}
                                                className={`border-ameixa box-border w-11 rounded-[22px_22px_8px_8px] border-[3px] ${
                                                    index < pagesToday
                                                        ? 'bg-framboesa'
                                                        : 'bg-white'
                                                }`}
                                                style={{ height }}
                                            />
                                        ),
                                    )}
                                </div>
                            </div>
                        )}

                        {activeTone === 'medalhas' && (
                            <div
                                className="lm-hero-reveal lm-hero-reveal--art flex max-w-[440px] flex-wrap justify-center gap-3.5"
                                style={{ animationDelay: '220ms' }}
                            >
                                {MEDAL_NAMES.map((name, index) => {
                                    const earned = earnedMedals[index];

                                    return (
                                        <button
                                            key={name}
                                            type="button"
                                            onClick={() =>
                                                setEarnedMedals((current) =>
                                                    current.map(
                                                        (value, itemIndex) =>
                                                            itemIndex === index
                                                                ? !value
                                                                : value,
                                                    ),
                                                )
                                            }
                                            aria-label={name}
                                            aria-pressed={earned}
                                            className="border-ameixa text-ameixa box-border h-[68px] w-[68px] cursor-pointer rounded-full border-4 p-1.5 text-center text-[13px] leading-tight font-bold transition-colors md:h-24 md:w-24"
                                            style={{
                                                backgroundColor: earned
                                                    ? '#FF9A62'
                                                    : '#FFFFFF',
                                            }}
                                        >
                                            {earned ? name : '?'}
                                        </button>
                                    );
                                })}
                            </div>
                        )}

                        {activeTone === 'amostra' && (
                            <div
                                id="sample-phone"
                                className="lm-hero-reveal lm-hero-reveal--art border-framboesa text-ameixa box-border flex min-h-[300px] w-[270px] flex-col gap-3 rounded-[40px] border-[10px] bg-white p-[18px_16px] md:min-h-[420px]"
                                style={{ animationDelay: '220ms' }}
                            >
                                <strong className="text-[13px]">
                                    {sampleTitle}
                                </strong>
                                {sampleOpen ? (
                                    <>
                                        {media.sample !== null ? (
                                            <img
                                                src={media.sample}
                                                alt={
                                                    content[
                                                        'landing.sample.image_alt'
                                                    ]
                                                }
                                                width={390}
                                                height={844}
                                                loading="lazy"
                                                decoding="async"
                                                className="min-h-0 flex-1 rounded-xl object-cover"
                                            />
                                        ) : (
                                            <div
                                                aria-hidden="true"
                                                className="flex flex-1 flex-col gap-3"
                                            >
                                                {[
                                                    100, 92, 96, 70, 88, 100,
                                                    84, 95,
                                                ].map((width, index) => (
                                                    <span
                                                        key={`${width}-${index}`}
                                                        className="bg-rubor h-2 rounded-[4px]"
                                                        style={{
                                                            width: `${width}%`,
                                                        }}
                                                    />
                                                ))}
                                            </div>
                                        )}
                                        <span className="mt-auto text-[13px] font-bold">
                                            Página {samplePage} da degustação
                                        </span>
                                    </>
                                ) : (
                                    <div className="lm-pop flex flex-1 flex-col items-center justify-center gap-3 text-center">
                                        <LockIcon className="h-11 w-11" />
                                        <strong className="font-display text-[22px] font-bold tracking-[-0.01em]">
                                            Fim da degustação
                                        </strong>
                                        <span className="text-sm">
                                            O acesso, depois da compra, é
                                            vitalício.
                                        </span>
                                    </div>
                                )}
                                <div
                                    role="img"
                                    aria-label="Progresso da degustação"
                                    className="lm-progress"
                                >
                                    <span
                                        style={{
                                            width: `${sampleProgress}%`,
                                        }}
                                    />
                                </div>
                            </div>
                        )}

                        {activeTone === 'cupoes' && (
                            <button
                                type="button"
                                onClick={() => setCouponRevealed(true)}
                                aria-label={
                                    couponRevealed
                                        ? 'Exemplo de cupão revelado'
                                        : 'Tocar para revelar o exemplo de cupão'
                                }
                                className="lm-hero-reveal lm-hero-reveal--art border-framboesa text-ameixa flex min-h-[230px] w-full max-w-[380px] -rotate-[4deg] cursor-pointer flex-col items-center justify-center gap-2.5 rounded-[28px] border-4 border-dashed bg-white px-6"
                                style={{ animationDelay: '220ms' }}
                            >
                                {!couponRevealed ? (
                                    <span className="bg-framboesa rounded-full px-6 py-3.5 font-bold text-white">
                                        Toca para revelar
                                    </span>
                                ) : (
                                    <>
                                        <span className="lm-pop font-display text-framboesa text-[80px] leading-none font-bold tracking-[-0.01em]">
                                            [N]%
                                        </span>
                                        <strong>[Título do Ebook]</strong>
                                        <span className="text-sm">
                                            Exemplo de cupão
                                        </span>
                                    </>
                                )}
                            </button>
                        )}
                    </div>
                </div>

                <nav
                    aria-label="Experiência: escolhe um tom"
                    className="lm-hero-reveal lm-hero-reveal--soft bg-ameixa relative grid w-full max-w-[620px] grid-cols-6 gap-1 self-center rounded-[32px] px-1.5 py-2.5 shadow-[0_18px_40px_rgba(46,15,51,0.35)] md:px-[18px] md:py-3.5"
                    style={{ animationDelay: '360ms' }}
                >
                    {TONES.map((item) => {
                        const active = activeTone === item.key;

                        return (
                            <button
                                key={item.key}
                                type="button"
                                onClick={() => setActiveTone(item.key)}
                                aria-current={active ? 'step' : undefined}
                                className="lm-press flex min-w-0 cursor-pointer flex-col items-center gap-1.5 border-0 bg-transparent p-1 text-[11px] leading-tight font-semibold text-white focus-visible:outline-offset-2 focus-visible:outline-white md:text-sm"
                            >
                                <span
                                    aria-hidden="true"
                                    className="h-[38px] w-[38px] rounded-full md:h-14 md:w-14"
                                    style={{
                                        backgroundColor: item.dot,
                                        boxShadow: `inset 0 4px 10px rgba(46,15,51,.35), 0 0 0 3px ${
                                            active ? '#FFFFFF' : 'transparent'
                                        }`,
                                    }}
                                />
                                {item.label}
                            </button>
                        );
                    })}
                </nav>

                <span
                    className="lm-hero-reveal lm-hero-reveal--soft relative self-center text-[13px]"
                    style={{ animationDelay: '430ms' }}
                >
                    Demonstração: nada fica guardado.
                </span>
            </div>
        </section>
    );
}

function Ribbon() {
    const [paused, setPaused] = useState(false);
    const label = paused ? 'Retomar a fita' : 'Parar a fita';

    return (
        <div data-fita className="bg-ameixa flex h-16 items-center text-white">
            <div aria-hidden="true" className="min-w-0 flex-1 overflow-hidden">
                <div
                    data-trilho
                    className="lm-ribbon-track font-display flex w-max text-xl font-bold whitespace-nowrap"
                    style={{
                        animationPlayState: paused ? 'paused' : 'running',
                    }}
                >
                    {[0, 1].map((copy) => (
                        <div key={copy} className="flex flex-none">
                            {RIBBON_ITEMS.map((item) => (
                                <span
                                    key={item}
                                    className="flex items-center gap-7 pr-7"
                                >
                                    {item}
                                    <svg
                                        width="14"
                                        height="14"
                                        viewBox="0 0 14 14"
                                        aria-hidden="true"
                                        className="flex-none"
                                    >
                                        <path
                                            d="M0 0h9l5 5v9H0z"
                                            fill="#FF9A62"
                                        />
                                    </svg>
                                </span>
                            ))}
                        </div>
                    ))}
                </div>
            </div>
            <button
                type="button"
                onClick={() => setPaused((value) => !value)}
                aria-label={label}
                title={label}
                aria-pressed={paused}
                className="lm-press mx-2.5 flex h-11 w-11 flex-none cursor-pointer items-center justify-center rounded-full border-0 bg-white/15 text-white hover:bg-white/25 focus-visible:outline-offset-2 focus-visible:outline-white"
            >
                {paused ? (
                    <svg
                        width="16"
                        height="16"
                        viewBox="0 0 16 16"
                        fill="currentColor"
                        aria-hidden="true"
                    >
                        <path d="M3 2l11 6-11 6z" />
                    </svg>
                ) : (
                    <svg
                        width="16"
                        height="16"
                        viewBox="0 0 16 16"
                        fill="currentColor"
                        aria-hidden="true"
                    >
                        <path d="M3 2h4v12H3zM9 2h4v12H9z" />
                    </svg>
                )}
            </button>
        </div>
    );
}

function ReefIcon() {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
            className="flex-none"
        >
            <path d="M12 4a4 4 0 100 8 4 4 0 000-8zM4 20c2-6 14-6 16 0" />
        </svg>
    );
}

export default function Welcome({
    auth,
    content,
    featuredBooks,
    media,
    navigation,
    provisional,
    sampleUrl,
    seo,
    site,
    testimonials,
}: LandingProps) {
    const isAuthenticated = auth.user !== null;
    const [shelfIndex, setShelfIndex] = useState(0);

    const secondaryLabel = isAuthenticated
        ? navigation.account_label
        : content['landing.hero.secondary_label'];
    const secondaryUrl = isAuthenticated
        ? navigation.account
        : content['landing.hero.secondary_url'];

    const finalSecondaryLabel = isAuthenticated
        ? navigation.account_label
        : content['landing.final_cta.secondary_label'];
    const finalSecondaryUrl = isAuthenticated
        ? navigation.account
        : content['landing.final_cta.secondary_url'];

    const howCtaLabel = isAuthenticated
        ? navigation.account_label
        : content['landing.how.cta_label'];
    const howCtaUrl = isAuthenticated
        ? navigation.account
        : content['landing.how.cta_url'];
    const contactEyebrow = content['landing.contact.eyebrow'].trim();
    const supportEmail = content['landing.contact.email'].trim();

    const whatsappNumber = content['landing.contact.whatsapp_number'];
    const whatsappUrl =
        whatsappNumber !== null && whatsappNumber.trim() !== ''
            ? `https://wa.me/${whatsappNumber.replace(/\D/g, '')}`
            : null;

    const pricesValidated = content['landing.books.prices_validated'];
    const selectedShelfIndex = featuredBooks.length
        ? Math.min(shelfIndex, featuredBooks.length - 1)
        : 0;
    const selectedBook = featuredBooks[selectedShelfIndex] ?? null;

    const contactHours = content['landing.contact.hours'].trim();
    const contactLocation = content['landing.contact.location'].trim();
    const locationWord =
        contactLocation.split(',')[0]?.trim().toLowerCase() ?? '';
    const contactMeta =
        contactHours === ''
            ? contactLocation
            : locationWord !== '' &&
                contactHours.toLowerCase().includes(locationWord)
              ? contactHours
              : `${contactLocation} · ${contactHours}`;

    return (
        <PublicLayout
            site={site}
            navigation={navigation}
            content={content}
            isAuthenticated={isAuthenticated}
            provisional={provisional}
            headerVariant="landing"
            headerWide
            footerVariant="full"
        >
            <Seo seo={seo} />

            <PaletteShowcase
                content={content}
                featuredBooks={featuredBooks}
                media={media}
                sampleUrl={sampleUrl}
                secondaryLabel={secondaryLabel}
                secondaryUrl={secondaryUrl}
            />

            <section
                id="livros"
                className="flex flex-col gap-7 bg-white px-5 py-10 md:px-16 md:py-[72px]"
            >
                <div className="mx-auto flex w-full max-w-[1440px] flex-col gap-7">
                    <div className="max-w-3xl">
                        <h2 className="font-display text-ameixa m-0 text-[30px] leading-[1.08] font-bold tracking-[-0.01em] md:text-[44px]">
                            {content['landing.books.title']}
                        </h2>
                        {content['landing.books.intro'].trim() !== '' && (
                            <p className="text-secundario mt-3 max-w-2xl text-[15px] leading-6">
                                {content['landing.books.intro']}
                            </p>
                        )}
                    </div>

                    {featuredBooks.length === 0 ? (
                        <div className="flex flex-col items-center gap-[18px] text-center">
                            <div
                                aria-hidden="true"
                                className="flex w-full max-w-[420px] flex-col"
                            >
                                <div className="flex h-[190px] items-end justify-center gap-2">
                                    <span className="border-framboesa h-[170px] w-[62px] rounded-t-[10px] border-2 border-b-0" />
                                    <span className="border-framboesa h-[190px] w-[74px] rounded-t-[10px] border-2 border-b-0" />
                                    <span className="border-framboesa h-[150px] w-[56px] origin-left rotate-[9deg] rounded-t-[10px] border-2 border-b-0" />
                                </div>
                                <div className="bg-ameixa h-3.5 rounded-[7px]" />
                            </div>
                            <strong className="font-display text-ameixa text-2xl font-bold tracking-[-0.01em]">
                                {content['landing.books.empty_message']}
                            </strong>
                            <Link
                                href={navigation.library}
                                className="lm-btn lm-btn-primary lm-press min-h-[52px]"
                            >
                                Ver o catálogo
                            </Link>
                        </div>
                    ) : (
                        <div className="flex flex-wrap items-end gap-12">
                            <div className="min-w-0 flex-1 basis-[300px]">
                                <div className="flex items-end justify-center gap-2 px-2 pt-6">
                                    {featuredBooks.map((book, index) => {
                                        const size =
                                            SPINE_SIZES[index % 4] ??
                                            SPINE_SIZES[0];
                                        const spineTone =
                                            SPINE_TONES[index % 4] ??
                                            SPINE_TONES[0];
                                        const selected =
                                            index === selectedShelfIndex;

                                        return (
                                            <button
                                                key={book.slug}
                                                type="button"
                                                onClick={() =>
                                                    setShelfIndex(index)
                                                }
                                                aria-pressed={selected}
                                                className="lm-shelf-spine font-display min-w-11 flex-[0_1_auto] cursor-pointer rounded-t-[10px] rounded-b-[2px] border-0 p-0 text-[17px] font-bold tracking-[-0.01em]"
                                                style={{
                                                    width: size.width,
                                                    height: size.height,
                                                    writingMode: 'vertical-rl',
                                                    backgroundColor:
                                                        spineTone.background,
                                                    color: spineTone.foreground,
                                                    transform: selected
                                                        ? 'translateY(-22px)'
                                                        : 'translateY(0)',
                                                    boxShadow:
                                                        'inset 6px 0 0 rgba(46,15,51,.2)',
                                                }}
                                            >
                                                {book.title}
                                            </button>
                                        );
                                    })}
                                </div>
                                <div className="bg-ameixa h-3.5 rounded-[7px]" />
                            </div>

                            <div className="min-w-0 flex-1 basis-[340px]">
                                {selectedBook !== null && (
                                    <div
                                        key={selectedBook.slug}
                                        className="lm-shelf-selected lm-pop flex flex-wrap items-center gap-5"
                                    >
                                        <div className="lm-shelf-cover">
                                            <BookCover
                                                title={selectedBook.title}
                                                coverUrl={
                                                    selectedBook.cover_url
                                                }
                                                colorIndex={
                                                    selectedShelfIndex % 4
                                                }
                                                size="md"
                                                priority
                                            />
                                        </div>
                                        <div className="flex min-w-0 flex-col items-start gap-2">
                                            <strong className="font-display text-ameixa text-[28px] leading-tight font-bold tracking-[-0.01em]">
                                                {selectedBook.title}
                                            </strong>
                                            <span className="text-base">
                                                Ebook ·{' '}
                                                {formatPages(
                                                    selectedBook.page_count,
                                                )}
                                                {selectedBook.summary !== null
                                                    ? ` · ${selectedBook.summary}`
                                                    : ''}
                                            </span>
                                            {selectedBook.rating.count > 0 && (
                                                <RatingSummary
                                                    summary={
                                                        selectedBook.rating
                                                    }
                                                />
                                            )}
                                            <strong className="font-bold">
                                                {pricesValidated
                                                    ? formatPrice(
                                                          selectedBook.price_kz,
                                                      )
                                                    : content[
                                                          'landing.books.price_note'
                                                      ]}
                                            </strong>
                                            <Link
                                                href={selectedBook.url}
                                                className="lm-btn lm-btn-primary lm-press mt-1 min-h-[52px]"
                                            >
                                                <EyeIcon />
                                                {
                                                    content[
                                                        'landing.books.cta_label'
                                                    ]
                                                }
                                            </Link>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}
                </div>
            </section>

            <Ribbon />

            <section
                id="como"
                className="bg-framboesa flex flex-wrap items-center justify-center gap-10 overflow-clip px-5 py-10 text-white md:px-16 md:py-[72px]"
            >
                <div className="flex min-w-0 flex-1 basis-[300px] flex-col items-start gap-[18px]">
                    <h2 className="font-display m-0 text-[30px] leading-[1.08] font-bold tracking-[-0.01em] text-white md:text-[44px]">
                        {content['landing.how.title']}
                    </h2>
                    <p className="m-0 text-lg">
                        Cada comprovativo é validado manualmente pelo concierge.
                    </p>
                    <a
                        href={howCtaUrl}
                        className="lm-press text-ameixa inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full border-2 border-white bg-white px-6 text-base font-bold hover:brightness-95 focus-visible:outline-offset-2 focus-visible:outline-white"
                    >
                        <ReefIcon />
                        {howCtaLabel}
                    </a>
                </div>

                <div className="lm-receipt text-ameixa min-w-0 flex-[0_1_380px] rotate-2 bg-white px-6 pt-[26px] pb-10">
                    <div className="border-rubor border-b-2 border-dashed pb-3.5 text-center">
                        <BrandMark name={site.name} className="text-[18px]" />
                    </div>

                    {content['landing.how.steps'].map((step, index) => (
                        <div
                            key={`${step.title}-${index}`}
                            className="lm-receipt-step border-rubor flex gap-3.5 border-b-2 border-dashed py-3.5"
                        >
                            <strong className="font-display text-framboesa text-[28px] leading-none font-bold">
                                {index + 1}
                            </strong>
                            <span>
                                <strong>{step.title}</strong>
                                <br />
                                <span className="text-sm">{step.body}</span>
                            </span>
                        </div>
                    ))}

                    <div className="flex flex-wrap items-center justify-between gap-2.5 pt-[18px]">
                        <strong>
                            {pricesValidated && featuredBooks[0] !== undefined
                                ? formatPrice(featuredBooks[0].price_kz)
                                : content['landing.books.price_note']}
                        </strong>
                        <span className="lm-receipt-stamp border-framboesa text-framboesa -rotate-8 rounded-xl border-[3px] px-2.5 py-1 font-bold">
                            Acesso vitalício
                        </span>
                    </div>
                </div>
            </section>

            {testimonials.length > 0 && (
                <section
                    aria-labelledby="landing-reviews-title"
                    className="bg-white px-5 py-10 md:px-16 md:py-[72px]"
                >
                    <div className="mx-auto max-w-[1440px]">
                        <div className="mb-8 max-w-2xl">
                            <p className="text-secundario text-[12px] font-bold tracking-[0.18em] uppercase">
                                Avaliações das leitoras
                            </p>
                            <h2
                                id="landing-reviews-title"
                                className="font-display text-ameixa mt-2 text-[30px] leading-[1.08] font-bold tracking-[-0.01em] md:text-[44px]"
                            >
                                O que dizem as leitoras
                            </h2>
                        </div>

                        <div className="grid gap-5 md:grid-cols-3">
                            {testimonials.map((testimonial) => (
                                <article
                                    key={testimonial.id}
                                    className="border-rubor rounded-[20px] border-2 bg-white p-5"
                                >
                                    <Stars
                                        rating={testimonial.rating}
                                        className="text-[15px]"
                                    />
                                    <p className="text-ameixa mt-3 text-[15px] leading-6 whitespace-pre-line">
                                        {testimonial.comment}
                                    </p>
                                    <p className="text-secundario mt-4 text-xs">
                                        {testimonial.public_name}
                                        {testimonial.verified
                                            ? ' · Compra verificada'
                                            : ''}
                                    </p>
                                    <Link
                                        href={testimonial.ebook_url}
                                        className="text-framboesa mt-2 inline-flex min-h-11 items-center text-xs font-semibold underline underline-offset-4"
                                    >
                                        {testimonial.ebook_title}
                                    </Link>
                                </article>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            <section
                id="faq"
                className="bg-white px-5 py-10 md:px-16 md:py-[72px]"
            >
                <div className="mx-auto flex max-w-[1440px] flex-wrap gap-8">
                    <div className="flex min-w-0 flex-1 basis-[260px] flex-col gap-3">
                        <h2 className="font-display text-ameixa m-0 text-[30px] leading-[1.08] font-bold tracking-[-0.01em] md:text-[44px]">
                            {content['landing.faq.title']}
                        </h2>
                        <p className="text-secundario m-0">
                            {content['landing.faq.intro']}
                        </p>
                    </div>
                    <div className="flex min-w-0 flex-[2_1_360px] flex-col gap-2.5">
                        {content['landing.faq.items'].map((item, index) => (
                            <details
                                key={`${item.question}-${index}`}
                                className="lm-faq bg-rubor text-ameixa rounded-[20px] px-[18px]"
                            >
                                <summary className="flex min-h-[60px] cursor-pointer items-center justify-between gap-3 font-bold">
                                    <span>{item.question}</span>
                                    <span className="text-framboesa flex h-8 w-8 flex-none items-center justify-center rounded-full bg-white">
                                        <PlusIcon size={18} />
                                    </span>
                                </summary>
                                <p className="m-0 mb-[18px] text-base leading-6">
                                    {item.answer.trim() !== ''
                                        ? item.answer
                                        : 'Resposta em preparação.'}
                                </p>
                            </details>
                        ))}
                    </div>
                </div>
            </section>

            <section
                id="contacto"
                className="bg-white px-5 py-10 md:px-16 md:py-[72px]"
            >
                <div className="mx-auto max-w-[1440px]">
                    <div className="bg-pessego text-ameixa flex flex-wrap items-center justify-between gap-6 rounded-[40px_10px_40px_40px] px-5 py-10 md:px-16 md:py-[72px]">
                        <div className="flex min-w-0 flex-1 basis-[300px] flex-col gap-2.5">
                            {contactEyebrow !== '' &&
                                contactEyebrow !==
                                    content['landing.contact.title'] && (
                                    <p className="m-0 text-[12px] font-bold tracking-[0.16em] uppercase">
                                        {contactEyebrow}
                                    </p>
                                )}
                            <h2 className="font-display m-0 text-[30px] leading-[1.08] font-bold tracking-[-0.01em] md:text-[44px]">
                                {content['landing.contact.title']}
                            </h2>
                            <span>{content['landing.contact.body']}</span>
                            <span className="font-bold">{contactMeta}</span>
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            {supportEmail !== '' && (
                                <a
                                    href={`mailto:${supportEmail}`}
                                    className="lm-press text-ameixa focus-visible:outline-ameixa inline-flex min-h-[48px] items-center gap-2.5 rounded-full bg-white px-5 py-3.5 font-bold hover:brightness-95 focus-visible:outline-offset-2"
                                >
                                    <MailIcon className="h-[22px] w-[22px] flex-none" />
                                    {supportEmail}
                                </a>
                            )}
                            {whatsappUrl !== null ? (
                                <a
                                    href={whatsappUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="lm-press text-ameixa focus-visible:outline-ameixa inline-flex min-h-[48px] items-center gap-2.5 rounded-full bg-white px-5 py-3.5 font-bold hover:brightness-95 focus-visible:outline-offset-2"
                                >
                                    <ChatIcon className="h-[22px] w-[22px] flex-none" />
                                    {content['landing.contact.whatsapp_label']}
                                </a>
                            ) : supportEmail === '' ? (
                                <span className="text-ameixa inline-flex min-h-[48px] items-center gap-2.5 rounded-full bg-white px-5 py-3.5 font-bold">
                                    <ChatIcon className="h-[22px] w-[22px] flex-none" />
                                    {content['landing.contact.pending_label']}
                                </span>
                            ) : null}
                        </div>
                    </div>
                </div>
            </section>

            <section
                aria-labelledby="landing-final-cta-title"
                className="bg-white px-5 pb-12 md:px-16 md:pb-20"
            >
                <div className="mx-auto flex max-w-3xl flex-col items-center gap-7 text-center">
                    <h2
                        id="landing-final-cta-title"
                        className="font-display text-ameixa m-0 text-[30px] leading-[1.08] font-bold tracking-[-0.01em] md:text-[44px]"
                    >
                        {content['landing.final_cta.title']}
                    </h2>
                    <div className="flex flex-wrap justify-center gap-3">
                        <a
                            href={content['landing.final_cta.primary_url']}
                            className="lm-btn lm-btn-primary lm-press min-h-[52px]"
                        >
                            {content['landing.final_cta.primary_label']}
                        </a>
                        <a
                            href={finalSecondaryUrl}
                            className="lm-btn lm-btn-secondary lm-press min-h-[52px]"
                        >
                            {finalSecondaryLabel}
                        </a>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}

import type { ReviewSummary } from './reviews';

export interface PublicSite {
    name: string;
    logo_url: string | null;
    logo_alt: string;
    meta_title: string;
    meta_description: string;
}

export interface PublicNavigation {
    home: string;
    library: string;
    login: string;
    register: string;
    account: string;
    account_label: string;
}

export interface PublicMedia {
    hero: string | null;
    sample: string | null;
}

export interface FeaturedBook {
    slug: string;
    title: string;
    summary: string | null;
    cover_url: string | null;
    price_kz: number;
    page_count: number;
    url: string;
    rating: ReviewSummary;
}

export interface PublicContent {
    'legal.terms.title': string;
    'legal.terms.body': string;
    'legal.privacy.title': string;
    'legal.privacy.body': string;
    'landing.hero.eyebrow': string;
    'landing.hero.title': string;
    'landing.hero.body': string;
    'landing.hero.primary_label': string;
    'landing.hero.primary_url': string;
    'landing.hero.secondary_label': string;
    'landing.hero.secondary_url': string;
    'landing.hero.trust_line': string;
    'landing.hero.image_alt': string;
    'landing.how.title': string;
    'landing.how.steps': Array<{ title: string; body: string }>;
    'landing.how.cta_label': string;
    'landing.how.cta_url': string;
    'landing.books.title': string;
    'landing.books.intro': string;
    'landing.books.featured_slugs': string[];
    'landing.books.empty_message': string;
    'landing.books.cta_label': string;
    'landing.books.prices_validated': boolean;
    'landing.books.price_note': string;
    'landing.sample.eyebrow': string;
    'landing.sample.title': string;
    'landing.sample.body': string;
    'landing.sample.cta_label': string;
    'landing.sample.image_alt': string;
    'landing.faq.title': string;
    'landing.faq.intro': string;
    'landing.faq.items': Array<{ question: string; answer: string }>;
    'landing.contact.eyebrow': string;
    'landing.contact.title': string;
    'landing.contact.body': string;
    'landing.contact.whatsapp_label': string;
    'landing.contact.whatsapp_number': string | null;
    'landing.contact.hours': string;
    'landing.contact.location': string;
    'landing.contact.pending_label': string;
    'landing.final_cta.title': string;
    'landing.final_cta.primary_label': string;
    'landing.final_cta.primary_url': string;
    'landing.final_cta.secondary_label': string;
    'landing.final_cta.secondary_url': string;
    'landing.footer.description': string;
    'landing.footer.legal_label': string;
    'landing.footer.legal_url': string;
    'landing.footer.privacy_label': string;
    'landing.footer.privacy_url': string;
    'landing.footer.copyright': string;
    'landing.footer.instagram_url': string | null;
    'landing.footer.tiktok_url': string | null;
    'landing.footer.whatsapp_url': string | null;
}

export interface SeoData {
    title: string;
    description: string;
    canonical: string;
    robots: string;
    type: string;
    image: string | null;
    site_name: string;
    json_ld: Array<Record<string, unknown>>;
    json_ld_html: string | null;
}

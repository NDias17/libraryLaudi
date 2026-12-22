export interface ContinueReading {
    title: string;
    page: number;
    total: number;
    url: string;
}

export interface DashboardUrls {
    catalog: string;
    library: string;
    notes: string;
    medals: string;
    coupons: string;
    profile: string;
    panel: string;
}

export interface DashboardData {
    library_count: number;
    notes_count: number;
    medals_earned: number;
    medals_total: number;
    coupons_count: number;
    continue: ContinueReading | null;
    urls: DashboardUrls;
}

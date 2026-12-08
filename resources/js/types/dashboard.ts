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
    profile: string;
    panel: string;
}

export interface DashboardData {
    library_count: number;
    notes_count: number;
    medals_earned: number;
    medals_total: number;
    continue: ContinueReading | null;
    urls: DashboardUrls;
}

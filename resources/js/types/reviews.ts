export interface PublicReview {
    id: number;
    rating: number;
    comment: string | null;
    public_name: string;
    created_at: string;
    verified: boolean;
}

export interface OwnReview {
    id: number;
    rating: number;
    comment: string | null;
    hidden: boolean;
    hidden_reason: string | null;
    update_url: string;
    delete_url: string;
}

export interface ReviewSummary {
    count: number;
    average: string | null;
}

export interface ReviewState {
    summary: ReviewSummary;
    items: PublicReview[];
    page: number;
    has_more: boolean;
    next_url: string | null;
    own: OwnReview | null;
    can_review: boolean;
    verified: boolean;
    public_name: string | null;
    store_url: string;
    login_url: string;
}

export interface LandingTestimonial {
    id: number;
    rating: number;
    comment: string;
    public_name: string;
    ebook_title: string;
    ebook_url: string;
    verified: boolean;
}

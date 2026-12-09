export type CouponState =
    'available' | 'reserved' | 'used' | 'expired' | 'owned';

export interface WalletCoupon {
    id: number;
    code: string;
    percentage: number;
    state: CouponState;
    state_label: string;
    valid_until: string | null;
    valid_until_label: string | null;
    purchase_url: string | null;
    ebook: {
        title: string;
        slug: string;
        cover_url: string | null;
        url: string | null;
    };
}

export interface CouponWallet {
    available: WalletCoupon[];
    reserved: WalletCoupon[];
    history: WalletCoupon[];
    counts: {
        available: number;
        reserved: number;
        history: number;
    };
}

export interface CouponInboxItem {
    id: string;
    title: string;
    body: string;
    url: string;
    created_at: string | null;
}

export interface CouponInbox {
    unread_count: number;
    items: CouponInboxItem[];
}

import type { CelebrationMedal } from '@/Components/Reading/MedalCelebration';

export interface RhythmMedal {
    code: string;
    name: string;
    type: 'sequencia' | 'volume' | 'marco';
    icon: string;
    threshold: number | null;
    earned: boolean;
    earned_at: string | null;
    current: number;
    target: number | null;
}

export interface RhythmState {
    pages_today: number;
    pages_target: number;
    today_counts: boolean;
    current_streak: number;
    longest_streak: number;
    total_pages: number;
    earned_count: number;
    total_medals: number;
    grace: {
        available: boolean;
        used_week: string | null;
        visible: boolean;
    };
    medals: RhythmMedal[];
}

export interface PageReadResponse extends RhythmState {
    new_medals: CelebrationMedal[];
    /** `false` quando o servidor aceitou o pedido mas ignorou a contagem. */
    counted: boolean;
}

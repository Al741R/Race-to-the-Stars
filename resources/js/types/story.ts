export type Photo = {
    nasa_id: string;
    title: string;
    description: string;
    date_created: string | null;
    center: string | null;
    photographer: string | null;
    keywords: string[];
    thumb_url: string | null;
    image_url: string | null;
    nasa_url: string;
};

/** Where the data on screen came from, and how long it took. */
export type ApiSource = {
    source: 'live' | 'cache' | 'stale' | 'snapshot' | 'offline';
    ms: number;
};

export type Accent = 'amber' | 'sky' | 'rose' | 'emerald' | 'violet';

export type ChapterSummary = {
    slug: string;
    title: string;
    era: string;
    kicker: string;
    accent: Accent;
};

export type Moment = {
    slug: string;
    title: string;
    caption: string;
    years: string;
};

export type MissionLog = {
    id: number;
    user_id: number;
    nasa_id: string;
    title: string;
    thumb_url: string | null;
    image_url: string | null;
    date_created: string | null;
    chapter: string | null;
    note: string | null;
    rating: number;
    missing_since: string | null;
    checked_at: string | null;
    created_at: string;
    updated_at: string;
};

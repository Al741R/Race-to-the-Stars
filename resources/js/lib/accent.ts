import type { Accent } from '@/types';

/**
 * Tailwind needs full class names in the source, so each chapter accent
 * maps to a fixed set of classes here.
 */
export const accents: Record<
    Accent,
    {
        text: string;
        bg: string;
        border: string;
        ring: string;
        glow: string;
        dot: string;
    }
> = {
    amber: {
        text: 'text-amber-300',
        bg: 'bg-amber-400',
        border: 'border-amber-400/40',
        ring: 'ring-amber-400/60',
        glow: 'from-amber-500/25',
        dot: 'bg-amber-400 shadow-[0_0_12px] shadow-amber-400',
    },
    sky: {
        text: 'text-sky-300',
        bg: 'bg-sky-400',
        border: 'border-sky-400/40',
        ring: 'ring-sky-400/60',
        glow: 'from-sky-500/25',
        dot: 'bg-sky-400 shadow-[0_0_12px] shadow-sky-400',
    },
    rose: {
        text: 'text-rose-300',
        bg: 'bg-rose-400',
        border: 'border-rose-400/40',
        ring: 'ring-rose-400/60',
        glow: 'from-rose-500/25',
        dot: 'bg-rose-400 shadow-[0_0_12px] shadow-rose-400',
    },
    emerald: {
        text: 'text-emerald-300',
        bg: 'bg-emerald-400',
        border: 'border-emerald-400/40',
        ring: 'ring-emerald-400/60',
        glow: 'from-emerald-500/25',
        dot: 'bg-emerald-400 shadow-[0_0_12px] shadow-emerald-400',
    },
    violet: {
        text: 'text-violet-300',
        bg: 'bg-violet-400',
        border: 'border-violet-400/40',
        ring: 'ring-violet-400/60',
        glow: 'from-violet-500/25',
        dot: 'bg-violet-400 shadow-[0_0_12px] shadow-violet-400',
    },
};

export function formatDate(date: string | null): string {
    if (!date) {
        return 'Date unknown';
    }

    const parsed = new Date(`${date}T00:00:00Z`);

    return Number.isNaN(parsed.getTime())
        ? date
        : parsed.toLocaleDateString('en-US', {
              year: 'numeric',
              month: 'long',
              day: 'numeric',
              timeZone: 'UTC',
          });
}

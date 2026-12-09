/** Virtual lab times are unix seconds, always shown in UTC. */
export const formatTime = (seconds) =>
    new Date(seconds * 1000).toISOString().replace('T', ' ').slice(0, 16) + ' UTC';

export const formatDate = (seconds) => new Date(seconds * 1000).toISOString().slice(0, 10);

export const formatDuration = (seconds) => {
    const days = Math.floor(seconds / 86400);
    const hours = Math.floor((seconds % 86400) / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    return [days && `${days}d`, hours && `${hours}h`, minutes && `${minutes}m`].filter(Boolean).join(' ') || `${seconds}s`;
};

/** Options shared by every panel action: stay where you are on the page. */
export const stay = { preserveScroll: true, preserveState: true };

/** Every status has an icon and a word, so colour is never the only signal. */
export const STATUS = {
    pass: { label: 'Pass', icon: '✓', badge: 'bg-emerald-100 text-emerald-900 border-emerald-600', dot: 'bg-emerald-700 text-white border-emerald-700' },
    fail: { label: 'Fail', icon: '✕', badge: 'bg-red-100 text-red-900 border-red-600', dot: 'bg-red-700 text-white border-red-700' },
    warn: { label: 'Warning', icon: '!', badge: 'bg-amber-100 text-amber-900 border-amber-600', dot: 'bg-amber-400 text-amber-950 border-amber-600' },
    not_reached: { label: 'Not reached', icon: '–', badge: 'bg-slate-100 text-slate-700 border-slate-400 border-dashed', dot: 'bg-slate-100 text-slate-600 border-slate-400 border-dashed' },
};

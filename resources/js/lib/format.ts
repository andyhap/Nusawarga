const WITA_TIMEZONE = 'Asia/Makassar';

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

const monthYearFormatter = new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
    timeZone: WITA_TIMEZONE,
});

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: WITA_TIMEZONE,
});

const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
    timeZone: WITA_TIMEZONE,
});

export function formatRupiah(amount: number): string {
    if (!Number.isFinite(amount)) {
        return 'Rp 0';
    }

    const rounded = Math.round(amount);

    if (rounded === 0) {
        return 'Rp 0';
    }

    const formatted = rupiahFormatter.format(Math.abs(rounded));

    return rounded < 0 ? `-Rp ${formatted}` : `Rp ${formatted}`;
}

export function formatMonthLabel(value: string, fallback = '-'): string {
    const trimmed = value?.trim();

    if (!trimmed) {
        return fallback;
    }

    const match = /^(\d{4})-(\d{2})(?:-\d{2})?$/.exec(trimmed);

    if (match) {
        const year = Number(match[1]);
        const month = Number(match[2]);

        if (month >= 1 && month <= 12) {
            const safeDate = new Date(Date.UTC(year, month - 1, 15, 12, 0, 0));

            return monthYearFormatter.format(safeDate);
        }
    }

    const parsed = new Date(trimmed);

    if (Number.isNaN(parsed.getTime())) {
        return trimmed;
    }

    return monthYearFormatter.format(parsed);
}

export function formatDateTime(
    value: string | null | undefined,
    showTime = true,
    fallback = '-',
): string {
    if (!value) {
        return fallback;
    }

    const trimmed = value.trim();

    if (trimmed === '') {
        return fallback;
    }

    const pureDateMatch = /^(\d{4})-(\d{2})-(\d{2})$/.exec(trimmed);

    if (pureDateMatch) {
        const year = Number(pureDateMatch[1]);
        const month = Number(pureDateMatch[2]);
        const day = Number(pureDateMatch[3]);
        const safeDate = new Date(Date.UTC(year, month - 1, day, 12, 0, 0));

        if (Number.isNaN(safeDate.getTime())) {
            return trimmed;
        }

        return dateFormatter.format(safeDate);
    }

    const hasTime =
        showTime && (trimmed.includes('T') || trimmed.includes(':'));

    let normalizedInput = trimmed;

    if (
        /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/.test(normalizedInput) &&
        !/(Z|[+-]\d{2}:?\d{2})$/.test(normalizedInput)
    ) {
        normalizedInput = `${normalizedInput.replace(' ', 'T')}+08:00`;
    }

    const parsed = new Date(normalizedInput);

    if (Number.isNaN(parsed.getTime())) {
        return trimmed;
    }

    const formattedDate = dateFormatter.format(parsed);

    if (!hasTime) {
        return formattedDate;
    }

    const formattedTime = timeFormatter.format(parsed).replace(':', '.');

    return `${formattedDate} ${formattedTime} WITA`;
}

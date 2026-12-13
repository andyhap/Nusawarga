const FOCUSABLE_SELECTOR = [
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    'button:not([disabled])',
    '[role="combobox"]:not([aria-disabled="true"])',
    '[contenteditable="true"]',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

function findFieldElement(key: string): HTMLElement | null {
    const byId = document.getElementById(key);

    if (byId) {
        return byId;
    }

    const escaped =
        typeof CSS !== 'undefined' && typeof CSS.escape === 'function'
            ? CSS.escape(key)
            : key.replace(/["\\]/g, '\\$&');

    return (
        document.querySelector<HTMLElement>(`[name="${escaped}"]`) ??
        document.querySelector<HTMLElement>(`[data-field="${escaped}"]`)
    );
}

function isDirectlyFocusable(element: HTMLElement): boolean {
    if (element.matches('input, select, textarea, button')) {
        return !(element as HTMLInputElement).disabled;
    }

    if (element.getAttribute('contenteditable') === 'true') {
        return element.getAttribute('aria-disabled') !== 'true';
    }

    const tabIndexAttr = element.getAttribute('tabindex');

    return tabIndexAttr !== null && tabIndexAttr !== '-1';
}

export function focusFirstError(
    errors: Record<string, string | undefined>,
): HTMLElement | null {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return null;
    }

    const firstEntry = Object.entries(errors).find(
        ([, message]) => typeof message === 'string' && message.trim() !== '',
    );

    if (!firstEntry) {
        return null;
    }

    const target = findFieldElement(firstEntry[0]);

    if (!target) {
        return null;
    }

    const focusTarget = isDirectlyFocusable(target)
        ? target
        : (target.querySelector<HTMLElement>(FOCUSABLE_SELECTOR) ?? target);

    const prefersReducedMotion =
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    focusTarget.scrollIntoView({
        behavior: prefersReducedMotion ? 'auto' : 'smooth',
        block: 'center',
    });

    focusTarget.focus({ preventScroll: true });

    return focusTarget;
}

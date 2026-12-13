import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { ComputedRef } from 'vue';

/** Label wilayah dari `NUSAWARGA_RT_LABEL` (props bersama `app.rt_label`). */
export function useRtLabel(): ComputedRef<string> {
    const page = usePage();

    return computed(() => page.props.app?.rt_label ?? '');
}

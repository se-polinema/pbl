import { ref, watchEffect } from 'vue';
import { STORAGE_KEY, normalizeTextSize } from '@/lib/textSize.js';

const textSize = ref(normalizeTextSize(typeof window !== 'undefined' ? localStorage.getItem(STORAGE_KEY) : null));

watchEffect(() => {
    if (typeof document === 'undefined') return;
    document.documentElement.dataset.textSize = textSize.value;
    localStorage.setItem(STORAGE_KEY, textSize.value);
});

export function useTextSize() {
    return { textSize, setTextSize: (size) => { textSize.value = normalizeTextSize(size); } };
}

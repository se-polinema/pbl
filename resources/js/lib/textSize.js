/*
 * The reader's text size. The scale factors live in resources/css/app.css; the
 * script in resources/views/app.blade.php applies the stored choice before the
 * first paint and must use the same key and attribute.
 */
export const STORAGE_KEY = 'textSize';

export const TEXT_SIZES = [
    { key: 'small', label: 'Small' },
    { key: 'default', label: 'Default' },
    { key: 'large', label: 'Large' },
    { key: 'larger', label: 'Larger' },
];

export const normalizeTextSize = (value) => (TEXT_SIZES.some((size) => size.key === value) ? value : 'default');

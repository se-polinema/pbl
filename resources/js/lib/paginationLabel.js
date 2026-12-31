/** Laravel's paginator labels carry two HTML entities; they are rendered as text. */
export function paginationLabel(label) {
    return String(label).replaceAll('&laquo;', '\u00ab').replaceAll('&raquo;', '\u00bb');
}

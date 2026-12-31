/**
 * HARD-16: the URL if it is https or a path on this site, otherwise undefined so
 * that no attribute is rendered.
 */
export function safeHref(url) {
    if (typeof url !== 'string' || /[\u0000-\u001f]/.test(url)) {
        return undefined;
    }

    // One leading slash only: "//host" and "/\host" leave the site.
    if (/^\/(?![/\\])/.test(url)) {
        return url;
    }

    return /^https:\/\//i.test(url) ? url : undefined;
}

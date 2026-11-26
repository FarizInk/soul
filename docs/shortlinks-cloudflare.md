# Short links on fariz.dev — Cloudflare setup

Soul serves short links at `https://soul.fariz.dev/s/{slug}`. The address you share is
`https://fariz.dev/s/{slug}`. fariz.dev is a static site on GitHub Pages, so a Cloudflare
Redirect Rule sends `/s/*` on fariz.dev to Soul before the request reaches GitHub Pages.
Soul then records the click and redirects to the destination.

```
visitor → fariz.dev/s/cv ──302 (Cloudflare edge)──▶ soul.fariz.dev/s/cv ──302 (Soul)──▶ destination
```

Browsers keep the original `Referer` across both redirects, so referrer stats still work.

## The rule

Cloudflare dashboard → zone **fariz.dev** → Rules → Redirect Rules → Create rule.

| Field | Value |
|---|---|
| Rule name | `Short links to Soul` |
| When incoming requests match | Custom filter expression |
| Expression | `(http.host eq "fariz.dev" and starts_with(http.request.uri.path, "/s/"))` |
| Then | Dynamic redirect |
| Expression (URL) | `concat("https://soul.fariz.dev", http.request.uri.path)` |
| Status code | **302** (never 301 — browsers would cache it and later clicks would not be counted) |
| Preserve query string | **On** (UTM params reach Soul and are merged into the destination) |

## Soul environment

```dotenv
SHORTLINK_BASE_URL=https://fariz.dev/s   # what /links shows and copies
SHORTLINK_TIMEZONE=Asia/Jakarta          # day boundaries in the stats
```

Run `php artisan migrate` after deploying (`./mayo artisan migrate`) — this adds the
`short_links` and `short_link_clicks` tables.

## Check it

```bash
curl -sI https://fariz.dev/s/<slug>       # 302, location: https://soul.fariz.dev/s/<slug>
curl -sI https://soul.fariz.dev/s/<slug>  # 302, location: <destination>, cache-control contains no-store
```

## Notes

- Soul reads the visitor IP from `CF-Connecting-IP` and the country from `CF-IPCountry`,
  both set by Cloudflare. The IP is only used for a one-way visitor hash; it is never stored.
- If the Soul origin can be reached without going through Cloudflare, those headers could be
  forged. That would only skew the stats; nothing about access control depends on them.

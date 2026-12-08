# SEO & Google Search Console handover

## What the site already does

- Every public page is server-rendered HTML (Blade). Crawlers get the title, description and
  book content in the first response, without JavaScript.
- Unique `<title>`, meta description, canonical URL, Open Graph and Twitter tags per page.
- Book pages include `Book` and `BreadcrumbList` JSON-LD. The data comes only from the database:
  no ratings, prices or reviews are invented.
- The homepage includes `Library` and `WebSite` (with `SearchAction`) JSON-LD.
- `/sitemap.xml` is generated on every request from the database. It lists the homepage, the
  catalogue, information pages, categories with published books, and every **published** book,
  with `lastmod`.
- `/robots.txt` allows crawling and disallows `/admin`, `/dashboard`, `/my`, `/borrows`.
- `noindex` pages: sign-in and sign-up, member pages, admin pages, reader pages (the
  canonical points to the book page), and filtered or paginated catalogue views.
- Unpublished books (`is_published = false`) return 404 and are left out of the catalogue and the sitemap.

robots.txt is **not** access control. Private pages are protected by authentication on the server.

## Search Console setup (owner action)

None of these steps has been done yet. They need the owner's Google account and access to the domain's DNS.

1. Open <https://search.google.com/search-console> and add a property.
   - **Domain property** (recommended): add the TXT record Google shows to your DNS.
   - The `*.onrender.com` subdomain can only be added as a **URL-prefix property**. Verify it with
     the HTML-tag method: add the meta tag to `resources/views/layouts/head.blade.php`.
2. Go to **Sitemaps** and submit `https://YOUR-DOMAIN/sitemap.xml`.
3. Go to **URL Inspection** and test the homepage, `/catalog`, and a few `/book/...` URLs.
   Check that "Page is indexable" and the rendered HTML show the book content. Then click
   **Request indexing** for the most important pages.
4. Review **Pages** (indexing report) weekly at first. Common states:
   - "Discovered – currently not indexed": normal for new sites; wait.
   - "Excluded by noindex": expected for sign-in, member, reader, and filtered catalogue pages.
5. Check **Page experience / Core Web Vitals** once enough traffic exists.

Google decides what to crawl, index and rank. Submitting a sitemap does not guarantee
indexing or any ranking.

## Validation tools

- Rich Results Test: <https://search.google.com/test/rich-results> (paste a book URL).
- Schema validator: <https://validator.schema.org/>.

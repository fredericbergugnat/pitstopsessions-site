# Pit Stop Sessions

Static site for pitstopsessions.com. Deployed by Hostinger (Git) from the `main` branch, repository root.

## Blog

- Public: `/blog/` (list, filter by topic), `/blog/<slug>` (article), `/blog/feed.php?lang=en|fr` (RSS), `/blog/sitemap.php`.
- Admin: `/admin/blog/` (articles), `/admin/blog/edit.php` (editor), `/admin/blog/categories.php` (Life / Work topics).
- Tables `blog_categories` and `blog_posts` are created on first request; the eight homepage topics are seeded once.
- Images are resized and stored in `uploads/blog/` next to `pitstop-config.php` (outside public_html, so a redeploy never deletes them) and served by `blog/img.php` at `/blog/img/...`.
- Article HTML is cleaned on save (`clean_html()` in `app/blog.php`): only basic formatting, links and images are kept.

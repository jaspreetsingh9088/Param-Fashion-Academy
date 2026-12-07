# Param Fashion Academy – Website + Admin Panel

A fast, SEO-ready website for **Param Fashion Academy & Param Boutique, Dera Bassi**, with its own admin panel and built-in SEO plugin. No database is needed; content is saved in the `data/` folder.

---

## Option A – Vercel (free) + Upstash Redis

The site runs on Vercel using the community PHP runtime (`vercel.json`). Because Vercel has no permanent disk, content, enquiries, logins and new photos are stored in **Upstash Redis** (free tier).

1. Go to **vercel.com → Add New → Project**, import the GitHub repo `Param-Fashion-Academy`. Framework preset: **Other**. Leave build settings empty. Click **Deploy**.
2. In the project: **Storage → Create / Connect → Upstash (Redis)** → free plan → connect it to this project (all environments). This adds `KV_REST_API_URL` and `KV_REST_API_TOKEN` automatically.
3. **Deployments → Redeploy** so the new variables are used.
4. Open `https://your-project.vercel.app/admin` and create your admin login.
5. Add your own domain in **Settings → Domains**, then set **Website address** in admin → Business info.

Notes for Vercel:
- Photos are resized in the browser before upload (Vercel's PHP has no image library and accepts about 4.5 MB per upload).
- Public pages are cached by Vercel's CDN for 60 seconds, so admin changes appear within a minute.
- "Email me new enquiries" does not work on Vercel (no mail server). Check the Enquiries page or use WhatsApp.

## Option B – normal PHP hosting (Hostinger, GoDaddy, cPanel)

Everything is stored in files; no database or setup needed. Follow sections 1–2 below.

## 1. Requirements

Any normal shared hosting works (Hostinger, GoDaddy, Bluehost, BigRock, etc.):

- PHP 8.0 or newer (8.1+ recommended)
- Apache with `.htaccess` (standard on cPanel / hPanel)
- GD extension (normally on) for image resizing and WebP

## 2. Install (10 minutes)

1. Buy or connect your domain, e.g. `paramfashionacademy.com`, and turn on free **SSL**.
2. Open **File Manager** → `public_html`.
3. Upload `param-fashion-academy.zip` and **Extract** it so that `index.php` sits directly in `public_html`.
4. Make sure the `data` and `uploads` folders are writable (permission **755**; use 775 only if saving fails).
5. Visit `https://yourdomain.com` – the site sets itself up with all content on the first visit.
6. Visit `https://yourdomain.com/admin` – create your **admin username and password**.
7. In admin → **Business info**, set **Website address** to `https://yourdomain.com`.
8. After SSL works, open `.htaccess` and remove the `#` from the two "Force HTTPS" lines.

## 3. Admin panel (`/admin`)

| Section | What you can do |
|---|---|
| **Dashboard** | New enquiries, SEO score, quick actions |
| **Enquiries** | All form submissions. Call / WhatsApp in one tap, mark New → Contacted → Joined, private notes, search, **export to Excel (CSV)** |
| **Pages** | Edit every page: heading, intro, full content (visual editor or HTML), image, SEO |
| **Courses** | Add / edit / delete / reorder courses: summary, level, duration, fees, syllabus, description, FAQs, image, SEO, draft/published |
| **Blog posts** | Write articles, schedule for a future date, draft / publish, SEO |
| **Gallery** | Upload many photos at once, captions, alt text, category, Instagram reel link, order |
| **FAQs** | Questions on Admissions + Home page (sent to Google as FAQ schema) |
| **Media library** | All images, upload, copy URL, delete (protected if the image is in use) |
| **SEO settings** | Title templates, default description & share image, Google Analytics 4, Search Console / Bing / Pinterest verification, robots.txt, extra head code, "hide site from Google" switch |
| **SEO audit** | Score for every page with the exact issues to fix, plus a site checklist |
| **Redirects** | 301 / 302 / 410 redirects (added automatically when you change a URL) |
| **Business info** | Name, phones, WhatsApp, address, hours (text + Google format), map link + embedded map, latitude/longitude, logo, social links, announcement bar, enquiry email alerts |
| **My account** | Change password |

**Forgot password?** Delete `data/users.json` in File Manager, then open `/admin` to create a new login. Content is not affected.

## 4. SEO features (like Yoast / Rank Math)

- Per-page **focus keyword**, SEO title, meta description, URL slug, canonical, noindex
- **Live SEO score** with 13 checks + **Google search preview** while you type
- **Social sharing**: Open Graph + Twitter cards, custom share title/description/image
- **Structured data (JSON-LD)**, automatic: Local Business + Educational Organization (address, phone, hours, geo, map, social), WebSite, WebPage, Breadcrumbs, **Course** (with fees when entered), **FAQPage**, **BlogPosting**, ImageGallery, ItemList
- **XML sitemap** with images at `/sitemap.xml` (updates itself) and editable `/robots.txt`
- Clean URLs (`/courses/suit-stitching-course`), lowercase + trailing-slash redirects
- One H1 per page, breadcrumbs, alt text on all images
- **Speed**: images auto-resized to 1600px, WebP copies served automatically, lazy loading, browser caching and gzip in `.htaccess`
- Local SEO: geo meta tags, areas served, NAP (name/address/phone) on every page

## 5. After going live (important for ranking)

1. **Google Search Console** → add your domain → paste the verification code in *SEO settings* → submit `https://yourdomain.com/sitemap.xml`.
2. **Google Business Profile**: create or claim it with exactly the same name, address and phone. Add the website link.
3. **Google Analytics 4**: paste your `G-XXXXXXX` ID in *SEO settings*.
4. Add the website link to your **Instagram bio** (both accounts).
5. Ask happy students to leave **Google reviews**.
6. Publish a new **blog post** every 2–4 weeks (the editor tells you when it's SEO-ready).
7. In *Business info*, add your **latitude/longitude** (Google Maps → right-click your shop → copy the numbers) and **opening hours**.

## 6. Please check before launch

- **Course fees & duration**: not on Instagram, so the site says "Call for current fees". Fill them in *Courses* if you want them shown.
- **Opening hours, email and map embed**: add them in *Business info*.
- Read through the page text and course descriptions, and change anything that doesn't match how you teach.

## 7. Security built in

Hashed passwords, CSRF protection on every form, login lock after 8 wrong attempts, spam protection on the enquiry form (honeypot + timing + rate limit), HTML cleaning on everything saved, uploads checked as real images and scripts blocked in `uploads/`, private `data/` and `app/` folders blocked from the web.

## 8. Backups

- PHP hosting: download the `data/` and `uploads/` folders once a month.
- Vercel: Upstash keeps your data; you can also use Upstash's backup feature in its console.

## Folder structure

```
index.php        public router
api/index.php    Vercel entry point (vercel.json routes everything here)
admin/           admin panel
app/             code + page templates (blocked from web)
assets/          CSS, JS, favicon
data/            your content as JSON (blocked from web)
uploads/         images
.htaccess        clean URLs, security, caching
```

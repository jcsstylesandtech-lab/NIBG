# Nigerian Indonesian Business Group (NIBG) website

The website of the Nigerian Indonesian Business Group, built with React, Vite and Tailwind CSS.

**Live:** https://jcsstylesandtech-lab.github.io/NIBG/ (GitHub Pages, served from the `gh-pages` branch)

## Run it

Needs Node.js 20 or newer.

```bash
npm install
npm run dev        # local development server
npm run build      # production build into dist/
npm run preview    # serve the production build on http://localhost:4173
```

Pages have clean addresses (`/about`, `/services` …). The server must send
every address to `index.html`: on cPanel the included `.htaccess` does this
(it's in `dist/` after a build, as a hidden file). Old `#about`-style links
forward to the clean address automatically.

## Upload to cPanel (nigeriaindonesiabusinessgroup.com)

```bash
npm run build
cd dist && zip -qr -X ../NIBG-cpanel-upload.zip . -x '*.DS_Store'
```

Upload the zip to `public_html` in File Manager and extract it there.
Once the domain's SSL certificate works, turn on the https redirect in
`public/.htaccess` (instructions inside).

## Redeploy to GitHub Pages

The site lives in the `/NIBG/` folder there, so build with that base, and
give each page its own folder so addresses like `/NIBG/about` load the site.

```bash
BASE_PATH=/NIBG/ npm run build
# copy dist/ to an empty folder, delete .htaccess and contact.php (unused
# there), copy index.html to 404.html and to <page>/index.html for each page
# (about services membership events impact contact privacy terms) so every
# address loads normally, add an empty .nojekyll file, then:
git init -b gh-pages && git add -A && git commit -m "Deploy"
git push -f https://github.com/jcsstylesandtech-lab/NIBG.git gh-pages
node scripts/check-live.mjs https://jcsstylesandtech-lab.github.io/NIBG/
```

## Contact form

`public/contact.php` emails each message to info@nigeriaindonesiabusinessgroup.com
using the Namecheap hosting's mail server (copied into `dist/` by the build).
Upload it with the rest of `dist/` to the domain's `public_html`. Copies of the
site elsewhere (GitHub Pages) post to `https://nigeriaindonesiabusinessgroup.com/contact.php`,
so the script must be live on the domain for any copy to send.
Settings (recipient, sender, allowed sites, rate limit) are at the top of the file.
Tests fake the script's reply, so they never send real email.

## Where things are

| Path | What it holds |
| --- | --- |
| `src/content.js` | All text, contact details, images and the map address. Edit words here. |
| `src/pages/` | One file per page: Home, About, Services, Membership, Events, Impact, Contact, Privacy, Terms. |
| `src/components/` | Header and footer, page blocks, the business clock, cookie consent, legal page layout. |
| `src/motion.js` | Smooth scrolling (Lenis), parallax and scroll animation. |
| `src/index.css` | Colours, type sizes, neumorphism and section styles. |
| `index.html` | Page shell and the logo preloader. |
| `public/img/` | Photos, logo and site icons. |
| `tests/site.spec.js` | Browser tests (Playwright). |

## Tests

```bash
npx playwright test
```

Runs in the installed Google Chrome at desktop and phone sizes against the production build.

## Before launch

- Have the Privacy policy and Terms and conditions reviewed by NIBG's legal adviser.
- Confirm the governance structure, priority sectors and membership details on the site.
- Set the exact office location for the map (`MAP` in `src/content.js`).
- Upload `contact.php`, send a test message from the live site, and check it
  arrives in the info@ inbox (and not in spam).

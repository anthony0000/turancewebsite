# Site previews

Run `php artisan migrate` before using **Admin → Site previews**. Previews use the existing private `public_uploads` disk, so the production `PERSISTENT_UPLOADS_PATH` must remain writable and persistent across deploys. Do not expose that directory through the web server.

## Packaging a website

Upload a ZIP of the built site with `index.html` at its root, or inside a single top-level folder such as `dist/` (the folder is stripped). ZIPs made with macOS Finder work as-is: `__MACOSX/`, `._*` and `.DS_Store` entries are ignored. Build with relative asset paths (for Vite, `base: './'`); root-absolute paths like `/assets/app.js` will not resolve.

HTML, CSS, JavaScript, JSON, images (including SVG), fonts, audio, video and WebAssembly are served. Other files, such as source maps or server code, are skipped, and the success message lists them. Limits: 50 MB compressed, 100 MB expanded, 300 files, 10 MB per file.

The site runs in a sandboxed frame with an opaque origin: network requests (`fetch`, XHR, WebSockets), form submissions and third-party assets are blocked.

## Sharing a proposal

The same page can create a limited link for an existing Proposal Studio proposal, without a ZIP. Creating its first limited link permanently closes that proposal's old unrestricted `/p/{token}` URL. For that reason proposal links can be revoked but not deleted. The first counted open moves a `sent` proposal to `viewed`. Proposal images on the public disk keep their public URLs, so do not use this option for secret image assets.

## How access works

- Each load of `/preview/{token}` by a client counts as one open, refreshes included. When the open limit is reached, new loads show the "unavailable" page.
- Loads by a signed-in admin with the Site previews permission are not counted and show an "Admin view · not counted" badge.
- A counted open issues a signed grant, valid for 30 minutes (capped by the link's expiry), that is embedded in the frame's URL path (`/preview/{token}/v/{grant}/…`). Relative asset URLs inherit it. Cookies are not used: browsers do not send SameSite session cookies from a sandboxed frame.
- Revoking or expiring a link stops all file requests at once, including for viewers who already have the page open.
- Preview URLs are excluded from website visit analytics, so share tokens never appear there.
- **Delete** (website previews only) removes the record and its `site-previews/{uuid}` folder.

## Limits of protection

These controls limit access to the hosted preview. A browser must receive the rendered HTML, CSS, JavaScript and images, so a determined viewer can inspect or save them and can capture their screen. The isolated frame, watermark, no-store headers and search-engine exclusion are deterrents and isolation measures, not DRM. Never include secrets or unreleased source in a preview package.

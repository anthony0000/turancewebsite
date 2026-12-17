User-agent: *
Content-Signal: search=yes, ai-train=no
Allow: /
Disallow: /admin/
Disallow: /p/
Disallow: /vendor/

User-agent: GPTBot
Content-Signal: search=yes, ai-train=no
Allow: /
Disallow: /admin/
Disallow: /p/

User-agent: ChatGPT-User
Content-Signal: search=yes, ai-train=no
Allow: /
Disallow: /admin/
Disallow: /p/

User-agent: ClaudeBot
Content-Signal: search=yes, ai-train=no
Allow: /
Disallow: /admin/
Disallow: /p/

User-agent: PerplexityBot
Content-Signal: search=yes, ai-train=no
Allow: /
Disallow: /admin/
Disallow: /p/

Sitemap: {{ rtrim(config('seo.site_url'), '/') }}/sitemap.xml

import type { APIRoute } from 'astro';
import { url } from '../lib/url.js';

const pages = ['', 'services', 'about', 'contacts', 'privacy'];

export const GET: APIRoute = ({ site }) => {
	const abs = (p: string) => new URL(url(p), site).href;
	const entries = pages.flatMap((p) =>
		['ru', 'en'].map((lang) => {
			const path = p ? `${lang}/${p}` : lang;
			const alt = (l: string) => abs(p ? `${l}/${p}` : l);
			return `  <url>
    <loc>${abs(path)}</loc>
    <xhtml:link rel="alternate" hreflang="ru" href="${alt('ru')}"/>
    <xhtml:link rel="alternate" hreflang="en" href="${alt('en')}"/>
  </url>`;
		})
	);
	const body = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
${entries.join('\n')}
</urlset>
`;
	return new Response(body, { headers: { 'Content-Type': 'application/xml; charset=utf-8' } });
};

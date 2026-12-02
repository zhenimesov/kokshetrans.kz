import type { APIRoute } from 'astro';
import { url } from '../lib/url.js';

export const GET: APIRoute = ({ site }) => {
	const body = `User-agent: *
Disallow: ${url('ru/login')}
Disallow: ${url('en/login')}

Sitemap: ${new URL(url('sitemap.xml'), site).href}
`;
	return new Response(body, { headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
};

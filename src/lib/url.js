// Все внутренние ссылки строятся отсюда: при переезде на другой хостинг
// достаточно поменять `base` в astro.config.mjs.
const BASE = import.meta.env.BASE_URL.replace(/\/?$/, '/');

/** url('ru/services#rail') → '/kokshetrans.kz/ru/services/#rail' */
export function url(path = '') {
  let [p, hash] = path.replace(/^\//, '').split('#');
  if (p && !/\.[a-z0-9]+$/i.test(p) && !p.endsWith('/')) p += '/';
  return BASE + p + (hash ? '#' + hash : '');
}

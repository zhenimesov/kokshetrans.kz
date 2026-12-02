// Заявки уходят в send.php на нашем хостинге (public/send.php).
// Токен Telegram хранится только на сервере, в браузер он не попадает.
export const LEAD_ENDPOINT = `${import.meta.env.BASE_URL.replace(/\/?$/, '/')}send.php`;

/**
 * Отправляет заявку. Возвращает true при успехе, иначе бросает ошибку.
 * @param {{source: 'contact'|'cta', name: string, phone: string, cargo?: string, website?: string}} data
 */
export async function sendLead(data) {
  const res = await fetch(LEAD_ENDPOINT, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  });

  const result = await res.json().catch(() => null);
  if (!res.ok || !result?.ok) throw new Error(result?.error || 'Lead API error');
  return true;
}

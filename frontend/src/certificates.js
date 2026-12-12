export const CERTIFICATE_TEMPLATE_URL = 'https://raw.githubusercontent.com/nooorweb/mangement/0ce83849f70fe7d2d6d19594e485ba6abd527e46/backend/certificate%20template/certificate.jpeg';

export function certificateDate(value) {
  if (!value) return '—';
  const date = new Date(`${value}T00:00:00`);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString('en-PK', { timeZone: 'Asia/Karachi' });
}

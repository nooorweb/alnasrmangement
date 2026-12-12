export const CERTIFICATE_TEMPLATE_URL = `${import.meta.env?.BASE_URL || '/'}certificate-template.jpeg`;

export function certificateDate(value) {
  if (!value) return '—';
  const date = new Date(`${value}T00:00:00`);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString('en-PK', { timeZone: 'Asia/Karachi' });
}

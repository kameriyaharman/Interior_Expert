export const C = {
  ink: '#1f2a2a',
  ink2: '#2d3a3a',
  gold: '#b8893a',
  gold2: '#d9b36c',
  cream: '#f5f1ea',
  card: '#ffffff',
  line: '#e6dfd3',
  muted: '#7a7468',
  red: '#c0392b',
  green: '#2e7d4f',
  blue: '#2f6690',
  amber: '#9a6a12',
};

export const ROOM_ICONS = {
  kitchen: '🍳',
  wardrobe: '🚪',
  living: '🛋',
  bedroom: '🛏',
  ceiling: '💡',
  office: '🏢',
  other: '🏠',
};

export function inr(n) {
  const v = Math.round(Number(n) || 0);
  return '₹' + v.toLocaleString('en-IN');
}

export function inrShort(n) {
  const v = Number(n) || 0;
  if (Math.abs(v) >= 10000000) return '₹' + +(v / 10000000).toFixed(2) + ' Cr';
  if (Math.abs(v) >= 100000) return '₹' + +(v / 100000).toFixed(1) + ' L';
  if (Math.abs(v) >= 1000) return '₹' + +(v / 1000).toFixed(1) + 'k';
  return inr(v);
}

/** Типы аксессуаров: значение в БД → подпись в UI */
export const ACCESSORY_TYPE_OPTIONS = [
  { value: 'title', label: 'Звание', tabLabel: 'Звания' },
  { value: 'frame', label: 'Рамка аватара', tabLabel: 'Рамка аватара' },
  { value: 'icon', label: 'Иконка', tabLabel: 'Иконки' },
];

export const ACCESSORY_TYPE_LABELS = {
  title: 'Звание',
  frame: 'Рамка аватара',
  icon: 'Иконка',
  // legacy в старых записях
  avatar_overlay: 'Рамка аватара',
};

/** Для формы: старый тип avatar_overlay → frame */
export function normalizeAccessoryType(type) {
  return type === 'avatar_overlay' ? 'frame' : type;
}

export function getAccessoryTypeLabel(type) {
  return ACCESSORY_TYPE_LABELS[type] || type;
}

export function filterAccessoriesByCategory(items, category) {
  if (category === 'frame') {
    return items.filter((a) => a.type === 'frame' || a.type === 'avatar_overlay');
  }
  return items.filter((a) => a.type === category);
}

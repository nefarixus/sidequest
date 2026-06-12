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

/** Слот экипировки на сервере (тип frame → overlay на аватаре) */
export function getAccessoryEquipSlot(type) {
  if (type === 'title') return 'title';
  if (type === 'frame' || type === 'avatar_overlay') return 'overlay';
  if (type === 'icon') return 'icon';
  return type;
}

/** Слот для unequip — совпадает с equip; frame учитывает legacy slot */
export function getAccessoryUnequipSlot(type) {
  return getAccessoryEquipSlot(type);
}

/** Рамка на аватаре из ответа /api/accessories/profile equipped */
export function findEquippedAvatarFrame(equipped = []) {
  const overlay = equipped.find((e) => e.slot === 'overlay');
  if (overlay?.accessory?.image_url) return overlay;
  const legacy = equipped.find((e) => e.slot === 'frame');
  if (legacy?.accessory?.image_url) return legacy;
  return overlay || legacy || null;
}

/** CSS-рамка шапки профиля (старые рамки без картинки, neon-frame и т.д.) */
export function getProfileHeaderFrameSlug(equipped = []) {
  if (findEquippedAvatarFrame(equipped)?.accessory?.image_url) return '';
  const legacy = equipped.find((e) => e.slot === 'frame');
  return legacy?.accessory?.slug || '';
}

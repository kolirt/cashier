// Ukrainian display names for permission sections / actions / scopes.
// Unknown values fall back to the raw key so a new backend section never breaks the UI.

const SECTION_LABELS: Record<string, string> = {
  'users': 'Користувачі',
  'shops': 'Магазини',
  'kitchens': 'Кухні',
  'zones': 'Зони',
  'delivery-methods': 'Способи доставки',
  'payment-methods': 'Способи оплати',
  'catalog': 'Каталог',
  'promo': 'Промо',
  'content': 'Контент',
  'clients': 'Клієнти',
  'loyalty': 'Лояльність',
  'orders': 'Замовлення',
  'fiscal': 'Фіскалізація',
  'call-center': 'Кол-центр',
  'settings': 'Налаштування',
  'regions': 'Регіони'
}

const ACTION_LABELS: Record<string, string> = {
  view: 'Перегляд',
  create: 'Створення',
  update: 'Редагування',
  delete: 'Видалення',
  use: 'Використання'
}

const SCOPE_LABELS: Record<string, string> = {
  all: 'Всі',
  shop: 'Магазини',
  shops: 'Магазини',
  region: 'Регіони',
  regions: 'Регіони'
}

function getSectionLabel(section: string): string {
  return SECTION_LABELS[section] ?? section
}

function getActionLabel(action: string): string {
  return ACTION_LABELS[action] ?? action
}

function getScopeLabel(scope: string): string {
  return SCOPE_LABELS[scope] ?? scope
}

export { getActionLabel, getScopeLabel, getSectionLabel }

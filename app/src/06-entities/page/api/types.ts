// Field type rendered by DynamicField. Unknown backend types fall back to a raw text field.
type PageFieldType =
  | 'input'
  | 'textarea'
  | 'boolean'
  | 'image'
  | 'pdf'
  | 'icon-select'
  | 'category-select'
  | 'product-select'
  | 'hour-select'

// One field of an addition's object/array structure (the schema, not the value).
type PageFieldSchema = {
  label: string
  type: PageFieldType
  // Laravel-style rules, e.g. `required|string|max:255` or a list of rule strings.
  // Enforced server-side; the client relies on the 422 form-sink to surface violations.
  rules: string | string[]
  // Non-null on non-translatable scalar fields, e.g. `int` → number input.
  cast: string | null
  translatable: boolean
}

// Map of field key → schema for an addition's object or array-item shape.
type PageFieldStructure = Record<string, PageFieldSchema>

// A stored file of an addition, resolvable by uuid to an absolute URL.
type PageFile = {
  uuid: string
  url: string
}

// Translatable field value: locale → string (a locale may be unset → null while editing).
// Image/pdf fields store a file uuid string.
type PageFieldValue = Record<string, string | null> | string | boolean | number | null

// One content block of a page.
type PageAddition = {
  id: string
  key: string
  title: string
  description: string
  array_item_title: string
  // Exactly one of object/array structure is set; it defines the block's fields.
  object_structure: PageFieldStructure | null
  array_structure: PageFieldStructure | null
  // The current values matching the structure above.
  object_data: Record<string, PageFieldValue> | null
  array_data: Array<Record<string, PageFieldValue>> | null
  sort_order: number
  files: PageFile[]
}

type PageType = 'system' | 'custom'

// List/summary shape (no additions).
type Page = {
  id: string
  shop_id: string
  type: PageType
  key: string
  title: Record<string, string>
  createdAt: string
  updatedAt: string
}

// Detail shape: a page with its content blocks.
type PageDetail = Page & {
  additions: PageAddition[]
}

type PagesListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type {
  Page,
  PageAddition,
  PageDetail,
  PageFieldSchema,
  PageFieldStructure,
  PageFieldType,
  PageFieldValue,
  PageFile,
  PageType,
  PagesListMeta
}

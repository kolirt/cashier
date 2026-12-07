type ShopType = 'web' | 'glovo'

type ShopAuthMethod = 'phone_otp' | 'email_password' | 'google'

type ShopSmtpEncryption = 'tls' | 'ssl'

// Public projection returned by the backend — never includes the password.
type ShopSmtpConfig = {
  host: string
  port: number
  username: string | null
  encryption: ShopSmtpEncryption | null
  from_address: string
  from_name: string | null
}

type Shop = {
  id: string
  name: string
  type: ShopType
  // Null for glovo shops (no storefront).
  domain: string | null
  api_domain: string | null
  languages: string[]
  default_language: string
  auth_methods: ShopAuthMethod[]
  // Null when SMTP is not configured (and always null for glovo shops).
  smtp_config: ShopSmtpConfig | null
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type ShopsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Shop, ShopAuthMethod, ShopSmtpConfig, ShopSmtpEncryption, ShopsListMeta, ShopType }

import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, promoAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, promoAccessMiddleware] }, [
    page('certificates', RouteNames.Certificates, () => import('@/02-pages/ui/certificates/CertificatesPage.vue')),
    page('certificates/create', RouteNames.CertificateCreate, () => import('@/02-pages/ui/certificates/CertificateCreatePage.vue')),
    page('certificates/:id', RouteNames.CertificateEdit, () => import('@/02-pages/ui/certificates/CertificateEditPage.vue'))
  ])
]

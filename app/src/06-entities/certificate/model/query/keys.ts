import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetCertificatesParams } from '../../api'

const certificateKeys = createQueryKeys('certificate', {
  list: (params: GetCertificatesParams) => [params],
  detail: (id: string) => [id]
})

export { certificateKeys }

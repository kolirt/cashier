import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetFiscalConditionsParams } from '../../api'

const fiscalConditionKeys = createQueryKeys('fiscal-condition', {
  list: (params: GetFiscalConditionsParams) => [params],
  detail: (id: string) => [id]
})

export { fiscalConditionKeys }

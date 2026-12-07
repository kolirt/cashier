import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { PageFile } from './types'

type UploadAdditionFileResponse = {
  ok: true
  result: PageFile
}

// Multipart upload of a single addition file — no `asJson`, http-request builds FormData.
// Returns the stored file's uuid + url; the uuid is then written into the field's data.
async function uploadAdditionFile(pageId: string, additionId: string, file: File) {
  const { post } = useHttpRequest()
  return post<UploadAdditionFileResponse>(`/api/crm/pages/${pageId}/additions/${additionId}/files`, { file })
}

export { uploadAdditionFile, type UploadAdditionFileResponse }

import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { uploadAdditionFile } from '../../api'
import { pageKeys } from '../query/keys'

type UploadAdditionFileVariables = {
  pageId: string
  additionId: string
  file: File
}

function useUploadAdditionFileAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ pageId, additionId, file }: UploadAdditionFileVariables) =>
      uploadAdditionFile(pageId, additionId, file),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: pageKeys._def })
    }
  })
}

export { useUploadAdditionFileAction }

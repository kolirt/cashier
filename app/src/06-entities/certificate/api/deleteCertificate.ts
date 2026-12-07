import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteCertificateResponse = {
  ok: true
}

async function deleteCertificate(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteCertificateResponse>(`/api/crm/certificates/${id}`, {}, { asJson: true })
}

export { deleteCertificate, type DeleteCertificateResponse }

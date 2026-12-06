export type Jenjang = 'paud' | 'sd' | 'mi' | 'smp' | 'mts' | 'sma' | 'ma' | 'smk' | 'bimbel'
export type NetworkPreset = 'umum' | 'kemenag' | 'jsit' | 'jsan' | 'yayasan'

export const jenjangOptions: Record<Jenjang, string> = {
  paud: 'PAUD/TK/RA', sd: 'SD', mi: 'MI', smp: 'SMP', mts: 'MTs', sma: 'SMA', ma: 'MA', smk: 'SMK', bimbel: 'Bimbel',
}

export const networkOptions: Record<NetworkPreset, string> = {
  umum: 'Umum / Pemerintah', kemenag: 'Kemenag', jsit: 'JSIT', jsan: 'JSAN / Sekolah Alam', yayasan: 'Yayasan / Mandiri',
}

export interface Terminology {
  jenjang_label: string
  network_label: string
  student_organization: string
  orientation: string
  report_export: string
  curriculum_document: string
  supervision: string
  school_identifier: string
  educator: string
  student: string
  class: string
  industry_internship: string | null
  narrative_report: string | null
}

export function isKemenagSchool(networkPreset?: string | null, jenjang?: string | null): boolean {
  if ((networkPreset || '').toLowerCase().includes('kemenag')) return true
  return ['mi', 'mts', 'ma'].includes((jenjang || '').toLowerCase())
}

export function terminologyFor(jenjang: string, network: string): Terminology {
  const level = (Object.keys(jenjangOptions) as Jenjang[]).includes(jenjang as Jenjang) ? jenjang as Jenjang : 'sd'
  const preset = (Object.keys(networkOptions) as NetworkPreset[]).includes(network as NetworkPreset) ? network as NetworkPreset : 'umum'
  const madrasah = ['mi', 'mts', 'ma', 'smk'].includes(level)
  const bimbel = level === 'bimbel'
  return {
    jenjang_label: jenjangOptions[level],
    network_label: networkOptions[preset],
    student_organization: ['paud', 'sd', 'bimbel'].includes(level) ? 'Kegiatan Siswa' : madrasah ? 'OSIM' : 'OSIS',
    orientation: bimbel ? 'Orientasi Peserta' : madrasah ? 'MATSAMA' : 'MPLS',
    report_export: bimbel ? 'Laporan Tryout & Progress' : madrasah ? 'RDM' : 'e-Rapor / Dapodik',
    curriculum_document: bimbel ? 'Silabus Program' : madrasah ? 'KURMA / KSP Madrasah' : 'KSP / Kurikulum Satuan',
    supervision: madrasah ? 'PKKM' : 'PKKS',
    school_identifier: madrasah ? 'NPSN / NSM' : 'NPSN',
    educator: bimbel ? 'Tentor / Pengajar' : 'Guru',
    student: bimbel ? 'Peserta' : 'Siswa',
    class: bimbel ? 'Kelas Program' : 'Rombel',
    industry_internship: level === 'smk' ? 'PKL / Prakerin' : null,
    narrative_report: level === 'paud' || preset === 'jsan' ? 'Rapor Narasi Perkembangan Anak' : null,
  }
}

export function featurePresetFor(jenjang: string, network: string): Record<string, boolean> {
  const level = (Object.keys(jenjangOptions) as Jenjang[]).includes(jenjang as Jenjang) ? jenjang as Jenjang : 'sd'
  const preset = (Object.keys(networkOptions) as NetworkPreset[]).includes(network as NetworkPreset) ? network as NetworkPreset : 'umum'
  const features: Record<string, boolean> = {
    akademik: true, elearning: true, rapor: true, presensi: true, keuangan: true, wakamad: true, ai: true, cbt: true,
    jurusan: false, osis: false, pkl: false, tryout: false, paket: false, tentor: false, narasi: false,
  }
  if (level === 'paud') Object.assign(features, { cbt: false, jurusan: false, osis: false, narasi: true })
  else if (['sd', 'mi', 'smp', 'mts'].includes(level)) features.jurusan = false
  else if (level === 'smk') Object.assign(features, { jurusan: true, pkl: true })
  else if (level === 'bimbel') Object.assign(features, { cbt: true, tryout: true, paket: true, tentor: true, presensi: false, jurusan: false, osis: false })
  if (preset === 'jsan') features.narasi = true
  if (preset === 'jsit') features.ai = true
  return features
}

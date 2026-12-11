package id.nos.core.branding

data class BrandingData(
    val nama_sekolah: String,
    val nama_aplikasi: String,
    val kode_sekolah: String,
    val npsn: String,
    val jenjang: Int,
    val logo_url: String?,
    val warna_primer: String,
    val warna_aksen: String,
    val tahun_ajaran: String,
    val semester: String,
    val id_smt: Int,
    val server_time: String
)

data class BrandingResponse(
    val status: Boolean,
    val code: Int,
    val data: BrandingData
)

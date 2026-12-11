package id.nos.core.network

import com.google.gson.annotations.SerializedName

// --- Auth ---
data class LoginRequest(
    @SerializedName("username") val username: String,
    @SerializedName("password") val password: String,
    @SerializedName("device_info") val deviceInfo: String = ""
)

data class LoginResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: LoginData?,
    @SerializedName("message") val message: String = ""
)

data class LoginData(
    @SerializedName("access_token") val accessToken: String,
    @SerializedName("refresh_token") val refreshToken: String,
    @SerializedName("expires_in") val expiresIn: Int,
    @SerializedName("role") val role: String
)

data class RefreshRequest(
    @SerializedName("refresh_token") val refreshToken: String
)

data class TokenResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: TokenData?,
    @SerializedName("message") val message: String = ""
)

data class TokenData(
    @SerializedName("access_token") val accessToken: String,
    @SerializedName("expires_in") val expiresIn: Int
)

data class LogoutRequest(
    @SerializedName("refresh_token") val refreshToken: String
)

data class ProfileResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: ProfileData?,
    @SerializedName("message") val message: String = ""
)

data class ProfileData(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("username") val username: String,
    @SerializedName("display_name") val displayName: String,
    @SerializedName("role") val role: String,
    @SerializedName("groups") val groups: List<String>,
    @SerializedName("tenant_db") val tenantDb: String
)

// --- Device ---
data class DeviceRegisterRequest(
    @SerializedName("fcm_token") val fcmToken: String,
    @SerializedName("device_info") val deviceInfo: String = ""
)

data class DeviceUnregisterRequest(
    @SerializedName("fcm_token") val fcmToken: String = ""
)

// --- Generic ---
data class GenericResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("message") val message: String = ""
)

// --- Branding ---
data class BrandingResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: BrandingData?,
    @SerializedName("message") val message: String = ""
)

data class BrandingData(
    @SerializedName("nama_sekolah") val namaSekolah: String,
    @SerializedName("nama_aplikasi") val namaAplikasi: String,
    @SerializedName("kode_sekolah") val kodeSekolah: String,
    @SerializedName("npsn") val npsn: String,
    @SerializedName("jenjang") val jenjang: Int,
    @SerializedName("logo_url") val logoUrl: String,
    @SerializedName("warna_primer") val warnaPrimer: String,
    @SerializedName("warna_aksen") val warnaAksen: String,
    @SerializedName("tahun_ajaran") val tahunAjaran: String,
    @SerializedName("semester") val semester: String,
    @SerializedName("id_smt") val idSmt: Int,
    @SerializedName("server_time") val serverTime: String
)

// --- Siswa ---
data class SiswaDashboardResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: Map<String, Any>?,
    @SerializedName("message") val message: String = ""
)

data class ScheduleResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: List<Map<String, Any>>?,
    @SerializedName("message") val message: String = ""
)

data class AttendanceResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: List<Map<String, Any>>?,
    @SerializedName("message") val message: String = ""
)

// --- Orang Tua ---
data class ChildrenResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: List<Map<String, Any>>?,
    @SerializedName("message") val message: String = ""
)

data class FinanceResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: Map<String, Any>?,
    @SerializedName("message") val message: String = ""
)

data class LeaveRequest(
    @SerializedName("id_siswa") val idSiswa: Int,
    @SerializedName("tanggal") val tanggal: String,
    @SerializedName("keterangan") val keterangan: String,
    @SerializedName("jenis_izin") val jenisIzin: String = "izin"
)

// --- Guru ---
data class JadwalResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: List<JadwalItem>?,
    @SerializedName("message") val message: String = ""
)

data class JadwalItem(
    @SerializedName("hari") val hari: String,
    @SerializedName("jam_ke") val jamKe: Int,
    @SerializedName("nama_kelas") val namaKelas: String,
    @SerializedName("nama_mapel") val namaMapel: String,
    @SerializedName("jam_mulai") val jamMulai: String,
    @SerializedName("jam_selesai") val jamSelesai: String
)

data class RadarKbmResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: List<RadarKbmItem>?,
    @SerializedName("message") val message: String = ""
)

data class RadarKbmItem(
    @SerializedName("id_kelas") val idKelas: Int,
    @SerializedName("nama_kelas") val namaKelas: String,
    @SerializedName("status") val status: String,
    @SerializedName("nama_guru") val namaGuru: String?
)

data class ScanRequest(
    @SerializedName("qr_code") val qrCode: String
)

data class ScanResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("data") val data: Map<String, Any>?,
    @SerializedName("message") val message: String = ""
)

data class CheckinRequest(
    @SerializedName("id_kelas") val idKelas: Int,
    @SerializedName("jam_ke") val jamKe: Int,
    @SerializedName("catatan") val catatan: String = ""
)

package id.nos.core.network

import retrofit2.http.*

interface NosApiService {
    // Auth
    @POST("api/v1/auth/login")
    suspend fun login(@Body request: LoginRequest): LoginResponse

    @POST("api/v1/auth/refresh")
    suspend fun refresh(@Body request: RefreshRequest): TokenResponse

    @POST("api/v1/auth/logout")
    suspend fun logout(@Body request: LogoutRequest)

    @GET("api/v1/auth/me")
    suspend fun getProfile(): ProfileResponse

    // Device
    @POST("api/v1/auth/device/register")
    suspend fun registerDevice(@Body request: DeviceRegisterRequest): GenericResponse

    @DELETE("api/v1/auth/device/unregister")
    suspend fun unregisterDevice(@Body request: DeviceUnregisterRequest): GenericResponse

    // Branding
    @GET("api/v1/public/branding")
    suspend fun getBranding(): BrandingResponse

    // Siswa
    @GET("api/v1/siswa/dashboard")
    suspend fun getSiswaDashboard(): SiswaDashboardResponse

    @GET("api/v1/siswa/schedule")
    suspend fun getSiswaSchedule(): ScheduleResponse

    @GET("api/v1/siswa/attendance")
    suspend fun getSiswaAttendance(): AttendanceResponse

    // Orang Tua
    @GET("api/v1/orangtua/children")
    suspend fun getChildren(): ChildrenResponse

    @GET("api/v1/orangtua/attendance")
    suspend fun getOrangtuaAttendance(@Query("id_siswa") idSiswa: Int): AttendanceResponse

    @GET("api/v1/orangtua/finance")
    suspend fun getFinance(@Query("id_siswa") idSiswa: Int): FinanceResponse

    @POST("api/v1/orangtua/attendance/leave")
    suspend fun submitLeave(@Body request: LeaveRequest): GenericResponse

    // Guru
    @GET("api/v1/guru/jadwal")
    suspend fun getJadwalGuru(): JadwalResponse

    @GET("api/v1/presensi/kbm/radar")
    suspend fun getRadarKbm(@Query("jam_ke") jamKe: Int): RadarKbmResponse

    @POST("api/v1/presensi/gate/scan")
    suspend fun scanGerbang(@Body request: ScanRequest): ScanResponse

    @POST("api/v1/presensi/kbm/checkin")
    suspend fun checkinKbm(@Body request: CheckinRequest): GenericResponse
}

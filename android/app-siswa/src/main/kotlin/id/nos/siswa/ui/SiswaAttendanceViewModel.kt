package id.nos.siswa.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.network.NosApiService
import id.nos.core.ui.UiState
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

data class AttendanceRecord(
    val tanggal: String,
    val status: String
)

/**
 * ViewModel for SiswaAttendanceScreen.
 * Fetches 30-day attendance from GET /api/v1/siswa/attendance.
 * Caches to DataStore key `siswa_attendance_cache` with timestamp.
 */
class SiswaAttendanceViewModel(
    private val apiService: NosApiService,
    private val cacheStore: SiswaCacheStore
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<List<AttendanceRecord>>>(UiState.Loading)
    val state: StateFlow<UiState<List<AttendanceRecord>>> = _state

    init {
        loadAttendance()
    }

    fun loadAttendance() {
        _state.value = UiState.Loading
        viewModelScope.launch {
            try {
                val response = apiService.getSiswaAttendance()
                val records = response.data?.map { item ->
                    AttendanceRecord(
                        tanggal = item["tanggal"]?.toString() ?: "",
                        status = item["status"]?.toString() ?: "-"
                    )
                } ?: emptyList()
                cacheStore.saveAttendance(records)
                _state.value = UiState.Success(records)
            } catch (e: retrofit2.HttpException) {
                if (e.code() == 401) {
                    _state.value = UiState.Error("Sesi habis, silakan masuk kembali", isAuthError = true)
                } else {
                    tryLoadFromCache("Gagal memuat presensi")
                }
            } catch (e: IOException) {
                tryLoadFromCache("Gagal terhubung ke server")
            }
        }
    }

    private suspend fun tryLoadFromCache(fallbackMessage: String) {
        val cached = cacheStore.getAttendance()
        if (cached != null) {
            _state.value = UiState.Success(cached)
        } else {
            _state.value = UiState.Error(fallbackMessage)
        }
    }
}

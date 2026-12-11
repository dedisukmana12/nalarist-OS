package id.nos.siswa.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.network.NosApiService
import id.nos.core.ui.UiState
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

data class ScheduleEntry(
    val hari: String,
    val mapel: String,
    val jamMulai: String,
    val jamSelesai: String,
    val guru: String,
    val ruang: String
)

/**
 * ViewModel for SiswaScheduleScreen.
 * Fetches schedule from GET /api/v1/siswa/schedule.
 * Caches to DataStore key `siswa_schedule_cache` with timestamp.
 * School week is Senin–Sabtu (6 days per ADR domain rule).
 */
class SiswaScheduleViewModel(
    private val apiService: NosApiService,
    private val cacheStore: SiswaCacheStore
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<List<ScheduleEntry>>>(UiState.Loading)
    val state: StateFlow<UiState<List<ScheduleEntry>>> = _state

    init {
        loadSchedule()
    }

    fun loadSchedule() {
        _state.value = UiState.Loading
        viewModelScope.launch {
            try {
                val response = apiService.getSiswaSchedule()
                val entries = response.data?.map { item ->
                    ScheduleEntry(
                        hari = item["hari"]?.toString() ?: "",
                        mapel = item["nama_mapel"]?.toString() ?: "",
                        jamMulai = item["jam_mulai"]?.toString() ?: "",
                        jamSelesai = item["jam_selesai"]?.toString() ?: "",
                        guru = item["nama_guru"]?.toString() ?: "",
                        ruang = item["ruang"]?.toString() ?: ""
                    )
                } ?: emptyList()
                cacheStore.saveSchedule(entries)
                _state.value = UiState.Success(entries)
            } catch (e: retrofit2.HttpException) {
                if (e.code() == 401) {
                    _state.value = UiState.Error("Sesi habis, silakan masuk kembali", isAuthError = true)
                } else {
                    tryLoadFromCache("Gagal memuat jadwal")
                }
            } catch (e: IOException) {
                tryLoadFromCache("Gagal terhubung ke server")
            }
        }
    }

    private suspend fun tryLoadFromCache(fallbackMessage: String) {
        val cached = cacheStore.getSchedule()
        if (cached != null) {
            _state.value = UiState.Success(cached)
        } else {
            _state.value = UiState.Error(fallbackMessage)
        }
    }
}

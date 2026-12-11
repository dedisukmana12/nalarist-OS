package id.nos.siswa.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.network.NosApiService
import id.nos.core.ui.UiState
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

data class CbtSchedule(
    val judul: String,
    val waktuMulai: String,
    val waktuSelesai: String
)

data class SiswaDashboard(
    val namaSiswa: String,
    val kelas: String,
    val statusPresensiHariIni: String,
    val jadwalCbtAktif: List<CbtSchedule>
)

/**
 * ViewModel for SiswaDashboardScreen.
 * Fetches dashboard data from GET /api/v1/siswa/dashboard.
 * Caches response to DataStore key `siswa_dashboard_cache` with timestamp.
 * On 401: signals auth error so screen can redirect to login.
 */
class SiswaDashboardViewModel(
    private val apiService: NosApiService,
    private val cacheStore: SiswaCacheStore
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<SiswaDashboard>>(UiState.Loading)
    val state: StateFlow<UiState<SiswaDashboard>> = _state

    init {
        loadDashboard()
    }

    fun loadDashboard() {
        _state.value = UiState.Loading
        viewModelScope.launch {
            try {
                val response = apiService.getSiswaDashboard()
                val data = response.data ?: emptyMap()

                @Suppress("UNCHECKED_CAST")
                val cbtList = (data["jadwal_cbt_aktif"] as? List<Map<String, Any>>)
                    ?.map { item ->
                        CbtSchedule(
                            judul = item["judul"]?.toString() ?: "",
                            waktuMulai = item["waktu_mulai"]?.toString() ?: "",
                            waktuSelesai = item["waktu_selesai"]?.toString() ?: ""
                        )
                    } ?: emptyList()

                val dashboard = SiswaDashboard(
                    namaSiswa = data["nama_siswa"]?.toString() ?: "",
                    kelas = data["kelas"]?.toString() ?: "",
                    statusPresensiHariIni = data["status_presensi"]?.toString() ?: "-",
                    jadwalCbtAktif = cbtList
                )
                cacheStore.saveDashboard(dashboard)
                _state.value = UiState.Success(dashboard)
            } catch (e: retrofit2.HttpException) {
                if (e.code() == 401) {
                    _state.value = UiState.Error("Sesi habis, silakan masuk kembali", isAuthError = true)
                } else {
                    tryLoadFromCache("Gagal memuat dashboard")
                }
            } catch (e: IOException) {
                tryLoadFromCache("Gagal terhubung ke server")
            }
        }
    }

    private suspend fun tryLoadFromCache(fallbackMessage: String) {
        val cached = cacheStore.getDashboard()
        if (cached != null) {
            _state.value = UiState.Success(cached)
        } else {
            _state.value = UiState.Error(fallbackMessage)
        }
    }
}

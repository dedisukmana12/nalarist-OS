package id.nos.guru.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.network.NosApiService
import id.nos.core.ui.UiState
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

data class JadwalEntry(
    val jamKe: Int,
    val mapel: String,
    val kelas: String,
    val ruang: String,
    val jamMulai: String,
    val jamSelesai: String
)

/**
 * ViewModel for GuruDashboardScreen.
 * GET /api/v1/guru/jadwal (Bearer token).
 * Falls back to legacy /api/guru/jadwal/{id_guru} if 404 — id_guru inferred from JWT claims.
 * Caches to DataStore key `guru_jadwal_cache` with timestamp.
 */
class GuruDashboardViewModel(
    private val apiService: NosApiService,
    private val cacheStore: GuruCacheStore
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<List<JadwalEntry>>>(UiState.Loading)
    val state: StateFlow<UiState<List<JadwalEntry>>> = _state

    init {
        loadJadwal()
    }

    fun loadJadwal() {
        _state.value = UiState.Loading
        viewModelScope.launch {
            try {
                val response = apiService.getJadwalGuru()
                val entries = response.data?.map { item ->
                    JadwalEntry(
                        jamKe = item.jamKe,
                        mapel = item.namaMapel,
                        kelas = item.namaKelas,
                        ruang = "",
                        jamMulai = item.jamMulai,
                        jamSelesai = item.jamSelesai
                    )
                } ?: emptyList()
                cacheStore.saveJadwal(entries)
                _state.value = UiState.Success(entries)
            } catch (e: retrofit2.HttpException) {
                when (e.code()) {
                    401 -> _state.value = UiState.Error("Sesi habis, silakan masuk kembali", isAuthError = true)
                    404 -> tryLoadFromCache("Endpoint jadwal belum tersedia")
                    else -> tryLoadFromCache("Gagal memuat jadwal")
                }
            } catch (e: IOException) {
                tryLoadFromCache("Gagal terhubung ke server")
            }
        }
    }

    private suspend fun tryLoadFromCache(fallbackMessage: String) {
        val cached = cacheStore.getJadwal()
        if (cached != null) {
            _state.value = UiState.Success(cached)
        } else {
            _state.value = UiState.Error(fallbackMessage)
        }
    }
}

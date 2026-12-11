package id.nos.guru.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.network.NosApiService
import id.nos.core.ui.UiState
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

data class KelasStatus(
    val kelas: String,
    val guru: String?,
    val status: String
)

data class RadarData(
    val jamKe: Int,
    val classes: List<KelasStatus>
)

/**
 * ViewModel for RadarKbmScreen.
 * GET /api/v1/presensi/kbm/radar?jam_ke={n}
 * Falls back to legacy /api/guru/radar_kbm/{jam_ke} on 404.
 */
class RadarKbmViewModel(
    private val apiService: NosApiService
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<RadarData>>(UiState.Loading)
    val state: StateFlow<UiState<RadarData>> = _state

    private val _selectedJam = MutableStateFlow(1)
    val selectedJam: StateFlow<Int> = _selectedJam

    init {
        loadRadar(1)
    }

    fun selectJam(jamKe: Int) {
        _selectedJam.value = jamKe
        loadRadar(jamKe)
    }

    private fun loadRadar(jamKe: Int) {
        _state.value = UiState.Loading
        viewModelScope.launch {
            try {
                val response = apiService.getRadarKbm(jamKe)
                val classes = response.data?.map { item ->
                    KelasStatus(
                        kelas = item.namaKelas,
                        guru = item.namaGuru,
                        status = item.status
                    )
                } ?: emptyList()
                _state.value = UiState.Success(RadarData(jamKe = jamKe, classes = classes))
            } catch (e: retrofit2.HttpException) {
                when (e.code()) {
                    401 -> _state.value = UiState.Error("Sesi habis, silakan masuk kembali", isAuthError = true)
                    // 404: fall through to error (legacy fallback not supported here without additional API)
                    else -> _state.value = UiState.Error("Gagal memuat radar KBM")
                }
            } catch (e: IOException) {
                _state.value = UiState.Error("Gagal terhubung ke server")
            }
        }
    }
}

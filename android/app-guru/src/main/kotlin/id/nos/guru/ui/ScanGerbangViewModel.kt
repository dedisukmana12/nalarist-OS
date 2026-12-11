package id.nos.guru.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.network.NosApiService
import id.nos.core.network.ScanRequest
import id.nos.core.ui.UiState
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

data class ScanResult(
    val namaSiswa: String,
    val kelas: String,
    val statusPresensi: String,
    val waktuScan: String
)

/**
 * ViewModel for ScanGerbangScreen.
 * POSTs NIS to POST /api/v1/presensi/gate/scan.
 * Result shown in a Card below the input; cleared when NIS field changes.
 */
class ScanGerbangViewModel(
    private val apiService: NosApiService
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<ScanResult>?>(null)
    val state: StateFlow<UiState<ScanResult>?> = _state

    fun clearResult() {
        _state.value = null
    }

    fun scan(nis: String) {
        if (nis.isBlank()) return
        _state.value = UiState.Loading
        viewModelScope.launch {
            try {
                val response = apiService.scanGerbang(ScanRequest(qrCode = nis))
                val data = response.data ?: emptyMap()
                _state.value = UiState.Success(
                    ScanResult(
                        namaSiswa = data["nama_siswa"]?.toString() ?: "",
                        kelas = data["kelas"]?.toString() ?: "",
                        statusPresensi = data["status_presensi"]?.toString() ?: "",
                        waktuScan = data["waktu_scan"]?.toString() ?: ""
                    )
                )
            } catch (e: retrofit2.HttpException) {
                val msg = when (e.code()) {
                    401 -> "Sesi habis, silakan masuk kembali"
                    404 -> "NIS tidak ditemukan"
                    else -> "Gagal melakukan scan"
                }
                _state.value = UiState.Error(msg, isAuthError = e.code() == 401)
            } catch (e: IOException) {
                _state.value = UiState.Error("Gagal terhubung ke server")
            }
        }
    }
}

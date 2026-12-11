package id.nos.orangtua.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.network.LeaveRequest
import id.nos.core.network.NosApiService
import id.nos.core.ui.UiState
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

/**
 * ViewModel for IzinScreen.
 * POSTs to POST /api/v1/orangtua/attendance/leave.
 * Uses LeaveRequest from core network models.
 */
class IzinViewModel(
    private val apiService: NosApiService
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<Unit>?>(null)
    val state: StateFlow<UiState<Unit>?> = _state

    fun clearState() {
        _state.value = null
    }

    fun ajukanIzin(
        jenis: String,
        tanggalMulai: String,
        tanggalSelesai: String,
        keterangan: String
    ) {
        _state.value = UiState.Loading
        viewModelScope.launch {
            try {
                // Map UI jenis to API jenis_izin value
                val jenisIzin = when (jenis) {
                    "Sakit"           -> "sakit"
                    "Izin"            -> "izin"
                    "Keperluan Lain"  -> "lain"
                    else              -> jenis.lowercase()
                }
                apiService.submitLeave(
                    LeaveRequest(
                        idSiswa = 0, // resolved server-side from Bearer token identity
                        tanggal = tanggalMulai,
                        keterangan = keterangan,
                        jenisIzin = jenisIzin
                    )
                )
                _state.value = UiState.Success(Unit)
            } catch (e: retrofit2.HttpException) {
                val msg = if (e.code() == 401) {
                    "Sesi habis, silakan masuk kembali"
                } else {
                    "Gagal mengajukan izin"
                }
                _state.value = UiState.Error(msg, isAuthError = e.code() == 401)
            } catch (e: IOException) {
                _state.value = UiState.Error("Gagal terhubung ke server")
            }
        }
    }
}

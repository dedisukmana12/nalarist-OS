package id.nos.core.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.branding.BrandingRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch

/**
 * ViewModel for SplashScreen.
 * Fetches branding from BrandingRepository on init and exposes state via StateFlow.
 * Colors come exclusively from the API response — no hardcoded values.
 */
data class BrandingData(
    val namaSekolah: String,
    val namaAplikasi: String,
    val logoUrl: String,
    val warnaPrimer: String,
    val warnaAksen: String
)

class SplashViewModel(
    private val brandingRepository: BrandingRepository
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<BrandingData>>(UiState.Loading)
    val state: StateFlow<UiState<BrandingData>> = _state

    init {
        loadBranding()
    }

    private fun loadBranding() {
        viewModelScope.launch {
            brandingRepository.fetchBranding()
                .onSuccess { data ->
                    _state.value = UiState.Success(
                        BrandingData(
                            namaSekolah = data.nama_sekolah,
                            namaAplikasi = data.nama_aplikasi,
                            logoUrl = data.logo_url ?: "",
                            warnaPrimer = data.warna_primer,
                            warnaAksen = data.warna_aksen
                        )
                    )
                }
                .onFailure { error ->
                    _state.value = UiState.Error(
                        message = error.message ?: "Gagal memuat branding"
                    )
                }
        }
    }
}

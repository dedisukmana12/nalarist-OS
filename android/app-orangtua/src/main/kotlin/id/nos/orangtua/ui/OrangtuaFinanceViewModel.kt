package id.nos.orangtua.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.network.NosApiService
import id.nos.core.ui.UiState
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

data class FinanceRecord(
    val namaAnak: String,
    val bulan: String,
    val nominal: Long,
    val status: String,
    val byogActive: Boolean,
    val paymentUrl: String?
)

/**
 * ViewModel for OrangtuaFinanceScreen.
 * GET /api/v1/orangtua/finance (Bearer token).
 * Caches to DataStore key `orangtua_finance_cache` with timestamp.
 */
class OrangtuaFinanceViewModel(
    private val apiService: NosApiService,
    private val cacheStore: OrangtuaCacheStore
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<List<FinanceRecord>>>(UiState.Loading)
    val state: StateFlow<UiState<List<FinanceRecord>>> = _state

    init {
        loadFinance()
    }

    fun loadFinance() {
        _state.value = UiState.Loading
        viewModelScope.launch {
            try {
                val response = apiService.getFinance(0)
                @Suppress("UNCHECKED_CAST")
                val list = (response.data?.get("tagihan") as? List<Map<String, Any>>)
                    ?: emptyList<Map<String, Any>>()

                val records = list.map { item ->
                    FinanceRecord(
                        namaAnak = item["nama_siswa"]?.toString() ?: "",
                        bulan = item["bulan"]?.toString() ?: "",
                        nominal = (item["nominal"] as? Number)?.toLong() ?: 0L,
                        status = item["status"]?.toString() ?: "",
                        byogActive = item["byog_active"]?.toString()?.lowercase() == "true",
                        paymentUrl = item["payment_url"]?.toString()?.takeIf { it.isNotBlank() }
                    )
                }
                cacheStore.saveFinance(records)
                _state.value = UiState.Success(records)
            } catch (e: retrofit2.HttpException) {
                if (e.code() == 401) {
                    _state.value = UiState.Error("Sesi habis, silakan masuk kembali", isAuthError = true)
                } else {
                    tryLoadFromCache("Gagal memuat data keuangan")
                }
            } catch (e: IOException) {
                tryLoadFromCache("Gagal terhubung ke server")
            }
        }
    }

    private suspend fun tryLoadFromCache(fallbackMessage: String) {
        val cached = cacheStore.getFinance()
        if (cached != null) {
            _state.value = UiState.Success(cached)
        } else {
            _state.value = UiState.Error(fallbackMessage)
        }
    }
}

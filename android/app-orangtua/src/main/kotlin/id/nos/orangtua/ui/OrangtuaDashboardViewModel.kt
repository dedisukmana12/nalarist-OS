package id.nos.orangtua.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.network.NosApiService
import id.nos.core.ui.UiState
import kotlinx.coroutines.async
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

data class ChildAttendance(
    val namaAnak: String,
    val kelas: String,
    val statusPresensi: String
)

data class OrangtuaDashboard(val children: List<ChildAttendance>)

/**
 * ViewModel for OrangtuaDashboardScreen.
 * Fetches GET /api/v1/orangtua/children + GET /api/v1/orangtua/attendance.
 * Merges the two responses into OrangtuaDashboard.
 * Caches to DataStore keys `orangtua_children_cache` and `orangtua_attendance_cache`.
 */
class OrangtuaDashboardViewModel(
    private val apiService: NosApiService,
    private val cacheStore: OrangtuaCacheStore
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<OrangtuaDashboard>>(UiState.Loading)
    val state: StateFlow<UiState<OrangtuaDashboard>> = _state

    init {
        loadDashboard()
    }

    fun loadDashboard() {
        _state.value = UiState.Loading
        viewModelScope.launch {
            try {
                val childrenDeferred = async { apiService.getChildren() }
                val attendanceDeferred = async { apiService.getOrangtuaAttendance(0) }

                val childrenResponse = childrenDeferred.await()
                val attendanceResponse = attendanceDeferred.await()

                val attendanceMap = attendanceResponse.data?.associate { item ->
                    (item["id_siswa"]?.toString() ?: "") to (item["status"]?.toString() ?: "-")
                } ?: emptyMap()

                val children = childrenResponse.data?.map { child ->
                    val idSiswa = child["id_siswa"]?.toString() ?: ""
                    ChildAttendance(
                        namaAnak = child["nama"]?.toString() ?: "",
                        kelas = child["kelas"]?.toString() ?: "",
                        statusPresensi = attendanceMap[idSiswa] ?: "-"
                    )
                } ?: emptyList()

                val dashboard = OrangtuaDashboard(children = children)
                cacheStore.saveChildren(children)
                cacheStore.saveAttendance(children)
                _state.value = UiState.Success(dashboard)
            } catch (e: retrofit2.HttpException) {
                if (e.code() == 401) {
                    _state.value = UiState.Error("Sesi habis, silakan masuk kembali", isAuthError = true)
                } else {
                    tryLoadFromCache("Gagal memuat data anak")
                }
            } catch (e: IOException) {
                tryLoadFromCache("Gagal terhubung ke server")
            }
        }
    }

    private suspend fun tryLoadFromCache(fallbackMessage: String) {
        val cached = cacheStore.getChildren()
        if (cached != null) {
            _state.value = UiState.Success(OrangtuaDashboard(children = cached))
        } else {
            _state.value = UiState.Error(fallbackMessage)
        }
    }
}

package id.nos.siswa.ui

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import id.nos.core.auth.TokenManager
import id.nos.core.navigation.AuthGuard
import id.nos.core.ui.ErrorScreen
import id.nos.core.ui.UiState
import java.text.SimpleDateFormat
import java.util.*

/** Ordered school days (Senin–Sabtu, 6-day school week per domain rules). */
private val HARI_ORDER = listOf("Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu")

/**
 * Siswa Schedule screen.
 * Groups entries by day (Senin–Sabtu).
 */
@Composable
fun SiswaScheduleScreen(
    viewModel: SiswaScheduleViewModel,
    tokenManager: TokenManager,
    cacheStore: SiswaCacheStore,
    onAuthExpired: () -> Unit
) {
    AuthGuard(tokenManager = tokenManager, onAuthExpired = onAuthExpired) {
        val state by viewModel.state.collectAsState()
        var cacheTimestamp by remember { mutableStateOf(0L) }

        LaunchedEffect(Unit) {
            cacheTimestamp = cacheStore.getScheduleTimestamp()
        }

        LaunchedEffect(state) {
            if (state is UiState.Error && (state as UiState.Error).isAuthError) {
                tokenManager.clearTokens()
                onAuthExpired()
            }
        }

        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            Text("Jadwal Pelajaran", style = MaterialTheme.typography.titleLarge)

            if (cacheTimestamp > 0L) {
                val formatted = SimpleDateFormat("dd MMM HH:mm", Locale("id")).format(Date(cacheTimestamp))
                Text(
                    text = "Data terakhir diperbarui: $formatted",
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Spacer(Modifier.height(8.dp))

            when (val s = state) {
                is UiState.Loading -> {
                    CircularProgressIndicator(
                        modifier = Modifier.semantics { contentDescription = "Memuat jadwal pelajaran" }
                    )
                }
                is UiState.Success -> {
                    val grouped = s.data.groupBy { it.hari }
                    LazyColumn(verticalArrangement = Arrangement.spacedBy(12.dp)) {
                        HARI_ORDER.forEach { hari ->
                            val entries = grouped[hari]
                            if (!entries.isNullOrEmpty()) {
                                item {
                                    Text(text = hari, style = MaterialTheme.typography.titleMedium,
                                        color = MaterialTheme.colorScheme.primary)
                                }
                                items(entries) { entry ->
                                    ScheduleEntryRow(entry = entry)
                                }
                            }
                        }
                    }
                }
                is UiState.Error -> {
                    ErrorScreen(
                        message = s.message,
                        onRetry = { viewModel.loadSchedule() },
                        isAuthError = s.isAuthError
                    )
                }
            }
        }
    }
}

@Composable
private fun ScheduleEntryRow(entry: ScheduleEntry) {
    Card(modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(12.dp)) {
            Text(text = entry.mapel, style = MaterialTheme.typography.bodyLarge)
            Text(text = "${entry.jamMulai}–${entry.jamSelesai}", style = MaterialTheme.typography.bodySmall)
            Text(text = "Guru: ${entry.guru}", style = MaterialTheme.typography.bodySmall)
            Text(text = "Ruang: ${entry.ruang}", style = MaterialTheme.typography.bodySmall)
        }
    }
}

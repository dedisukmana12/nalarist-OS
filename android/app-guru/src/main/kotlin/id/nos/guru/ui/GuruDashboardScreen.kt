package id.nos.guru.ui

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

/**
 * Guru Dashboard screen.
 * Shows today's teaching schedule + shortcut buttons to Scan Gerbang and Radar KBM.
 * Both shortcut buttons meet 48dp minimum touch target (WCAG 2.2 SC 2.5.8).
 */
@Composable
fun GuruDashboardScreen(
    viewModel: GuruDashboardViewModel,
    tokenManager: TokenManager,
    cacheStore: GuruCacheStore,
    onAuthExpired: () -> Unit,
    onNavigateToScanGerbang: () -> Unit,
    onNavigateToRadarKbm: () -> Unit
) {
    AuthGuard(tokenManager = tokenManager, onAuthExpired = onAuthExpired) {
        val state by viewModel.state.collectAsState()
        var cacheTimestamp by remember { mutableStateOf(0L) }

        LaunchedEffect(Unit) {
            cacheTimestamp = cacheStore.getJadwalTimestamp()
        }

        LaunchedEffect(state) {
            if (state is UiState.Error && (state as UiState.Error).isAuthError) {
                tokenManager.clearTokens()
                onAuthExpired()
            }
        }

        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            Text("Dashboard Guru", style = MaterialTheme.typography.titleLarge)

            if (cacheTimestamp > 0L) {
                val formatted = SimpleDateFormat("dd MMM HH:mm", Locale("id")).format(Date(cacheTimestamp))
                Text(
                    text = "Data terakhir diperbarui: $formatted",
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Spacer(Modifier.height(12.dp))

            // Shortcut buttons — both at least 48dp
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                Button(
                    onClick = onNavigateToScanGerbang,
                    modifier = Modifier.weight(1f).heightIn(min = 48.dp)
                ) {
                    Text("Scan Gerbang")
                }
                Button(
                    onClick = onNavigateToRadarKbm,
                    modifier = Modifier.weight(1f).heightIn(min = 48.dp)
                ) {
                    Text("Check-in KBM")
                }
            }

            Spacer(Modifier.height(16.dp))

            when (val s = state) {
                is UiState.Loading -> {
                    CircularProgressIndicator(
                        modifier = Modifier.semantics { contentDescription = "Memuat jadwal mengajar" }
                    )
                }
                is UiState.Success -> {
                    Text("Jadwal Mengajar Hari Ini", style = MaterialTheme.typography.titleMedium)
                    Spacer(Modifier.height(8.dp))
                    if (s.data.isEmpty()) {
                        Text("Tidak ada jadwal hari ini.", style = MaterialTheme.typography.bodyMedium)
                    } else {
                        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            items(s.data) { entry ->
                                JadwalEntryCard(entry = entry)
                            }
                        }
                    }
                }
                is UiState.Error -> {
                    ErrorScreen(
                        message = s.message,
                        onRetry = { viewModel.loadJadwal() },
                        isAuthError = s.isAuthError
                    )
                }
            }
        }
    }
}

@Composable
private fun JadwalEntryCard(entry: JadwalEntry) {
    Card(modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(12.dp)) {
            Text(text = "Jam ke-${entry.jamKe}: ${entry.mapel}", style = MaterialTheme.typography.bodyLarge)
            Text(text = "Kelas: ${entry.kelas}", style = MaterialTheme.typography.bodyMedium)
            if (entry.ruang.isNotBlank()) {
                Text(text = "Ruang: ${entry.ruang}", style = MaterialTheme.typography.bodySmall)
            }
            Text(text = "${entry.jamMulai} – ${entry.jamSelesai}", style = MaterialTheme.typography.bodySmall)
        }
    }
}

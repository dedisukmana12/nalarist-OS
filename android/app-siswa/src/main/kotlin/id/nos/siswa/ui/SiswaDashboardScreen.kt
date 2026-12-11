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

/**
 * Siswa Dashboard screen.
 * Wrapped in AuthGuard — expired token redirects to login.
 * Shows last-cached timestamp when serving cached data.
 */
@Composable
fun SiswaDashboardScreen(
    viewModel: SiswaDashboardViewModel,
    tokenManager: TokenManager,
    cacheStore: SiswaCacheStore,
    onAuthExpired: () -> Unit
) {
    AuthGuard(tokenManager = tokenManager, onAuthExpired = onAuthExpired) {
        val state by viewModel.state.collectAsState()
        var cacheTimestamp by remember { mutableStateOf(0L) }

        LaunchedEffect(Unit) {
            cacheTimestamp = cacheStore.getDashboardTimestamp()
        }

        LaunchedEffect(state) {
            if (state is UiState.Error && (state as UiState.Error).isAuthError) {
                tokenManager.clearTokens()
                onAuthExpired()
            }
        }

        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            if (cacheTimestamp > 0L) {
                val formatted = SimpleDateFormat("dd MMM HH:mm", Locale("id")).format(Date(cacheTimestamp))
                Text(
                    text = "Data terakhir diperbarui: $formatted",
                    style = MaterialTheme.typography.labelSmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(Modifier.height(8.dp))
            }

            when (val s = state) {
                is UiState.Loading -> {
                    CircularProgressIndicator(
                        modifier = Modifier.semantics { contentDescription = "Memuat dashboard siswa" }
                    )
                }
                is UiState.Success -> {
                    SiswaDashboardContent(data = s.data)
                }
                is UiState.Error -> {
                    ErrorScreen(
                        message = s.message,
                        onRetry = { viewModel.loadDashboard() },
                        isAuthError = s.isAuthError
                    )
                }
            }
        }
    }
}

@Composable
private fun SiswaDashboardContent(data: SiswaDashboard) {
    LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
        item {
            Text(text = data.namaSiswa, style = MaterialTheme.typography.headlineSmall)
            Text(text = data.kelas, style = MaterialTheme.typography.bodyMedium)
            Spacer(Modifier.height(8.dp))
            Text(text = "Presensi hari ini: ${data.statusPresensiHariIni}",
                style = MaterialTheme.typography.bodyLarge)
        }
        if (data.jadwalCbtAktif.isNotEmpty()) {
            item {
                Spacer(Modifier.height(12.dp))
                Text(text = "Jadwal CBT Aktif", style = MaterialTheme.typography.titleMedium)
            }
            items(data.jadwalCbtAktif) { cbt ->
                Card(modifier = Modifier.fillMaxWidth()) {
                    Column(Modifier.padding(12.dp)) {
                        Text(text = cbt.judul, style = MaterialTheme.typography.bodyLarge)
                        Text(text = "${cbt.waktuMulai} – ${cbt.waktuSelesai}",
                            style = MaterialTheme.typography.bodySmall)
                    }
                }
            }
        }
    }
}

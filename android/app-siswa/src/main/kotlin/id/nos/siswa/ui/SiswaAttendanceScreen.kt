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

/** Status chip colors — from MaterialTheme, never hardcoded hex values. */
private fun attendanceContainerColor(status: String, scheme: ColorScheme): androidx.compose.ui.graphics.Color =
    when (status.lowercase()) {
        "hadir" -> scheme.primaryContainer
        "sakit" -> scheme.secondaryContainer
        "izin" -> scheme.tertiaryContainer
        else -> scheme.errorContainer // Alpha
    }

/**
 * Siswa Attendance screen.
 * Shows 30-day records with date + status chip.
 * Each row is at least 48dp (WCAG 2.2 SC 2.5.8).
 */
@Composable
fun SiswaAttendanceScreen(
    viewModel: SiswaAttendanceViewModel,
    tokenManager: TokenManager,
    cacheStore: SiswaCacheStore,
    onAuthExpired: () -> Unit
) {
    AuthGuard(tokenManager = tokenManager, onAuthExpired = onAuthExpired) {
        val state by viewModel.state.collectAsState()
        var cacheTimestamp by remember { mutableStateOf(0L) }

        LaunchedEffect(Unit) {
            cacheTimestamp = cacheStore.getAttendanceTimestamp()
        }

        LaunchedEffect(state) {
            if (state is UiState.Error && (state as UiState.Error).isAuthError) {
                tokenManager.clearTokens()
                onAuthExpired()
            }
        }

        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            Text("Presensi 30 Hari", style = MaterialTheme.typography.titleLarge)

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
                        modifier = Modifier.semantics { contentDescription = "Memuat data presensi" }
                    )
                }
                is UiState.Success -> {
                    LazyColumn(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                        items(s.data) { record ->
                            AttendanceRow(record = record)
                        }
                    }
                }
                is UiState.Error -> {
                    ErrorScreen(
                        message = s.message,
                        onRetry = { viewModel.loadAttendance() },
                        isAuthError = s.isAuthError
                    )
                }
            }
        }
    }
}

@Composable
private fun AttendanceRow(record: AttendanceRecord) {
    val scheme = MaterialTheme.colorScheme
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .heightIn(min = 48.dp)
            .padding(horizontal = 4.dp),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = androidx.compose.ui.Alignment.CenterVertically
    ) {
        Text(text = record.tanggal, style = MaterialTheme.typography.bodyMedium)
        Surface(
            color = attendanceContainerColor(record.status, scheme),
            shape = MaterialTheme.shapes.small,
            modifier = Modifier.semantics { contentDescription = "Status: ${record.status}" }
        ) {
            Text(
                text = record.status,
                modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp),
                style = MaterialTheme.typography.labelMedium
            )
        }
    }
}

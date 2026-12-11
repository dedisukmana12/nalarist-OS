package id.nos.orangtua.ui

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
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
 * Orang Tua Dashboard screen.
 * Shows each child's current attendance status.
 * Each child card is at least 48dp (WCAG 2.2 SC 2.5.8).
 */
@Composable
fun OrangtuaDashboardScreen(
    viewModel: OrangtuaDashboardViewModel,
    tokenManager: TokenManager,
    cacheStore: OrangtuaCacheStore,
    onAuthExpired: () -> Unit
) {
    AuthGuard(tokenManager = tokenManager, onAuthExpired = onAuthExpired) {
        val state by viewModel.state.collectAsState()
        var cacheTimestamp by remember { mutableStateOf(0L) }

        LaunchedEffect(Unit) {
            cacheTimestamp = cacheStore.getChildrenTimestamp()
        }

        LaunchedEffect(state) {
            if (state is UiState.Error && (state as UiState.Error).isAuthError) {
                tokenManager.clearTokens()
                onAuthExpired()
            }
        }

        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            Text("Dashboard Orang Tua", style = MaterialTheme.typography.titleLarge)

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
                        modifier = Modifier.semantics { contentDescription = "Memuat data anak" }
                    )
                }
                is UiState.Success -> {
                    LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        items(s.data.children) { child ->
                            ChildAttendanceCard(child = child)
                        }
                    }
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
private fun ChildAttendanceCard(child: ChildAttendance) {
    Card(modifier = Modifier.fillMaxWidth().heightIn(min = 48.dp)) {
        Row(
            modifier = Modifier.padding(12.dp).fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column {
                Text(text = child.namaAnak, style = MaterialTheme.typography.bodyLarge)
                Text(text = child.kelas, style = MaterialTheme.typography.bodySmall)
            }
            Text(
                text = child.statusPresensi,
                style = MaterialTheme.typography.labelMedium,
                color = when (child.statusPresensi.lowercase()) {
                    "hadir"  -> MaterialTheme.colorScheme.primary
                    "alpha"  -> MaterialTheme.colorScheme.error
                    "sakit"  -> MaterialTheme.colorScheme.secondary
                    else     -> MaterialTheme.colorScheme.tertiary
                }
            )
        }
    }
}

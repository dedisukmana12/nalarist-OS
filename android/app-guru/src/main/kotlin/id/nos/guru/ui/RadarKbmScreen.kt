package id.nos.guru.ui

import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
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

/**
 * Radar KBM screen.
 * Horizontal scrollable jam selector (1–8), each chip is at least 48dp.
 * Status color-coded: mengajar=primary, kosong=error, belum=surface.
 * Colors come from MaterialTheme — no hardcoded values.
 */
@Composable
fun RadarKbmScreen(
    viewModel: RadarKbmViewModel,
    tokenManager: TokenManager,
    onAuthExpired: () -> Unit
) {
    AuthGuard(tokenManager = tokenManager, onAuthExpired = onAuthExpired) {
        val state by viewModel.state.collectAsState()
        val selectedJam by viewModel.selectedJam.collectAsState()

        LaunchedEffect(state) {
            if (state is UiState.Error && (state as UiState.Error).isAuthError) {
                tokenManager.clearTokens()
                onAuthExpired()
            }
        }

        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            Text("Radar KBM", style = MaterialTheme.typography.titleLarge)
            Spacer(Modifier.height(8.dp))

            // Jam selector — horizontally scrollable, each chip meets 48dp touch target
            Row(
                modifier = Modifier.horizontalScroll(rememberScrollState()),
                horizontalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                (1..8).forEach { jam ->
                    FilterChip(
                        selected = jam == selectedJam,
                        onClick = { viewModel.selectJam(jam) },
                        label = { Text("Jam $jam") },
                        colors = FilterChipDefaults.filterChipColors(
                            selectedContainerColor = MaterialTheme.colorScheme.primary,
                            selectedLabelColor = MaterialTheme.colorScheme.onPrimary
                        ),
                        modifier = Modifier.heightIn(min = 48.dp)
                    )
                }
            }

            Spacer(Modifier.height(12.dp))

            when (val s = state) {
                is UiState.Loading -> {
                    CircularProgressIndicator(
                        modifier = Modifier.semantics { contentDescription = "Memuat radar KBM jam $selectedJam" }
                    )
                }
                is UiState.Success -> {
                    LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        items(s.data.classes) { kelas ->
                            KelasStatusCard(kelas = kelas)
                        }
                    }
                }
                is UiState.Error -> {
                    ErrorScreen(
                        message = s.message,
                        onRetry = { viewModel.selectJam(selectedJam) },
                        isAuthError = s.isAuthError
                    )
                }
            }
        }
    }
}

@Composable
private fun KelasStatusCard(kelas: KelasStatus) {
    val (containerColor, labelColor) = when (kelas.status.lowercase()) {
        "mengajar" -> MaterialTheme.colorScheme.primaryContainer to MaterialTheme.colorScheme.onPrimaryContainer
        "kosong"   -> MaterialTheme.colorScheme.errorContainer to MaterialTheme.colorScheme.onErrorContainer
        else       -> MaterialTheme.colorScheme.surfaceVariant to MaterialTheme.colorScheme.onSurfaceVariant
    }
    Card(
        colors = CardDefaults.cardColors(containerColor = containerColor),
        modifier = Modifier.fillMaxWidth()
    ) {
        Row(
            modifier = Modifier.padding(12.dp).fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column {
                Text(text = kelas.kelas, style = MaterialTheme.typography.bodyLarge, color = labelColor)
                kelas.guru?.let { Text(text = it, style = MaterialTheme.typography.bodySmall, color = labelColor) }
            }
            Text(
                text = kelas.status,
                style = MaterialTheme.typography.labelMedium,
                color = labelColor
            )
        }
    }
}

package id.nos.guru.ui

import androidx.compose.foundation.layout.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.LiveRegionMode
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.liveRegion
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import id.nos.core.auth.TokenManager
import id.nos.core.navigation.AuthGuard
import id.nos.core.ui.UiState

/**
 * Scan Gerbang screen.
 * Manual NIS input + "Scan" button (minimum 48dp).
 * Result displayed in a Card; result cleared when NIS field changes.
 * Camera QR scan planned for WF-10.
 * Error text announced by screen reader via liveRegion = Polite.
 */
@Composable
fun ScanGerbangScreen(
    viewModel: ScanGerbangViewModel,
    tokenManager: TokenManager,
    onAuthExpired: () -> Unit
) {
    AuthGuard(tokenManager = tokenManager, onAuthExpired = onAuthExpired) {
        val state by viewModel.state.collectAsState()
        var nis by remember { mutableStateOf("") }

        LaunchedEffect(state) {
            if (state is UiState.Error && (state as UiState.Error).isAuthError) {
                tokenManager.clearTokens()
                onAuthExpired()
            }
        }

        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            Text("Scan Gerbang", style = MaterialTheme.typography.titleLarge)
            Spacer(Modifier.height(8.dp))

            Text(
                text = "Scan QR kamera tersedia di WF-10",
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Spacer(Modifier.height(12.dp))

            OutlinedTextField(
                value = nis,
                onValueChange = { newNis ->
                    nis = newNis
                    viewModel.clearResult()
                },
                label = { Text("Masukkan NIS") },
                singleLine = true,
                modifier = Modifier.fillMaxWidth()
            )

            Spacer(Modifier.height(8.dp))

            Button(
                onClick = { viewModel.scan(nis) },
                enabled = nis.isNotBlank() && state !is UiState.Loading,
                modifier = Modifier
                    .fillMaxWidth()
                    .heightIn(min = 48.dp)
            ) {
                if (state is UiState.Loading) {
                    CircularProgressIndicator(
                        modifier = Modifier
                            .size(20.dp)
                            .semantics { contentDescription = "Sedang memproses scan..." },
                        strokeWidth = 2.dp
                    )
                } else {
                    Text("Scan")
                }
            }

            Spacer(Modifier.height(16.dp))

            when (val s = state) {
                is UiState.Success -> {
                    ScanResultCard(result = s.data)
                }
                is UiState.Error -> {
                    Text(
                        text = s.message,
                        color = MaterialTheme.colorScheme.error,
                        style = MaterialTheme.typography.bodySmall,
                        modifier = Modifier.semantics { liveRegion = LiveRegionMode.Polite }
                    )
                }
                else -> Unit
            }
        }
    }
}

@Composable
private fun ScanResultCard(result: ScanResult) {
    Card(modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text(text = result.namaSiswa, style = MaterialTheme.typography.bodyLarge)
            Text(text = "Kelas: ${result.kelas}", style = MaterialTheme.typography.bodyMedium)
            Text(text = "Status: ${result.statusPresensi}", style = MaterialTheme.typography.bodyMedium)
            Text(text = "Waktu: ${result.waktuScan}", style = MaterialTheme.typography.bodySmall)
        }
    }
}

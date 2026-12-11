package id.nos.orangtua.ui

import androidx.compose.foundation.layout.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.LiveRegionMode
import androidx.compose.ui.semantics.liveRegion
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import id.nos.core.auth.TokenManager
import id.nos.core.navigation.AuthGuard
import id.nos.core.ui.UiState

private val JENIS_IZIN_OPTIONS = listOf("Sakit", "Izin", "Keperluan Lain")

/**
 * Izin submission screen for orang tua.
 * Form: jenis dropdown, tanggal mulai, tanggal selesai, keterangan, submit button.
 * On success: Snackbar + form reset.
 * On error: inline error Text (screen reader announces via liveRegion = Polite).
 * All touch targets >= 48dp (WCAG 2.2 SC 2.5.8).
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun IzinScreen(
    viewModel: IzinViewModel,
    tokenManager: TokenManager,
    onAuthExpired: () -> Unit
) {
    AuthGuard(tokenManager = tokenManager, onAuthExpired = onAuthExpired) {
        val state by viewModel.state.collectAsState()
        val snackbarHostState = remember { SnackbarHostState() }

        var jenis by remember { mutableStateOf(JENIS_IZIN_OPTIONS[0]) }
        var tanggalMulai by remember { mutableStateOf("") }
        var tanggalSelesai by remember { mutableStateOf("") }
        var keterangan by remember { mutableStateOf("") }
        var jenisExpanded by remember { mutableStateOf(false) }

        // Handle success: show snackbar, reset form
        LaunchedEffect(state) {
            when (val s = state) {
                is UiState.Success -> {
                    snackbarHostState.showSnackbar("Izin berhasil diajukan")
                    jenis = JENIS_IZIN_OPTIONS[0]
                    tanggalMulai = ""
                    tanggalSelesai = ""
                    keterangan = ""
                    viewModel.clearState()
                }
                is UiState.Error -> {
                    if (s.isAuthError) {
                        tokenManager.clearTokens()
                        onAuthExpired()
                    }
                }
                else -> Unit
            }
        }

        Scaffold(snackbarHost = { SnackbarHost(snackbarHostState) }) { innerPadding ->
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(innerPadding)
                    .padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Text("Ajukan Izin", style = MaterialTheme.typography.titleLarge)

                // Jenis izin dropdown
                ExposedDropdownMenuBox(
                    expanded = jenisExpanded,
                    onExpandedChange = { jenisExpanded = !jenisExpanded }
                ) {
                    OutlinedTextField(
                        value = jenis,
                        onValueChange = {},
                        readOnly = true,
                        label = { Text("Jenis Izin") },
                        trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = jenisExpanded) },
                        modifier = Modifier.menuAnchor().fillMaxWidth()
                    )
                    ExposedDropdownMenu(
                        expanded = jenisExpanded,
                        onDismissRequest = { jenisExpanded = false }
                    ) {
                        JENIS_IZIN_OPTIONS.forEach { option ->
                            DropdownMenuItem(
                                text = { Text(option) },
                                onClick = {
                                    jenis = option
                                    jenisExpanded = false
                                },
                                modifier = Modifier.heightIn(min = 48.dp)
                            )
                        }
                    }
                }

                // Tanggal mulai — text input (DatePicker dialog requires Android 13+; text field is universally accessible)
                OutlinedTextField(
                    value = tanggalMulai,
                    onValueChange = { tanggalMulai = it },
                    label = { Text("Tanggal Mulai (YYYY-MM-DD)") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth().heightIn(min = 48.dp)
                )

                // Tanggal selesai
                OutlinedTextField(
                    value = tanggalSelesai,
                    onValueChange = { tanggalSelesai = it },
                    label = { Text("Tanggal Selesai (YYYY-MM-DD)") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth().heightIn(min = 48.dp)
                )

                // Keterangan
                OutlinedTextField(
                    value = keterangan,
                    onValueChange = { keterangan = it },
                    label = { Text("Keterangan") },
                    maxLines = 4,
                    modifier = Modifier.fillMaxWidth()
                )

                val isLoading = state is UiState.Loading
                Button(
                    onClick = {
                        viewModel.ajukanIzin(jenis, tanggalMulai, tanggalSelesai, keterangan)
                    },
                    enabled = !isLoading && tanggalMulai.isNotBlank() && tanggalSelesai.isNotBlank(),
                    modifier = Modifier
                        .fillMaxWidth()
                        .heightIn(min = 48.dp)
                ) {
                    if (isLoading) {
                        CircularProgressIndicator(modifier = Modifier.size(20.dp), strokeWidth = 2.dp)
                    } else {
                        Text("Ajukan Izin")
                    }
                }

                if (state is UiState.Error) {
                    Text(
                        text = (state as UiState.Error).message,
                        color = MaterialTheme.colorScheme.error,
                        style = MaterialTheme.typography.bodySmall,
                        modifier = Modifier.semantics { liveRegion = LiveRegionMode.Polite }
                    )
                }
            }
        }
    }
}

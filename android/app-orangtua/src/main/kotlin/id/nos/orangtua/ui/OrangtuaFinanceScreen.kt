package id.nos.orangtua.ui

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import id.nos.core.auth.TokenManager
import id.nos.core.navigation.AuthGuard
import id.nos.core.ui.ErrorScreen
import id.nos.core.ui.UiState
import java.text.NumberFormat
import java.text.SimpleDateFormat
import java.util.*

/**
 * Orang Tua Finance screen.
 * Shows SPP tagihan per child.
 * When byog_active = true: shows "Bayar" button that opens a custom tab / deeplink to paymentUrl.
 * paymentUrl comes from the API response — never hardcoded.
 */
@Composable
fun OrangtuaFinanceScreen(
    viewModel: OrangtuaFinanceViewModel,
    tokenManager: TokenManager,
    cacheStore: OrangtuaCacheStore,
    onAuthExpired: () -> Unit
) {
    AuthGuard(tokenManager = tokenManager, onAuthExpired = onAuthExpired) {
        val state by viewModel.state.collectAsState()
        var cacheTimestamp by remember { mutableStateOf(0L) }

        LaunchedEffect(Unit) {
            cacheTimestamp = cacheStore.getFinanceTimestamp()
        }

        LaunchedEffect(state) {
            if (state is UiState.Error && (state as UiState.Error).isAuthError) {
                tokenManager.clearTokens()
                onAuthExpired()
            }
        }

        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            Text("Keuangan", style = MaterialTheme.typography.titleLarge)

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
                        modifier = Modifier.semantics { contentDescription = "Memuat data keuangan" }
                    )
                }
                is UiState.Success -> {
                    LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        items(s.data) { record ->
                            FinanceRecordCard(record = record)
                        }
                    }
                }
                is UiState.Error -> {
                    ErrorScreen(
                        message = s.message,
                        onRetry = { viewModel.loadFinance() },
                        isAuthError = s.isAuthError
                    )
                }
            }
        }
    }
}

@Composable
private fun FinanceRecordCard(record: FinanceRecord) {
    val context = LocalContext.current
    val rupiahFormat = remember { NumberFormat.getCurrencyInstance(Locale("id", "ID")) }

    Card(modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(12.dp)) {
            Text(text = record.namaAnak, style = MaterialTheme.typography.bodyLarge)
            Text(text = record.bulan, style = MaterialTheme.typography.bodySmall)
            Text(
                text = rupiahFormat.format(record.nominal),
                style = MaterialTheme.typography.bodyMedium
            )
            Text(
                text = "Status: ${record.status}",
                color = when (record.status.lowercase()) {
                    "lunas" -> MaterialTheme.colorScheme.primary
                    "belum lunas" -> MaterialTheme.colorScheme.error
                    else -> MaterialTheme.colorScheme.secondary
                },
                style = MaterialTheme.typography.labelMedium
            )
            if (record.byogActive && record.paymentUrl != null) {
                Spacer(Modifier.height(8.dp))
                Button(
                    onClick = {
                        val intent = Intent(Intent.ACTION_VIEW, Uri.parse(record.paymentUrl))
                        context.startActivity(intent)
                    },
                    modifier = Modifier
                        .fillMaxWidth()
                        .heightIn(min = 48.dp)
                ) {
                    Text("Bayar")
                }
            }
        }
    }
}

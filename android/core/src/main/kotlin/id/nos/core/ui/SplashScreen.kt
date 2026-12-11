package id.nos.core.ui

import androidx.compose.foundation.layout.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.unit.dp
import coil.compose.AsyncImage
import kotlinx.coroutines.delay

/**
 * Splash screen that loads branding before entering the app.
 * Shows school logo and name on success, then navigates to LoginScreen after 1.5 s.
 * Falls back gracefully on error so the user reaches LoginScreen regardless.
 * Zero hardcoded colors — all from MaterialTheme or BrandingData.
 */
@Composable
fun SplashScreen(
    viewModel: SplashViewModel,
    onNavigateToLogin: (branding: BrandingData?) -> Unit
) {
    val state by viewModel.state.collectAsState()

    LaunchedEffect(state) {
        when (state) {
            is UiState.Success -> {
                delay(1500L)
                onNavigateToLogin((state as UiState.Success<BrandingData>).data)
            }
            is UiState.Error -> {
                onNavigateToLogin(null)
            }
            else -> Unit
        }
    }

    Box(
        modifier = Modifier.fillMaxSize(),
        contentAlignment = Alignment.Center
    ) {
        when (val s = state) {
            is UiState.Loading -> {
                CircularProgressIndicator(
                    modifier = Modifier.semantics {
                        contentDescription = "Memuat branding sekolah"
                    }
                )
            }
            is UiState.Success -> {
                Column(
                    horizontalAlignment = Alignment.CenterHorizontally,
                    verticalArrangement = Arrangement.spacedBy(16.dp)
                ) {
                    if (s.data.logoUrl.isNotBlank()) {
                        AsyncImage(
                            model = s.data.logoUrl,
                            contentDescription = "Logo sekolah ${s.data.namaSekolah}",
                            modifier = Modifier.size(96.dp)
                        )
                    }
                    Text(
                        text = s.data.namaSekolah,
                        style = MaterialTheme.typography.headlineSmall,
                        color = MaterialTheme.colorScheme.onBackground
                    )
                }
            }
            is UiState.Error -> {
                // Navigation handled by LaunchedEffect above.
            }
        }
    }
}

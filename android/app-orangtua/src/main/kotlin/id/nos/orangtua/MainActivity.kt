package id.nos.orangtua

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import dagger.hilt.android.AndroidEntryPoint
import id.nos.core.branding.BrandingRepository
import id.nos.core.theme.NosTheme
import id.nos.core.theme.NosPrimaryDefault
import id.nos.core.theme.NosAccentDefault
import id.nos.core.theme.parseHexColor
import kotlinx.coroutines.launch
import javax.inject.Inject

@AndroidEntryPoint
class MainActivity : ComponentActivity() {

    @Inject lateinit var brandingRepository: BrandingRepository

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContent {
            var primaryHex by remember { mutableStateOf<String?>(null) }
            var accentHex  by remember { mutableStateOf<String?>(null) }
            var loading    by remember { mutableStateOf(true) }

            val scope = rememberCoroutineScope()

            LaunchedEffect(Unit) {
                scope.launch {
                    brandingRepository.fetchBranding().onSuccess { branding ->
                        primaryHex = branding.warna_primer
                        accentHex  = branding.warna_aksen
                    }
                    loading = false
                }
            }

            NosTheme(
                primaryColor = primaryHex?.let { parseHexColor(it, NosPrimaryDefault) } ?: NosPrimaryDefault,
                accentColor  = accentHex?.let  { parseHexColor(it, NosAccentDefault)  } ?: NosAccentDefault
            ) {
                Scaffold(modifier = Modifier.fillMaxSize()) { innerPadding ->
                    Box(
                        modifier = Modifier.fillMaxSize().padding(innerPadding),
                        contentAlignment = Alignment.Center
                    ) {
                        if (loading) {
                            CircularProgressIndicator()
                        } else {
                            // TODO WF-05: NavigationHost with LoginScreen
                            Text(text = "NOS Orang Tua — login screen coming in WF-05")
                        }
                    }
                }
            }
        }
    }
}

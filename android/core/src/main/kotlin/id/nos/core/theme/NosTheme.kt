package id.nos.core.theme

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

/**
 * Material 3 dynamic theme driven by branding API response.
 * Falls back to NOS default colors when branding is not yet loaded.
 */
@Composable
fun NosTheme(
    primaryColor: Color = NosPrimaryDefault,
    accentColor: Color = NosAccentDefault,
    content: @Composable () -> Unit
) {
    val colorScheme = lightColorScheme(
        primary         = primaryColor,
        onPrimary       = NosOnPrimary,
        secondary       = accentColor,
        onSecondary     = NosOnPrimary,
        background      = NosBackground,
        surface         = NosBackground
    )
    MaterialTheme(
        colorScheme = colorScheme,
        content = content
    )
}

/** Parse a hex color string (e.g. "#0F5132") into a Compose Color. */
fun parseHexColor(hex: String, fallback: Color): Color = try {
    val cleaned = hex.trimStart('#')
    Color(android.graphics.Color.parseColor("#$cleaned"))
} catch (e: Exception) {
    fallback
}

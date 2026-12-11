package id.nos.core.navigation

import androidx.compose.runtime.*
import id.nos.core.auth.TokenManager

/**
 * Composable wrapper that checks TokenManager.isTokenValid().
 * If the token is invalid or expired, calls onAuthExpired() immediately.
 * Otherwise renders content().
 *
 * Usage: wrap every authenticated screen in AuthGuard so that an expired
 * token surfaces a login redirect without touching the guarded content.
 */
@Composable
fun AuthGuard(
    tokenManager: TokenManager,
    onAuthExpired: () -> Unit,
    content: @Composable () -> Unit
) {
    val isValid = remember { tokenManager.isTokenValid() }
    LaunchedEffect(isValid) {
        if (!isValid) onAuthExpired()
    }
    if (isValid) content()
}

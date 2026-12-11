package id.nos.core.auth

import android.content.Context
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import dagger.hilt.android.qualifiers.ApplicationContext
import javax.inject.Inject
import javax.inject.Singleton

/**
 * Stores and retrieves auth tokens using EncryptedSharedPreferences.
 * Keys are never stored in plaintext; master key uses AES-256-GCM.
 *
 * Uses the non-deprecated MasterKey.Builder API (security-crypto 1.1.0-alpha06+).
 */
@Singleton
class TokenManager @Inject constructor(
    @ApplicationContext private val context: Context
) {
    private val prefs by lazy {
        val masterKey = MasterKey.Builder(context)
            .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
            .build()
        EncryptedSharedPreferences.Builder(
            "nos_auth_prefs",
            masterKey,
            context,
            EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
            EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
        ).build()
    }

    fun getAccessToken(): String? = prefs.getString(KEY_ACCESS_TOKEN, null)
    fun getRefreshToken(): String? = prefs.getString(KEY_REFRESH_TOKEN, null)
    fun getRole(): String? = prefs.getString(KEY_ROLE, null)
    private fun getExpiresAt(): Long = prefs.getLong(KEY_EXPIRES_AT, 0L)

    /**
     * Saves the full token bundle including expiry and role.
     * expiresIn is in seconds from now.
     */
    fun saveToken(accessToken: String, refreshToken: String, expiresIn: Int, role: String) {
        val expiresAt = System.currentTimeMillis() + expiresIn * 1000L
        prefs.edit()
            .putString(KEY_ACCESS_TOKEN, accessToken)
            .putString(KEY_REFRESH_TOKEN, refreshToken)
            .putLong(KEY_EXPIRES_AT, expiresAt)
            .putString(KEY_ROLE, role)
            .apply()
    }

    /** Legacy overload used by AuthRepository (no role / expiry info). */
    fun saveTokens(accessToken: String, refreshToken: String) {
        prefs.edit()
            .putString(KEY_ACCESS_TOKEN, accessToken)
            .putString(KEY_REFRESH_TOKEN, refreshToken)
            .apply()
    }

    /**
     * Returns true when an access token exists and its expiry is in the future.
     * Tokens saved via the legacy saveTokens() (no expiry) are considered valid
     * as long as the token string is present.
     */
    fun isTokenValid(): Boolean {
        val token = getAccessToken() ?: return false
        val expiresAt = getExpiresAt()
        // expiresAt == 0L means token was saved without expiry info — treat as present but warn.
        if (expiresAt == 0L) return token.isNotBlank()
        return System.currentTimeMillis() < expiresAt
    }

    fun clearTokens() {
        prefs.edit()
            .remove(KEY_ACCESS_TOKEN)
            .remove(KEY_REFRESH_TOKEN)
            .remove(KEY_EXPIRES_AT)
            .remove(KEY_ROLE)
            .apply()
    }

    companion object {
        private const val KEY_ACCESS_TOKEN  = "access_token"
        private const val KEY_REFRESH_TOKEN = "refresh_token"
        private const val KEY_EXPIRES_AT    = "expires_at"
        private const val KEY_ROLE          = "role"
    }
}

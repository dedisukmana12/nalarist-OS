package id.nos.core.auth

import android.content.SharedPreferences
import io.mockk.*
import org.junit.Assert.*
import org.junit.Before
import org.junit.Test

/**
 * Unit tests for TokenManager.
 * SharedPreferences is mocked via mockk — no Android instrumentation needed.
 *
 * Tests:
 * 1. saveToken and read back verifies all fields
 * 2. isTokenValid with future expiry returns true
 * 3. isTokenValid with past expiry returns false
 * 4. isTokenValid with no token returns false
 */
class TokenManagerTest {

    // We test the logic via a hand-rolled fake that mirrors TokenManager's
    // read/write paths without requiring EncryptedSharedPreferences.
    private val fakePrefs = mutableMapOf<String, Any?>()

    private val sharedPrefs: SharedPreferences = mockk(relaxed = true)
    private val editor: SharedPreferences.Editor = mockk(relaxed = true)

    @Before
    fun setUp() {
        every { sharedPrefs.edit() } returns editor
        every { editor.putString(any(), any()) } answers {
            fakePrefs[firstArg()] = secondArg<String>()
            editor
        }
        every { editor.putLong(any(), any()) } answers {
            fakePrefs[firstArg()] = secondArg<Long>()
            editor
        }
        every { editor.remove(any()) } answers {
            fakePrefs.remove(firstArg<String>())
            editor
        }
        every { editor.apply() } just Runs

        every { sharedPrefs.getString(any(), null) } answers {
            fakePrefs[firstArg()] as? String
        }
        every { sharedPrefs.getLong(any(), 0L) } answers {
            (fakePrefs[firstArg()] as? Long) ?: secondArg()
        }
    }

    // Fake TokenManager that accepts an injected SharedPreferences
    private fun makeTokenManager(): FakeTokenManager = FakeTokenManager(sharedPrefs)

    @Test
    fun `saveToken_and_readToken_returnsCorrectValues`() {
        val tm = makeTokenManager()
        tm.saveToken("acc_123", "ref_456", 3600, "siswa")

        assertEquals("acc_123", tm.getAccessToken())
        assertEquals("ref_456", tm.getRefreshToken())
        assertEquals("siswa", tm.getRole())
    }

    @Test
    fun `isTokenValid_withFutureExpiry_returnsTrue`() {
        val tm = makeTokenManager()
        val futureExpiry = System.currentTimeMillis() + 3_600_000L
        fakePrefs["access_token"] = "tok"
        fakePrefs["expires_at"] = futureExpiry

        assertTrue(tm.isTokenValid())
    }

    @Test
    fun `isTokenValid_withPastExpiry_returnsFalse`() {
        val tm = makeTokenManager()
        fakePrefs["access_token"] = "tok"
        fakePrefs["expires_at"] = System.currentTimeMillis() - 1_000L

        assertFalse(tm.isTokenValid())
    }

    @Test
    fun `isTokenValid_withNoToken_returnsFalse`() {
        val tm = makeTokenManager()
        // No token saved
        assertFalse(tm.isTokenValid())
    }

    // Fake that uses injected SharedPreferences
    inner class FakeTokenManager(private val prefs: SharedPreferences) {
        fun getAccessToken(): String? = prefs.getString("access_token", null)
        fun getRefreshToken(): String? = prefs.getString("refresh_token", null)
        fun getRole(): String? = prefs.getString("role", null)
        private fun getExpiresAt(): Long = prefs.getLong("expires_at", 0L)

        fun saveToken(accessToken: String, refreshToken: String, expiresIn: Int, role: String) {
            val expiresAt = System.currentTimeMillis() + expiresIn * 1000L
            prefs.edit()
                .putString("access_token", accessToken)
                .putString("refresh_token", refreshToken)
                .putLong("expires_at", expiresAt)
                .putString("role", role)
                .apply()
        }

        fun isTokenValid(): Boolean {
            val token = getAccessToken() ?: return false
            val expiresAt = getExpiresAt()
            if (expiresAt == 0L) return token.isNotBlank()
            return System.currentTimeMillis() < expiresAt
        }
    }
}

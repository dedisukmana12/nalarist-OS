package id.nos.core.auth

import retrofit2.http.Body
import retrofit2.http.POST

/**
 * Retrofit service interface for /api/v1/auth/* endpoints.
 * Actual implementation arrives in WF-04 when the backend auth
 * endpoints are ready.
 */
interface AuthService {
    @POST("api/v1/auth/login")
    suspend fun login(@Body request: LoginRequest): LoginResponse

    @POST("api/v1/auth/refresh")
    suspend fun refresh(@Body request: RefreshRequest): RefreshResponse

    @POST("api/v1/auth/logout")
    suspend fun logout(@Body request: LogoutRequest)
}

data class LoginRequest(val username: String, val password: String)
data class LoginResponse(
    val access_token: String,
    val refresh_token: String,
    val expires_in: Int,
    val role: String
)
data class RefreshRequest(val refresh_token: String)
data class RefreshResponse(val access_token: String, val expires_in: Int)
data class LogoutRequest(val refresh_token: String)

/**
 * Repository mediating token lifecycle between AuthService and TokenManager.
 */
class AuthRepository(
    private val authService: AuthService,
    private val tokenManager: TokenManager
) {
    suspend fun login(username: String, password: String): Result<LoginResponse> = runCatching {
        val response = authService.login(LoginRequest(username, password))
        tokenManager.saveToken(response.access_token, response.refresh_token, response.expires_in, response.role)
        response
    }

    suspend fun refresh(): Result<RefreshResponse> = runCatching {
        val refreshToken = tokenManager.getRefreshToken()
            ?: error("No refresh token stored")
        val response = authService.refresh(RefreshRequest(refreshToken))
        tokenManager.saveTokens(response.access_token, refreshToken)
        response
    }

    suspend fun logout() {
        val refreshToken = tokenManager.getRefreshToken()
        if (refreshToken != null) {
            runCatching { authService.logout(LogoutRequest(refreshToken)) }
        }
        tokenManager.clearTokens()
    }
}

package id.nos.core.ui

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import id.nos.core.auth.AuthRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.IOException

/**
 * ViewModel for LoginScreen.
 * Calls AuthRepository.login() and maps results to UiState<LoginResult>.
 * On 401: isAuthError = false (wrong credentials, not an expired token).
 * On network error: isAuthError = false (connectivity problem).
 * Initial state is null (not started), transitions to Loading, then Success or Error.
 */
data class LoginResult(val role: String)

class LoginViewModel(
    private val authRepository: AuthRepository
) : ViewModel() {

    private val _state = MutableStateFlow<UiState<LoginResult>?>(null)
    val state: StateFlow<UiState<LoginResult>?> = _state

    fun login(username: String, password: String) {
        _state.value = UiState.Loading
        viewModelScope.launch {
            authRepository.login(username, password)
                .onSuccess { response ->
                    _state.value = UiState.Success(LoginResult(role = response.role))
                }
                .onFailure { error ->
                    when {
                        error is retrofit2.HttpException && error.code() == 401 -> {
                            _state.value = UiState.Error(
                                message = "Kredensial tidak valid",
                                isAuthError = false
                            )
                        }
                        error is IOException -> {
                            _state.value = UiState.Error(
                                message = "Gagal terhubung ke server",
                                isAuthError = false
                            )
                        }
                        else -> {
                            _state.value = UiState.Error(
                                message = error.message ?: "Terjadi kesalahan",
                                isAuthError = false
                            )
                        }
                    }
                }
        }
    }
}

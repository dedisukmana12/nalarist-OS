package id.nos.core.ui

sealed class UiState<out T> {
    object Loading : UiState<Nothing>()
    data class Success<T>(val data: T) : UiState<T>()
    data class Error(val message: String, val isAuthError: Boolean = false) : UiState<Nothing>()
}

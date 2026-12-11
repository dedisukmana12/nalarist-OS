package id.nos.siswa

import id.nos.core.auth.AuthRepository
import id.nos.core.auth.LoginResponse
import id.nos.core.ui.LoginResult
import id.nos.core.ui.LoginViewModel
import id.nos.core.ui.UiState
import io.mockk.*
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.test.*
import org.junit.After
import org.junit.Assert.*
import org.junit.Before
import org.junit.Test
import java.io.IOException

/**
 * Unit tests for LoginViewModel.
 *
 * Tests:
 * 1. login_success_emitsSuccessState
 * 2. login_invalidCredentials_emitsError (401)
 * 3. login_networkError_emitsError
 */
@OptIn(ExperimentalCoroutinesApi::class)
class LoginViewModelTest {

    private val testDispatcher = StandardTestDispatcher()
    private val authRepository: AuthRepository = mockk()

    @Before
    fun setUp() {
        Dispatchers.setMain(testDispatcher)
    }

    @After
    fun tearDown() {
        Dispatchers.resetMain()
    }

    private fun makeViewModel() = LoginViewModel(authRepository)

    @Test
    fun `login_success_emitsSuccessState`() = runTest {
        coEvery { authRepository.login("user", "pass") } returns Result.success(
            LoginResponse(
                access_token = "tok_abc",
                refresh_token = "ref_def",
                expires_in = 3600,
                role = "siswa"
            )
        )

        val vm = makeViewModel()
        vm.login("user", "pass")
        advanceUntilIdle()

        val state = vm.state.value
        assertTrue("Expected Success but got $state", state is UiState.Success)
        assertEquals("siswa", (state as UiState.Success<LoginResult>).data.role)
    }

    @Test
    fun `login_invalidCredentials_emitsError`() = runTest {
        val httpException = retrofit2.HttpException(
            retrofit2.Response.error<Any>(401, okhttp3.ResponseBody.create(null, ""))
        )
        coEvery { authRepository.login("user", "wrong") } returns Result.failure(httpException)

        val vm = makeViewModel()
        vm.login("user", "wrong")
        advanceUntilIdle()

        val state = vm.state.value
        assertTrue("Expected Error but got $state", state is UiState.Error)
        val error = state as UiState.Error
        assertEquals("Kredensial tidak valid", error.message)
        assertFalse(error.isAuthError)
    }

    @Test
    fun `login_networkError_emitsError`() = runTest {
        coEvery { authRepository.login("user", "pass") } returns Result.failure(IOException("timeout"))

        val vm = makeViewModel()
        vm.login("user", "pass")
        advanceUntilIdle()

        val state = vm.state.value
        assertTrue("Expected Error but got $state", state is UiState.Error)
        val error = state as UiState.Error
        assertEquals("Gagal terhubung ke server", error.message)
        assertFalse(error.isAuthError)
    }
}

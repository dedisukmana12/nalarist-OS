package id.nos.core.network

import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

/**
 * Retrofit + OkHttp client factory.
 * baseUrl is supplied at construction time from TenantConfig — never hardcoded.
 */
object ApiClient {
    fun create(baseUrl: String, authInterceptor: AuthInterceptor, debug: Boolean = false): Retrofit {
        val logging = HttpLoggingInterceptor().apply {
            // Only log full request/response bodies (including auth headers) in debug builds.
            // Release builds default to NONE to prevent token leakage via logcat.
            level = if (debug) HttpLoggingInterceptor.Level.BODY else HttpLoggingInterceptor.Level.NONE
        }
        val client = OkHttpClient.Builder()
            .addInterceptor(authInterceptor)
            .addInterceptor(logging)
            .connectTimeout(30, TimeUnit.SECONDS)
            .readTimeout(30, TimeUnit.SECONDS)
            .build()

        return Retrofit.Builder()
            .baseUrl(baseUrl)
            .client(client)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
    }
}

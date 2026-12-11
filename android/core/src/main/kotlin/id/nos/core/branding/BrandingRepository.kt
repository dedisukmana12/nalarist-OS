package id.nos.core.branding

import retrofit2.http.GET

/**
 * Retrofit service interface for the branding endpoint.
 * APK first tries /api/v1/public/branding (modern endpoint, WF-04);
 * falls back to /api/branding (legacy) if the modern one returns 404.
 */
interface BrandingService {
    @GET("api/v1/public/branding")
    suspend fun getBrandingV1(): BrandingResponse

    @GET("api/branding")
    suspend fun getBrandingLegacy(): BrandingResponse
}

class BrandingRepository(private val brandingService: BrandingService) {
    suspend fun fetchBranding(): Result<BrandingData> = runCatching {
        try {
            brandingService.getBrandingV1().data
        } catch (e: retrofit2.HttpException) {
            // Only fall back to legacy on 404 — v1 endpoint exists (WF-02).
            // Any other HTTP error (500, 403, etc.) is re-thrown so callers can handle it.
            if (e.code() == 404) {
                brandingService.getBrandingLegacy().data
            } else {
                throw e
            }
        }
        // Network errors (IOException) propagate as-is via runCatching.
    }
}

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
        } catch (e: Exception) {
            // Fallback to legacy endpoint when v1 is not yet available
            brandingService.getBrandingLegacy().data
        }
    }
}

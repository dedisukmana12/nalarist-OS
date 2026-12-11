package id.nos.core.branding

import io.mockk.*
import kotlinx.coroutines.test.runTest
import org.junit.Assert.*
import org.junit.Test
import java.io.IOException

/**
 * Unit tests for BrandingRepository.
 *
 * Tests:
 * 1. getBranding_success_returnsData
 * 2. getBranding_404_fallbackToLegacy
 * 3. getBranding_networkError_throwsException
 */
class BrandingRepositoryTest {

    private val service: BrandingService = mockk()

    private fun makeRepo() = BrandingRepository(service)

    private fun sampleBrandingData() = BrandingData(
        nama_sekolah = "MA BojongJati",
        nama_aplikasi = "MA BOJONGJATI",
        kode_sekolah = "mabojongjati",
        npsn = "20280225",
        jenjang = 3,
        logo_url = "https://example.nos/logo.png",
        warna_primer = "#0F5132",
        warna_aksen = "#059669",
        tahun_ajaran = "2026/2027",
        semester = "Ganjil",
        id_smt = 1,
        server_time = "2026-12-10T07:00:00+07:00"
    )

    @Test
    fun `getBranding_success_returnsData`() = runTest {
        val expected = sampleBrandingData()
        coEvery { service.getBrandingV1() } returns BrandingResponse(
            status = true, code = 200, data = expected
        )

        val result = makeRepo().fetchBranding()

        assertTrue(result.isSuccess)
        val data = result.getOrThrow()
        assertEquals("MA BojongJati", data.nama_sekolah)
        assertEquals("#0F5132", data.warna_primer)
        assertEquals("https://example.nos/logo.png", data.logo_url)
    }

    @Test
    fun `getBranding_404_fallbackToLegacy`() = runTest {
        val expected = sampleBrandingData()
        coEvery { service.getBrandingV1() } throws retrofit2.HttpException(
            mockk {
                every { code() } returns 404
                every { message() } returns "Not Found"
            }
        )
        coEvery { service.getBrandingLegacy() } returns BrandingResponse(
            status = true, code = 200, data = expected
        )

        val result = makeRepo().fetchBranding()

        assertTrue(result.isSuccess)
        assertEquals("MA BojongJati", result.getOrThrow().nama_sekolah)
    }

    @Test
    fun `getBranding_networkError_throwsException`() = runTest {
        coEvery { service.getBrandingV1() } throws IOException("Network unavailable")

        val result = makeRepo().fetchBranding()

        assertTrue(result.isFailure)
        assertTrue(result.exceptionOrNull() is IOException)
    }
}

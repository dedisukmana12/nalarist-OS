/**
 * Per-tenant build configuration.
 * Values are injected via Gradle project properties (-P flags) or gradle.properties.
 * Zero hardcoded domain names or tenant codes here.
 */
data class TenantConfig(
    val tenantCode: String,
    val baseUrl: String,
    val appNameSiswa: String,
    val appNameGuru: String,
    val appNameOrangtua: String,
    val versionName: String,
    val versionCode: Int
) {
    /**
     * Generate a safe Android applicationId for the given role.
     * Normalises tenantCode: lowercase, strip non-alphanumeric, max 50 chars.
     * Returns "id.nos.{normalizedCode}.{role}".
     * Valid roles: "siswa", "guru", "orangtua".
     */
    fun applicationId(role: String): String {
        val normalized = tenantCode
            .lowercase()
            .replace(Regex("[^a-z0-9]"), "")
            .take(50)
        return "id.nos.$normalized.$role"
    }

    companion object {
        /**
         * Read configuration from Gradle project properties.
         * All values must come from -P flags or gradle.properties;
         * defaults are safe for development/CI only.
         */
        fun fromProject(project: org.gradle.api.Project): TenantConfig {
            fun prop(key: String, default: String) =
                project.findProperty(key)?.toString()?.takeIf { it.isNotBlank() } ?: default
            return TenantConfig(
                tenantCode      = prop("TENANT_CODE",          "demo"),
                baseUrl         = prop("BASE_URL",             "https://demo.nos.id"),
                appNameSiswa    = prop("APP_NAME_SISWA",       prop("APP_NAME", "NOS Siswa")),
                appNameGuru     = prop("APP_NAME_GURU",        prop("APP_NAME", "NOS Guru")),
                appNameOrangtua = prop("APP_NAME_ORANGTUA",    prop("APP_NAME", "NOS Orang Tua")),
                versionName     = prop("VERSION_NAME",         "1.0.0"),
                versionCode     = prop("VERSION_CODE",         "1").toIntOrNull() ?: 1
            )
        }

        /**
         * Alias for fromProject — used when Gradle project properties are accessed
         * via the Properties API in workflow_dispatch CI builds.
         */
        fun fromProperties(project: org.gradle.api.Project): TenantConfig = fromProject(project)
    }
}

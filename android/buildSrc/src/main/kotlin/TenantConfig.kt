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
                tenantCode   = prop("TENANT_CODE",         "demo"),
                baseUrl      = prop("BASE_URL",            "https://demo.nos.id"),
                appNameSiswa = prop("APP_NAME_SISWA",      prop("APP_NAME", "NOS Siswa")),
                appNameGuru  = prop("APP_NAME_GURU",       prop("APP_NAME", "NOS Guru")),
                appNameOrangtua = prop("APP_NAME_ORANGTUA",prop("APP_NAME", "NOS Orang Tua")),
                versionName  = prop("VERSION_NAME",        "1.0.0"),
                versionCode  = prop("VERSION_CODE",        "1").toIntOrNull() ?: 1
            )
        }
    }
}

import TenantConfig

plugins {
    alias(libs.plugins.android.application)
    alias(libs.plugins.kotlin.android)
    alias(libs.plugins.hilt)
    kotlin("kapt")
}

val tenant = TenantConfig.fromProject(project)

android {
    namespace = "id.nos.siswa"
    compileSdk = 35

    defaultConfig {
        applicationId = TenantConfig.fromProperties(project).applicationId("siswa")
        minSdk = 26
        targetSdk = 35
        versionCode = tenant.versionCode
        versionName = tenant.versionName
        resValue("string", "app_name", tenant.appNameSiswa)
        buildConfigField("String", "BASE_URL", "\"${tenant.baseUrl}\"")
        buildConfigField("String", "TENANT_CODE", "\"${tenant.tenantCode}\"")
    }

    buildFeatures {
        compose = true
        buildConfig = true
    }

    composeOptions {
        kotlinCompilerExtensionVersion = "1.5.14"
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }

    signingConfigs {
        create("release") {
            storeFile = file(project.findProperty("KEYSTORE_PATH") ?: "keystore.jks")
            storePassword = project.findProperty("KEYSTORE_PASSWORD")?.toString() ?: ""
            keyAlias = project.findProperty("KEY_ALIAS")?.toString() ?: ""
            keyPassword = project.findProperty("KEY_PASSWORD")?.toString() ?: ""
        }
    }

    buildTypes {
        release {
            isMinifyEnabled = true
            proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"), "proguard-rules.pro")
            signingConfig = signingConfigs.getByName("release")
        }
    }
}

dependencies {
    implementation(project(":core"))
    implementation(platform(libs.compose.bom))
    implementation(libs.compose.ui)
    implementation(libs.compose.material3)
    implementation(libs.navigation.compose)
    implementation(libs.lifecycle.viewmodel.compose)
    implementation(libs.hilt.android)
    kapt(libs.hilt.compiler)
    testImplementation(libs.mockk)
    testImplementation(libs.coroutines.test)
}

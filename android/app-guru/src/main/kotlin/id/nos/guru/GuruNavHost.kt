package id.nos.guru

import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.List
import androidx.compose.material.icons.filled.Search
import androidx.compose.material3.*
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.ui.Modifier
import androidx.navigation.NavDestination.Companion.hierarchy
import androidx.navigation.NavGraph.Companion.findStartDestination
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import id.nos.core.auth.TokenManager
import id.nos.core.navigation.NavRoutes
import id.nos.core.ui.LoginScreen
import id.nos.core.ui.LoginViewModel
import id.nos.core.ui.SplashScreen
import id.nos.core.ui.SplashViewModel
import id.nos.guru.ui.*

/**
 * Root NavHost for app-guru.
 * Flow: splash → login → guru_home (bottom nav: Dashboard, Radar KBM, Scan Gerbang).
 */
@Composable
fun GuruNavHost(
    splashViewModel: SplashViewModel,
    loginViewModel: LoginViewModel,
    dashboardViewModel: GuruDashboardViewModel,
    radarViewModel: RadarKbmViewModel,
    scanViewModel: ScanGerbangViewModel,
    tokenManager: TokenManager,
    cacheStore: GuruCacheStore
) {
    val rootNav = rememberNavController()

    NavHost(navController = rootNav, startDestination = NavRoutes.SPLASH) {

        composable(NavRoutes.SPLASH) {
            SplashScreen(
                viewModel = splashViewModel,
                onNavigateToLogin = {
                    rootNav.navigate(NavRoutes.LOGIN) {
                        popUpTo(NavRoutes.SPLASH) { inclusive = true }
                    }
                }
            )
        }

        composable(NavRoutes.LOGIN) {
            LoginScreen(
                viewModel = loginViewModel,
                onLoginSuccess = {
                    rootNav.navigate(NavRoutes.GURU_HOME) {
                        popUpTo(NavRoutes.LOGIN) { inclusive = true }
                    }
                }
            )
        }

        composable(NavRoutes.GURU_HOME) {
            GuruHomeWithBottomNav(
                dashboardViewModel = dashboardViewModel,
                radarViewModel = radarViewModel,
                scanViewModel = scanViewModel,
                tokenManager = tokenManager,
                cacheStore = cacheStore,
                onAuthExpired = {
                    rootNav.navigate(NavRoutes.LOGIN) {
                        popUpTo(NavRoutes.GURU_HOME) { inclusive = true }
                    }
                }
            )
        }
    }
}

private sealed class GuruTab(val route: String, val label: String, val icon: androidx.compose.ui.graphics.vector.ImageVector) {
    object Dashboard  : GuruTab("tab_guru_dashboard", "Dashboard",   Icons.Filled.Home)
    object RadarKbm   : GuruTab("tab_radar_kbm",      "Radar KBM",  Icons.Filled.List)
    object ScanGerbang: GuruTab("tab_scan_gerbang",   "Scan",        Icons.Filled.Search)
}

@Composable
private fun GuruHomeWithBottomNav(
    dashboardViewModel: GuruDashboardViewModel,
    radarViewModel: RadarKbmViewModel,
    scanViewModel: ScanGerbangViewModel,
    tokenManager: TokenManager,
    cacheStore: GuruCacheStore,
    onAuthExpired: () -> Unit
) {
    val tabNav = rememberNavController()
    val tabs = listOf(GuruTab.Dashboard, GuruTab.RadarKbm, GuruTab.ScanGerbang)

    Scaffold(
        bottomBar = {
            NavigationBar {
                val navBackStackEntry by tabNav.currentBackStackEntryAsState()
                val currentDest = navBackStackEntry?.destination
                tabs.forEach { tab ->
                    NavigationBarItem(
                        selected = currentDest?.hierarchy?.any { it.route == tab.route } == true,
                        onClick = {
                            tabNav.navigate(tab.route) {
                                popUpTo(tabNav.graph.findStartDestination().id) { saveState = true }
                                launchSingleTop = true
                                restoreState = true
                            }
                        },
                        icon = { Icon(tab.icon, contentDescription = tab.label) },
                        label = { Text(tab.label) }
                    )
                }
            }
        }
    ) { innerPadding ->
        NavHost(
            navController = tabNav,
            startDestination = GuruTab.Dashboard.route,
            modifier = Modifier.padding(innerPadding)
        ) {
            composable(GuruTab.Dashboard.route) {
                GuruDashboardScreen(
                    viewModel = dashboardViewModel,
                    tokenManager = tokenManager,
                    cacheStore = cacheStore,
                    onAuthExpired = onAuthExpired,
                    onNavigateToScanGerbang = {
                        tabNav.navigate(GuruTab.ScanGerbang.route) {
                            launchSingleTop = true
                        }
                    },
                    onNavigateToRadarKbm = {
                        tabNav.navigate(GuruTab.RadarKbm.route) {
                            launchSingleTop = true
                        }
                    }
                )
            }
            composable(GuruTab.RadarKbm.route) {
                RadarKbmScreen(
                    viewModel = radarViewModel,
                    tokenManager = tokenManager,
                    onAuthExpired = onAuthExpired
                )
            }
            composable(GuruTab.ScanGerbang.route) {
                ScanGerbangScreen(
                    viewModel = scanViewModel,
                    tokenManager = tokenManager,
                    onAuthExpired = onAuthExpired
                )
            }
        }
    }
}

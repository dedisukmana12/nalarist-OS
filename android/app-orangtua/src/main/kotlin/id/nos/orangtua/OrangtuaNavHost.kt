package id.nos.orangtua

import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.DateRange
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.List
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
import id.nos.orangtua.ui.*

/**
 * Root NavHost for app-orangtua.
 * Flow: splash → login → orangtua_home (bottom nav: Dashboard, Keuangan, Ajukan Izin).
 */
@Composable
fun OrangtuaNavHost(
    splashViewModel: SplashViewModel,
    loginViewModel: LoginViewModel,
    dashboardViewModel: OrangtuaDashboardViewModel,
    financeViewModel: OrangtuaFinanceViewModel,
    izinViewModel: IzinViewModel,
    tokenManager: TokenManager,
    cacheStore: OrangtuaCacheStore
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
                    rootNav.navigate(NavRoutes.ORANGTUA_HOME) {
                        popUpTo(NavRoutes.LOGIN) { inclusive = true }
                    }
                }
            )
        }

        composable(NavRoutes.ORANGTUA_HOME) {
            OrangtuaHomeWithBottomNav(
                dashboardViewModel = dashboardViewModel,
                financeViewModel = financeViewModel,
                izinViewModel = izinViewModel,
                tokenManager = tokenManager,
                cacheStore = cacheStore,
                onAuthExpired = {
                    rootNav.navigate(NavRoutes.LOGIN) {
                        popUpTo(NavRoutes.ORANGTUA_HOME) { inclusive = true }
                    }
                }
            )
        }
    }
}

private sealed class OrangtuaTab(val route: String, val label: String, val icon: androidx.compose.ui.graphics.vector.ImageVector) {
    object Dashboard : OrangtuaTab("tab_orangtua_dashboard", "Dashboard",  Icons.Filled.Home)
    object Finance   : OrangtuaTab("tab_keuangan",           "Keuangan",   Icons.Filled.List)
    object Izin      : OrangtuaTab("tab_izin",               "Ajukan Izin",Icons.Filled.DateRange)
}

@Composable
private fun OrangtuaHomeWithBottomNav(
    dashboardViewModel: OrangtuaDashboardViewModel,
    financeViewModel: OrangtuaFinanceViewModel,
    izinViewModel: IzinViewModel,
    tokenManager: TokenManager,
    cacheStore: OrangtuaCacheStore,
    onAuthExpired: () -> Unit
) {
    val tabNav = rememberNavController()
    val tabs = listOf(OrangtuaTab.Dashboard, OrangtuaTab.Finance, OrangtuaTab.Izin)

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
            startDestination = OrangtuaTab.Dashboard.route,
            modifier = Modifier.padding(innerPadding)
        ) {
            composable(OrangtuaTab.Dashboard.route) {
                OrangtuaDashboardScreen(
                    viewModel = dashboardViewModel,
                    tokenManager = tokenManager,
                    cacheStore = cacheStore,
                    onAuthExpired = onAuthExpired
                )
            }
            composable(OrangtuaTab.Finance.route) {
                OrangtuaFinanceScreen(
                    viewModel = financeViewModel,
                    tokenManager = tokenManager,
                    cacheStore = cacheStore,
                    onAuthExpired = onAuthExpired
                )
            }
            composable(OrangtuaTab.Izin.route) {
                IzinScreen(
                    viewModel = izinViewModel,
                    tokenManager = tokenManager,
                    onAuthExpired = onAuthExpired
                )
            }
        }
    }
}

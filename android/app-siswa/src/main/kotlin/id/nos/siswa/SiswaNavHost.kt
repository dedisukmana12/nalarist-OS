package id.nos.siswa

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
import id.nos.siswa.ui.*

/**
 * Root NavHost for app-siswa.
 * Flow: splash → login → siswa_home (bottom nav: Dashboard, Attendance, Schedule).
 */
@Composable
fun SiswaNavHost(
    splashViewModel: SplashViewModel,
    loginViewModel: LoginViewModel,
    dashboardViewModel: SiswaDashboardViewModel,
    attendanceViewModel: SiswaAttendanceViewModel,
    scheduleViewModel: SiswaScheduleViewModel,
    tokenManager: TokenManager,
    cacheStore: SiswaCacheStore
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
                    rootNav.navigate(NavRoutes.SISWA_HOME) {
                        popUpTo(NavRoutes.LOGIN) { inclusive = true }
                    }
                }
            )
        }

        composable(NavRoutes.SISWA_HOME) {
            SiswaHomeWithBottomNav(
                dashboardViewModel = dashboardViewModel,
                attendanceViewModel = attendanceViewModel,
                scheduleViewModel = scheduleViewModel,
                tokenManager = tokenManager,
                cacheStore = cacheStore,
                onAuthExpired = {
                    rootNav.navigate(NavRoutes.LOGIN) {
                        popUpTo(NavRoutes.SISWA_HOME) { inclusive = true }
                    }
                }
            )
        }
    }
}

private sealed class SiswaTab(val route: String, val label: String, val icon: androidx.compose.ui.graphics.vector.ImageVector) {
    object Dashboard  : SiswaTab("tab_dashboard",  "Dashboard",  Icons.Filled.Home)
    object Attendance : SiswaTab("tab_attendance", "Presensi",   Icons.Filled.List)
    object Schedule   : SiswaTab("tab_schedule",   "Jadwal",     Icons.Filled.DateRange)
}

@Composable
private fun SiswaHomeWithBottomNav(
    dashboardViewModel: SiswaDashboardViewModel,
    attendanceViewModel: SiswaAttendanceViewModel,
    scheduleViewModel: SiswaScheduleViewModel,
    tokenManager: TokenManager,
    cacheStore: SiswaCacheStore,
    onAuthExpired: () -> Unit
) {
    val tabNav = rememberNavController()
    val tabs = listOf(SiswaTab.Dashboard, SiswaTab.Attendance, SiswaTab.Schedule)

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
            startDestination = SiswaTab.Dashboard.route,
            modifier = Modifier.padding(innerPadding)
        ) {
            composable(SiswaTab.Dashboard.route) {
                SiswaDashboardScreen(
                    viewModel = dashboardViewModel,
                    tokenManager = tokenManager,
                    cacheStore = cacheStore,
                    onAuthExpired = onAuthExpired
                )
            }
            composable(SiswaTab.Attendance.route) {
                SiswaAttendanceScreen(
                    viewModel = attendanceViewModel,
                    tokenManager = tokenManager,
                    cacheStore = cacheStore,
                    onAuthExpired = onAuthExpired
                )
            }
            composable(SiswaTab.Schedule.route) {
                SiswaScheduleScreen(
                    viewModel = scheduleViewModel,
                    tokenManager = tokenManager,
                    cacheStore = cacheStore,
                    onAuthExpired = onAuthExpired
                )
            }
        }
    }
}

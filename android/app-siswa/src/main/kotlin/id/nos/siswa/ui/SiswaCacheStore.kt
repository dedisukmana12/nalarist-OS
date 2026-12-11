package id.nos.siswa.ui

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.*
import androidx.datastore.preferences.preferencesDataStore
import com.google.gson.Gson
import kotlinx.coroutines.flow.first

/** DataStore-backed cache for siswa screens. Keys include timestamps. */
class SiswaCacheStore(private val context: Context) {

    private val Context.dataStore: DataStore<Preferences> by preferencesDataStore(name = "siswa_cache")

    private val gson = Gson()

    private val KEY_DASHBOARD = stringPreferencesKey("siswa_dashboard_cache")
    private val KEY_DASHBOARD_TS = longPreferencesKey("siswa_dashboard_cache_ts")
    private val KEY_ATTENDANCE = stringPreferencesKey("siswa_attendance_cache")
    private val KEY_ATTENDANCE_TS = longPreferencesKey("siswa_attendance_cache_ts")
    private val KEY_SCHEDULE = stringPreferencesKey("siswa_schedule_cache")
    private val KEY_SCHEDULE_TS = longPreferencesKey("siswa_schedule_cache_ts")

    suspend fun saveDashboard(data: SiswaDashboard) {
        context.dataStore.edit { prefs ->
            prefs[KEY_DASHBOARD] = gson.toJson(data)
            prefs[KEY_DASHBOARD_TS] = System.currentTimeMillis()
        }
    }

    suspend fun getDashboard(): SiswaDashboard? {
        val prefs = context.dataStore.data.first()
        val json = prefs[KEY_DASHBOARD] ?: return null
        return runCatching { gson.fromJson(json, SiswaDashboard::class.java) }.getOrNull()
    }

    suspend fun getDashboardTimestamp(): Long {
        return context.dataStore.data.first()[KEY_DASHBOARD_TS] ?: 0L
    }

    suspend fun saveAttendance(data: List<AttendanceRecord>) {
        context.dataStore.edit { prefs ->
            prefs[KEY_ATTENDANCE] = gson.toJson(data)
            prefs[KEY_ATTENDANCE_TS] = System.currentTimeMillis()
        }
    }

    suspend fun getAttendance(): List<AttendanceRecord>? {
        val prefs = context.dataStore.data.first()
        val json = prefs[KEY_ATTENDANCE] ?: return null
        return runCatching {
            gson.fromJson(json, Array<AttendanceRecord>::class.java).toList()
        }.getOrNull()
    }

    suspend fun getAttendanceTimestamp(): Long {
        return context.dataStore.data.first()[KEY_ATTENDANCE_TS] ?: 0L
    }

    suspend fun saveSchedule(data: List<ScheduleEntry>) {
        context.dataStore.edit { prefs ->
            prefs[KEY_SCHEDULE] = gson.toJson(data)
            prefs[KEY_SCHEDULE_TS] = System.currentTimeMillis()
        }
    }

    suspend fun getSchedule(): List<ScheduleEntry>? {
        val prefs = context.dataStore.data.first()
        val json = prefs[KEY_SCHEDULE] ?: return null
        return runCatching {
            gson.fromJson(json, Array<ScheduleEntry>::class.java).toList()
        }.getOrNull()
    }

    suspend fun getScheduleTimestamp(): Long {
        return context.dataStore.data.first()[KEY_SCHEDULE_TS] ?: 0L
    }
}

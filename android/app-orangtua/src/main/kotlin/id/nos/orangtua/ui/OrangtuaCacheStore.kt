package id.nos.orangtua.ui

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.*
import androidx.datastore.preferences.preferencesDataStore
import com.google.gson.Gson
import kotlinx.coroutines.flow.first

/** DataStore-backed cache for orangtua screens. Keys include timestamps. */
class OrangtuaCacheStore(private val context: Context) {

    private val Context.dataStore: DataStore<Preferences> by preferencesDataStore(name = "orangtua_cache")

    private val gson = Gson()

    private val KEY_CHILDREN    = stringPreferencesKey("orangtua_children_cache")
    private val KEY_CHILDREN_TS = longPreferencesKey("orangtua_children_cache_ts")
    private val KEY_ATTENDANCE  = stringPreferencesKey("orangtua_attendance_cache")
    private val KEY_ATTEND_TS   = longPreferencesKey("orangtua_attendance_cache_ts")
    private val KEY_FINANCE     = stringPreferencesKey("orangtua_finance_cache")
    private val KEY_FINANCE_TS  = longPreferencesKey("orangtua_finance_cache_ts")

    suspend fun saveChildren(data: List<ChildAttendance>) {
        context.dataStore.edit { prefs ->
            prefs[KEY_CHILDREN] = gson.toJson(data)
            prefs[KEY_CHILDREN_TS] = System.currentTimeMillis()
        }
    }

    suspend fun getChildren(): List<ChildAttendance>? {
        val json = context.dataStore.data.first()[KEY_CHILDREN] ?: return null
        return runCatching { gson.fromJson(json, Array<ChildAttendance>::class.java).toList() }.getOrNull()
    }

    suspend fun getChildrenTimestamp(): Long = context.dataStore.data.first()[KEY_CHILDREN_TS] ?: 0L

    suspend fun saveAttendance(data: List<ChildAttendance>) {
        context.dataStore.edit { prefs ->
            prefs[KEY_ATTENDANCE] = gson.toJson(data)
            prefs[KEY_ATTEND_TS] = System.currentTimeMillis()
        }
    }

    suspend fun getAttendanceTimestamp(): Long = context.dataStore.data.first()[KEY_ATTEND_TS] ?: 0L

    suspend fun saveFinance(data: List<FinanceRecord>) {
        context.dataStore.edit { prefs ->
            prefs[KEY_FINANCE] = gson.toJson(data)
            prefs[KEY_FINANCE_TS] = System.currentTimeMillis()
        }
    }

    suspend fun getFinance(): List<FinanceRecord>? {
        val json = context.dataStore.data.first()[KEY_FINANCE] ?: return null
        return runCatching { gson.fromJson(json, Array<FinanceRecord>::class.java).toList() }.getOrNull()
    }

    suspend fun getFinanceTimestamp(): Long = context.dataStore.data.first()[KEY_FINANCE_TS] ?: 0L
}

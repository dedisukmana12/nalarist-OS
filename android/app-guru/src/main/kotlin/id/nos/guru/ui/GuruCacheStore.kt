package id.nos.guru.ui

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.*
import androidx.datastore.preferences.preferencesDataStore
import com.google.gson.Gson
import kotlinx.coroutines.flow.first

/** DataStore-backed cache for guru screens. Keys include timestamps. */
class GuruCacheStore(private val context: Context) {

    private val Context.dataStore: DataStore<Preferences> by preferencesDataStore(name = "guru_cache")

    private val gson = Gson()

    private val KEY_JADWAL = stringPreferencesKey("guru_jadwal_cache")
    private val KEY_JADWAL_TS = longPreferencesKey("guru_jadwal_cache_ts")

    suspend fun saveJadwal(data: List<JadwalEntry>) {
        context.dataStore.edit { prefs ->
            prefs[KEY_JADWAL] = gson.toJson(data)
            prefs[KEY_JADWAL_TS] = System.currentTimeMillis()
        }
    }

    suspend fun getJadwal(): List<JadwalEntry>? {
        val prefs = context.dataStore.data.first()
        val json = prefs[KEY_JADWAL] ?: return null
        return runCatching {
            gson.fromJson(json, Array<JadwalEntry>::class.java).toList()
        }.getOrNull()
    }

    suspend fun getJadwalTimestamp(): Long {
        return context.dataStore.data.first()[KEY_JADWAL_TS] ?: 0L
    }
}

package id.nos.core.db

import android.content.Context
import androidx.room.Database
import androidx.room.Room
import androidx.room.RoomDatabase

@Database(entities = [OfflineSyncEntity::class], version = 1, exportSchema = false)
abstract class NosDatabase : RoomDatabase() {
    abstract fun offlineSyncDao(): OfflineSyncDao

    companion object {
        @Volatile private var INSTANCE: NosDatabase? = null

        fun getDatabase(context: Context): NosDatabase {
            return INSTANCE ?: synchronized(this) {
                Room.databaseBuilder(context, NosDatabase::class.java, "nos_offline_db")
                    .build()
                    .also { INSTANCE = it }
            }
        }
    }
}

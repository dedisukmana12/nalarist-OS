package id.nos.core.db

import androidx.room.*

@Dao
interface OfflineSyncDao {
    @Query("SELECT * FROM offline_sync_queue WHERE synced = 0 ORDER BY createdAt ASC")
    suspend fun getPendingItems(): List<OfflineSyncEntity>

    @Insert
    suspend fun insert(item: OfflineSyncEntity): Long

    @Update
    suspend fun update(item: OfflineSyncEntity)

    @Query("UPDATE offline_sync_queue SET synced = 1 WHERE id = :id")
    suspend fun markSynced(id: Long)
}

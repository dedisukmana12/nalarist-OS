package id.nos.core.db

import androidx.room.Entity
import androidx.room.PrimaryKey

@Entity(tableName = "offline_sync_queue")
data class OfflineSyncEntity(
    @PrimaryKey(autoGenerate = true) val id: Long = 0,
    val endpoint: String,
    val method: String, // POST, PUT
    val body: String,   // JSON string
    val createdAt: Long = System.currentTimeMillis(),
    val retryCount: Int = 0,
    val synced: Boolean = false
)

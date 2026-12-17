package ir.yektap.epicghostgps.data.local

import android.content.Context
import androidx.room.Dao
import androidx.room.Database
import androidx.room.Entity
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.PrimaryKey
import androidx.room.Query
import androidx.room.Room
import androidx.room.RoomDatabase
import ir.yektap.epicghostgps.model.LatLngPoint
import ir.yektap.epicghostgps.model.PointType
import ir.yektap.epicghostgps.model.RouteData
import ir.yektap.epicghostgps.model.RoutePoint
import ir.yektap.epicghostgps.model.RouteSource
import ir.yektap.epicghostgps.model.TravelMode
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map
import org.json.JSONArray
import org.json.JSONObject

@Entity(tableName = "saved_routes")
data class RouteEntity(
  @PrimaryKey val id: String,
  val name: String,
  val pointsJson: String,
  val polylineJson: String,
  val travelMode: String,
  val isClosedLoop: Boolean,
  val totalDistanceMeters: Double,
  val source: String,
  val createdAt: Long,
)

@Dao
interface RouteDao {
  @Query("SELECT * FROM saved_routes ORDER BY createdAt DESC")
  fun getAllRoutes(): Flow<List<RouteEntity>>

  @Insert(onConflict = OnConflictStrategy.REPLACE)
  suspend fun insertRoute(route: RouteEntity)

  @Query("DELETE FROM saved_routes WHERE id = :id")
  suspend fun deleteRouteById(id: String)

  @Query("UPDATE saved_routes SET name = :newName WHERE id = :id")
  suspend fun renameRoute(id: String, newName: String)
}

@Database(entities = [RouteEntity::class], version = 1, exportSchema = false)
abstract class AppDatabase : RoomDatabase() {
  abstract fun routeDao(): RouteDao

  companion object {
    @Volatile private var instance: AppDatabase? = null

    fun getInstance(context: Context): AppDatabase =
      instance
        ?: synchronized(this) {
          instance
            ?: Room.databaseBuilder(
                context.applicationContext,
                AppDatabase::class.java,
                "ghostroute_database",
              )
              .build()
              .also { instance = it }
        }
  }
}

class RouteRepository(private val routeDao: RouteDao) {

  val savedRoutes: Flow<List<RouteData>> =
    routeDao.getAllRoutes().map { entities -> entities.map { it.toDomain() } }

  suspend fun saveRoute(route: RouteData) {
    routeDao.insertRoute(route.toEntity())
  }

  suspend fun deleteRoute(id: String) {
    routeDao.deleteRouteById(id)
  }

  suspend fun renameRoute(id: String, newName: String) {
    routeDao.renameRoute(id, newName.trim())
  }

  private fun RouteData.toEntity(): RouteEntity {
    val pointsArr = JSONArray()
    points.forEach { p ->
      pointsArr.put(
        JSONObject().apply {
          put("id", p.id)
          put("lat", p.latitude)
          put("lng", p.longitude)
          put("order", p.order)
          put("dwell", p.dwellSeconds)
          put("type", p.type.name)
        }
      )
    }

    val polyArr = JSONArray()
    roadPathCoordinates.forEach { pt ->
      polyArr.put(
        JSONArray().apply {
          put(pt.latitude)
          put(pt.longitude)
        }
      )
    }

    return RouteEntity(
      id = id,
      name = name,
      pointsJson = pointsArr.toString(),
      polylineJson = polyArr.toString(),
      travelMode = travelMode.name,
      isClosedLoop = isClosedLoop,
      totalDistanceMeters = totalDistanceMeters,
      source = source.name,
      createdAt = createdAt,
    )
  }

  private fun RouteEntity.toDomain(): RouteData {
    val parsedPoints = buildList {
      val arr = runCatching { JSONArray(pointsJson) }.getOrNull() ?: JSONArray()
      for (i in 0 until arr.length()) {
        val obj = arr.optJSONObject(i) ?: continue
        add(
          RoutePoint(
            id = obj.optString("id"),
            latitude = obj.optDouble("lat"),
            longitude = obj.optDouble("lng"),
            order = obj.optInt("order", i),
            dwellSeconds = obj.optInt("dwell", 0),
            type =
              runCatching { PointType.valueOf(obj.optString("type")) }
                .getOrDefault(PointType.WAYPOINT),
          )
        )
      }
    }

    val parsedPoly = buildList {
      val arr = runCatching { JSONArray(polylineJson) }.getOrNull() ?: JSONArray()
      for (i in 0 until arr.length()) {
        val pair = arr.optJSONArray(i) ?: continue
        if (pair.length() >= 2) {
          add(LatLngPoint(pair.optDouble(0), pair.optDouble(1)))
        }
      }
    }

    return RouteData(
      id = id,
      name = name,
      points = parsedPoints,
      roadPathCoordinates = parsedPoly,
      travelMode = runCatching { TravelMode.valueOf(travelMode) }.getOrDefault(TravelMode.DRIVING),
      isClosedLoop = isClosedLoop,
      totalDistanceMeters = totalDistanceMeters,
      source = runCatching { RouteSource.valueOf(source) }.getOrDefault(RouteSource.MANUAL),
      createdAt = createdAt,
    )
  }
}

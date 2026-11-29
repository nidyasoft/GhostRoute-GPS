package com.example.data.local

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.floatPreferencesKey
import androidx.datastore.preferences.core.longPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import com.example.model.AppLanguage
import com.example.model.DistanceUnit
import com.example.model.MapSource
import com.example.model.MapType
import com.example.model.SimulationSettings
import com.example.model.SurfaceStyle
import com.example.model.ThemeMode
import com.example.model.ThemePattern
import com.example.model.TravelMode
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map

private val Context.settingsDataStore: DataStore<Preferences> by
  preferencesDataStore(name = "ghostroute_settings")

class SettingsRepository(private val context: Context) {

  private object Keys {
    val ON_THE_ROADS = booleanPreferencesKey("on_the_roads")
    val TRAVEL_MODE = stringPreferencesKey("travel_mode")
    val CLOSED_ROUTE = booleanPreferencesKey("closed_route")
    val PARKING_AT_ENDPOINT = booleanPreferencesKey("parking_at_endpoint")
    val TARGET_SPEED_KMH = floatPreferencesKey("target_speed_kmh")
    val VARIABLE_SPEED_ENABLED = booleanPreferencesKey("variable_speed_enabled")
    val VARIABLE_SPEED_MIN_KMH = floatPreferencesKey("variable_speed_min_kmh")
    val VARIABLE_SPEED_MAX_KMH = floatPreferencesKey("variable_speed_max_kmh")
    val MAP_SOURCE = stringPreferencesKey("map_source")
    val MAP_TYPE = stringPreferencesKey("map_type")
    val DISTANCE_UNIT = stringPreferencesKey("distance_unit")
    val UPDATE_DELAY_SECONDS = floatPreferencesKey("update_delay_seconds")
    val FLUCTUATE_STANDING_METERS = floatPreferencesKey("fluctuate_standing_meters")
    val ACCURACY_METERS = floatPreferencesKey("accuracy_meters")
    val SLOW_DOWN_BEFORE_TURNING = booleanPreferencesKey("slow_down_before_turning")
    val REALISTIC_MOTION = booleanPreferencesKey("realistic_motion")
    val SOUND_NOTIFICATION = booleanPreferencesKey("sound_notification")
    val FOLLOW_MARKER = booleanPreferencesKey("follow_marker")
    val LANGUAGE = stringPreferencesKey("language")
    val GOOGLE_MAPS_API_KEY = stringPreferencesKey("google_maps_api_key")
    val ORS_API_KEY = stringPreferencesKey("ors_api_key")
    val THEME_MODE = stringPreferencesKey("theme_mode")
    val THEME_PATTERN = stringPreferencesKey("theme_pattern")
    val CUSTOM_PRIMARY_HEX = longPreferencesKey("custom_primary_hex")
    val HAS_CUSTOM_PRIMARY = booleanPreferencesKey("has_custom_primary")
    val SURFACE_STYLE = stringPreferencesKey("surface_style")
  }

  val settingsFlow: Flow<SimulationSettings> =
    context.settingsDataStore.data.map { prefs ->
      SimulationSettings(
        onTheRoads = prefs[Keys.ON_THE_ROADS] ?: true,
        travelMode = enumOrDefault(prefs[Keys.TRAVEL_MODE], TravelMode.DRIVING),
        isClosedRoute = prefs[Keys.CLOSED_ROUTE] ?: false,
        parkingAtEndpoint = prefs[Keys.PARKING_AT_ENDPOINT] ?: false,
        targetSpeedKmh = prefs[Keys.TARGET_SPEED_KMH] ?: 45f,
        variableSpeedEnabled = prefs[Keys.VARIABLE_SPEED_ENABLED] ?: false,
        variableSpeedMinKmh = prefs[Keys.VARIABLE_SPEED_MIN_KMH] ?: 5f,
        variableSpeedMaxKmh = prefs[Keys.VARIABLE_SPEED_MAX_KMH] ?: 150f,
        mapSource = enumOrDefault(prefs[Keys.MAP_SOURCE], MapSource.OSM),
        mapType = enumOrDefault(prefs[Keys.MAP_TYPE], MapType.NORMAL),
        distanceUnit = enumOrDefault(prefs[Keys.DISTANCE_UNIT], DistanceUnit.KM),
        updateDelaySeconds = prefs[Keys.UPDATE_DELAY_SECONDS] ?: 1.0f,
        fluctuateStandingMeters = prefs[Keys.FLUCTUATE_STANDING_METERS] ?: 0.1f,
        accuracyMeters = prefs[Keys.ACCURACY_METERS] ?: 5.0f,
        slowDownBeforeTurning = prefs[Keys.SLOW_DOWN_BEFORE_TURNING] ?: false,
        realisticMotion = prefs[Keys.REALISTIC_MOTION] ?: false,
        soundNotification = prefs[Keys.SOUND_NOTIFICATION] ?: true,
        followMarker = prefs[Keys.FOLLOW_MARKER] ?: true,
        language = enumOrDefault(prefs[Keys.LANGUAGE], AppLanguage.EN),
        googleMapsApiKey = prefs[Keys.GOOGLE_MAPS_API_KEY] ?: "",
        orsApiKey = prefs[Keys.ORS_API_KEY] ?: "",
        themeMode = enumOrDefault(prefs[Keys.THEME_MODE], ThemeMode.DARK),
        themePattern = enumOrDefault(prefs[Keys.THEME_PATTERN], ThemePattern.TACTICAL_TEAL),
        customPrimaryHex =
          if (prefs[Keys.HAS_CUSTOM_PRIMARY] == true) prefs[Keys.CUSTOM_PRIMARY_HEX] else null,
        surfaceStyle = enumOrDefault(prefs[Keys.SURFACE_STYLE], SurfaceStyle.GLASS),
      )
    }

  suspend fun updateSettings(transform: (SimulationSettings) -> SimulationSettings) {
    context.settingsDataStore.edit { prefs ->
      val current =
        SimulationSettings(
          onTheRoads = prefs[Keys.ON_THE_ROADS] ?: true,
          travelMode = enumOrDefault(prefs[Keys.TRAVEL_MODE], TravelMode.DRIVING),
          isClosedRoute = prefs[Keys.CLOSED_ROUTE] ?: false,
          parkingAtEndpoint = prefs[Keys.PARKING_AT_ENDPOINT] ?: false,
          targetSpeedKmh = prefs[Keys.TARGET_SPEED_KMH] ?: 45f,
          variableSpeedEnabled = prefs[Keys.VARIABLE_SPEED_ENABLED] ?: false,
          variableSpeedMinKmh = prefs[Keys.VARIABLE_SPEED_MIN_KMH] ?: 5f,
          variableSpeedMaxKmh = prefs[Keys.VARIABLE_SPEED_MAX_KMH] ?: 150f,
          mapSource = enumOrDefault(prefs[Keys.MAP_SOURCE], MapSource.OSM),
          mapType = enumOrDefault(prefs[Keys.MAP_TYPE], MapType.NORMAL),
          distanceUnit = enumOrDefault(prefs[Keys.DISTANCE_UNIT], DistanceUnit.KM),
          updateDelaySeconds = prefs[Keys.UPDATE_DELAY_SECONDS] ?: 1.0f,
          fluctuateStandingMeters = prefs[Keys.FLUCTUATE_STANDING_METERS] ?: 0.1f,
          accuracyMeters = prefs[Keys.ACCURACY_METERS] ?: 5.0f,
          slowDownBeforeTurning = prefs[Keys.SLOW_DOWN_BEFORE_TURNING] ?: false,
          realisticMotion = prefs[Keys.REALISTIC_MOTION] ?: false,
          soundNotification = prefs[Keys.SOUND_NOTIFICATION] ?: true,
          followMarker = prefs[Keys.FOLLOW_MARKER] ?: true,
          language = enumOrDefault(prefs[Keys.LANGUAGE], AppLanguage.EN),
          googleMapsApiKey = prefs[Keys.GOOGLE_MAPS_API_KEY] ?: "",
          orsApiKey = prefs[Keys.ORS_API_KEY] ?: "",
          themeMode = enumOrDefault(prefs[Keys.THEME_MODE], ThemeMode.DARK),
          themePattern = enumOrDefault(prefs[Keys.THEME_PATTERN], ThemePattern.TACTICAL_TEAL),
          customPrimaryHex =
            if (prefs[Keys.HAS_CUSTOM_PRIMARY] == true) prefs[Keys.CUSTOM_PRIMARY_HEX] else null,
          surfaceStyle = enumOrDefault(prefs[Keys.SURFACE_STYLE], SurfaceStyle.GLASS),
        )
      val next = transform(current)
      prefs[Keys.ON_THE_ROADS] = next.onTheRoads
      prefs[Keys.TRAVEL_MODE] = next.travelMode.name
      prefs[Keys.CLOSED_ROUTE] = next.isClosedRoute
      prefs[Keys.PARKING_AT_ENDPOINT] = next.parkingAtEndpoint
      prefs[Keys.TARGET_SPEED_KMH] = next.targetSpeedKmh.coerceIn(1f, 300f)
      val clampedMin = minOf(next.variableSpeedMinKmh, next.variableSpeedMaxKmh).coerceIn(1f, 300f)
      val clampedMax = maxOf(next.variableSpeedMinKmh, next.variableSpeedMaxKmh).coerceIn(clampedMin, 300f)
      prefs[Keys.VARIABLE_SPEED_ENABLED] = next.variableSpeedEnabled
      prefs[Keys.VARIABLE_SPEED_MIN_KMH] = clampedMin
      prefs[Keys.VARIABLE_SPEED_MAX_KMH] = clampedMax
      prefs[Keys.MAP_SOURCE] = next.mapSource.name
      prefs[Keys.MAP_TYPE] = next.mapType.name
      prefs[Keys.DISTANCE_UNIT] = next.distanceUnit.name
      prefs[Keys.UPDATE_DELAY_SECONDS] = next.updateDelaySeconds.coerceIn(0.2f, 60f)
      prefs[Keys.FLUCTUATE_STANDING_METERS] = next.fluctuateStandingMeters.coerceIn(0f, 100f)
      prefs[Keys.ACCURACY_METERS] = next.accuracyMeters.coerceIn(1f, 500f)
      prefs[Keys.SLOW_DOWN_BEFORE_TURNING] = next.slowDownBeforeTurning
      prefs[Keys.REALISTIC_MOTION] = next.realisticMotion
      prefs[Keys.SOUND_NOTIFICATION] = next.soundNotification
      prefs[Keys.FOLLOW_MARKER] = next.followMarker
      prefs[Keys.LANGUAGE] = next.language.name
      prefs[Keys.GOOGLE_MAPS_API_KEY] = next.googleMapsApiKey.trim()
      prefs[Keys.ORS_API_KEY] = next.orsApiKey.trim()
      prefs[Keys.THEME_MODE] = next.themeMode.name
      prefs[Keys.THEME_PATTERN] = next.themePattern.name
      if (next.customPrimaryHex != null) {
        prefs[Keys.HAS_CUSTOM_PRIMARY] = true
        prefs[Keys.CUSTOM_PRIMARY_HEX] = next.customPrimaryHex
      } else {
        prefs[Keys.HAS_CUSTOM_PRIMARY] = false
        prefs.remove(Keys.CUSTOM_PRIMARY_HEX)
      }
      prefs[Keys.SURFACE_STYLE] = next.surfaceStyle.name
    }
  }

  private inline fun <reified T : Enum<T>> enumOrDefault(raw: String?, default: T): T {
    if (raw.isNullOrBlank()) return default
    return runCatching { enumValueOf<T>(raw) }.getOrDefault(default)
  }
}

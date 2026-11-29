package com.example.location

import android.content.Context
import android.location.Location
import android.location.LocationManager
import android.location.provider.ProviderProperties
import android.os.Build
import android.os.SystemClock
import android.util.Log

sealed interface InjectionResult {
  data object Success : InjectionResult

  data class SecurityFailure(val message: String) : InjectionResult
}

class LocationInjector(context: Context) {
  private val locationManager =
    context.getSystemService(Context.LOCATION_SERVICE) as LocationManager

  private val registeredProviders = mutableSetOf<String>()

  private fun targetProviders(): List<String> = buildList {
    add(LocationManager.GPS_PROVIDER)
    add(LocationManager.NETWORK_PROVIDER)
    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
      add(LocationManager.FUSED_PROVIDER)
    }
  }

  fun initializeProviders(): InjectionResult {
    var gpsRegistered = false
    var lastSecurityError: String? = null

    for (provider in targetProviders()) {
      try {
        try {
          locationManager.removeTestProvider(provider)
        } catch (_: IllegalArgumentException) {
          // Provider was not previously registered as a test provider.
        } catch (_: SecurityException) {
          // Will be caught below when adding.
        }

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
          val properties =
            ProviderProperties.Builder()
              .setHasNetworkRequirement(provider == LocationManager.NETWORK_PROVIDER)
              .setHasSatelliteRequirement(provider == LocationManager.GPS_PROVIDER)
              .setHasCellRequirement(false)
              .setHasMonetaryCost(false)
              .setHasAltitudeSupport(true)
              .setHasSpeedSupport(true)
              .setHasBearingSupport(true)
              .setPowerUsage(ProviderProperties.POWER_USAGE_LOW)
              .setAccuracy(ProviderProperties.ACCURACY_FINE)
              .build()
          locationManager.addTestProvider(provider, properties)
        } else {
          @Suppress("DEPRECATION")
          locationManager.addTestProvider(
            provider,
            provider == LocationManager.NETWORK_PROVIDER,
            provider == LocationManager.GPS_PROVIDER,
            false,
            false,
            true,
            true,
            true,
            1,
            1,
          )
        }
        locationManager.setTestProviderEnabled(provider, true)
        registeredProviders.add(provider)
        if (provider == LocationManager.GPS_PROVIDER) {
          gpsRegistered = true
        }
      } catch (se: SecurityException) {
        lastSecurityError = se.message ?: "Mock location permission not granted in Developer Options."
        Log.w(TAG, "SecurityException adding test provider $provider: ${se.message}")
      } catch (e: Exception) {
        Log.w(TAG, "Could not register test provider $provider: ${e.message}")
      }
    }

    return if (registeredProviders.isEmpty() || (!gpsRegistered && lastSecurityError != null)) {
      InjectionResult.SecurityFailure(
        lastSecurityError ?: "Unable to register mock location test provider."
      )
    } else {
      InjectionResult.Success
    }
  }

  fun injectLocation(
    latitude: Double,
    longitude: Double,
    bearing: Float,
    speedMetersPerSecond: Float,
    accuracyMeters: Float,
    altitudeMeters: Double = 18.0,
  ): InjectionResult {
    if (registeredProviders.isEmpty()) {
      val init = initializeProviders()
      if (init is InjectionResult.SecurityFailure) return init
    }

    val nowMillis = System.currentTimeMillis()
    val nowElapsedNanos = SystemClock.elapsedRealtimeNanos()
    var anySuccess = false
    var securityError: String? = null

    for (provider in registeredProviders.toList()) {
      val loc =
        Location(provider).apply {
          this.latitude = latitude
          this.longitude = longitude
          this.altitude = altitudeMeters
          this.accuracy = accuracyMeters.coerceAtLeast(1f)
          this.bearing = ((bearing % 360f) + 360f) % 360f
          this.speed = speedMetersPerSecond.coerceAtLeast(0f)
          this.time = nowMillis
          this.elapsedRealtimeNanos = nowElapsedNanos
          if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            this.bearingAccuracyDegrees = 5f
            this.speedAccuracyMetersPerSecond = 0.5f
            this.verticalAccuracyMeters = 3f
          }
        }
      try {
        locationManager.setTestProviderLocation(provider, loc)
        anySuccess = true
      } catch (se: SecurityException) {
        securityError = se.message ?: "Mock location access revoked."
      } catch (e: Exception) {
        Log.w(TAG, "Failed injecting location to $provider: ${e.message}")
      }
    }

    return if (!anySuccess && securityError != null) {
      InjectionResult.SecurityFailure(securityError)
    } else {
      InjectionResult.Success
    }
  }

  fun cleanupProviders() {
    for (provider in registeredProviders.toList()) {
      try {
        locationManager.setTestProviderEnabled(provider, false)
      } catch (_: Exception) {}
      try {
        locationManager.removeTestProvider(provider)
      } catch (_: Exception) {}
    }
    registeredProviders.clear()
  }

  companion object {
    private const val TAG = "LocationInjector"
  }
}

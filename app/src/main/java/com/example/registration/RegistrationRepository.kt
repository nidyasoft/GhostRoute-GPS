package com.example.registration

import android.annotation.SuppressLint
import android.content.Context
import android.provider.Settings
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.longPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map

private val Context.registrationDataStore: DataStore<Preferences> by
  preferencesDataStore(name = "ghostroute_registration")

data class RegistrationState(
  val deviceKey: String = "",
  val randomChallenge: String = "",
  val requestCode: String = "",
  val isActivated: Boolean = false,
  val activatedAt: Long? = null,
  val activationCodeMasked: String = "",
)

class RegistrationRepository(private val context: Context) {

  private object Keys {
    val RANDOM_CHALLENGE = stringPreferencesKey("reg_random_challenge")
    val ACTIVATION_CODE = stringPreferencesKey("reg_activation_code")
    val ACTIVATED_AT = longPreferencesKey("reg_activated_at")
  }

  private val deviceKey: String by lazy { computeStableDeviceKey() }

  @SuppressLint("HardwareIds")
  private fun computeStableDeviceKey(): String {
    val androidId =
      runCatching {
          Settings.Secure.getString(context.contentResolver, Settings.Secure.ANDROID_ID)
        }
        .getOrNull()
    return RegistrationCrypto.computeDeviceKey(androidId, context.packageName)
  }

  val registrationState: Flow<RegistrationState> =
    context.registrationDataStore.data.map { prefs ->
      val challenge = prefs[Keys.RANDOM_CHALLENGE].orEmpty()
      val storedCode = prefs[Keys.ACTIVATION_CODE].orEmpty()
      val activatedAt = prefs[Keys.ACTIVATED_AT]

      if (challenge.isBlank()) {
        RegistrationState(
          deviceKey = deviceKey,
          randomChallenge = "",
          requestCode = "",
          isActivated = false,
          activatedAt = null,
        )
      } else {
        val requestCode = RegistrationCrypto.formatRequestCode(deviceKey, challenge)
        val verified =
          storedCode.isNotBlank() && RegistrationCrypto.verifyActivationCode(requestCode, storedCode)
        RegistrationState(
          deviceKey = deviceKey,
          randomChallenge = challenge,
          requestCode = requestCode,
          isActivated = verified,
          activatedAt = if (verified) activatedAt else null,
          activationCodeMasked = if (verified) storedCode else "",
        )
      }
    }

  suspend fun ensureChallengeInitialized() {
    context.registrationDataStore.edit { prefs ->
      if (prefs[Keys.RANDOM_CHALLENGE].isNullOrBlank()) {
        prefs[Keys.RANDOM_CHALLENGE] = RegistrationCrypto.generateRandomNumericString(10)
      }
    }
  }

  suspend fun regenerateChallenge() {
    context.registrationDataStore.edit { prefs ->
      prefs[Keys.RANDOM_CHALLENGE] = RegistrationCrypto.generateRandomNumericString(10)
      prefs.remove(Keys.ACTIVATION_CODE)
      prefs.remove(Keys.ACTIVATED_AT)
    }
  }

  suspend fun activateWithCode(inputCode: String): Boolean {
    var success = false
    context.registrationDataStore.edit { prefs ->
      val challenge =
        prefs[Keys.RANDOM_CHALLENGE]?.takeIf { it.isNotBlank() }
          ?: RegistrationCrypto.generateRandomNumericString(10).also {
            prefs[Keys.RANDOM_CHALLENGE] = it
          }
      val requestCode = RegistrationCrypto.formatRequestCode(deviceKey, challenge)
      if (RegistrationCrypto.verifyActivationCode(requestCode, inputCode)) {
        val canonical = RegistrationCrypto.computeActivationCode(requestCode)
        prefs[Keys.ACTIVATION_CODE] = canonical
        prefs[Keys.ACTIVATED_AT] = System.currentTimeMillis()
        success = true
      }
    }
    return success
  }
}

package com.example

import com.example.registration.RegistrationCrypto
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNotEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class RegistrationCryptoTest {

  @Test
  fun deviceKey_isDeterministic8HexChars() {
    val key1 = RegistrationCrypto.computeDeviceKey("9774d56d682e549c", "com.aistudio.ghostroutegps.k7m2px")
    val key2 = RegistrationCrypto.computeDeviceKey("9774d56d682e549c", "com.aistudio.ghostroutegps.k7m2px")
    val differentId = RegistrationCrypto.computeDeviceKey("1111111111111111", "com.aistudio.ghostroutegps.k7m2px")

    assertEquals(8, key1.length)
    assertTrue(key1.matches(Regex("^[0-9A-F]{8}$")))
    assertEquals(key1, key2)
    assertNotEquals(key1, differentId)
  }

  @Test
  fun generateRandomNumericString_returnsExactDigits() {
    val challenge1 = RegistrationCrypto.generateRandomNumericString(10)
    val challenge2 = RegistrationCrypto.generateRandomNumericString(10)

    assertEquals(10, challenge1.length)
    assertTrue(challenge1.all { it.isDigit() })
    assertTrue(challenge1.first() in '1'..'9')
    assertNotEquals(challenge1, challenge2)
  }

  @Test
  fun activationCode_matchesStandaloneHtmlVectorAndVerifies() {
    val requestCode = "GR-A4F9C21B-8472910412"
    val activationCode = RegistrationCrypto.computeActivationCode(requestCode)

    assertEquals("826C-956C-12B2-937F", activationCode)
    assertTrue(RegistrationCrypto.verifyActivationCode(requestCode, activationCode))
    assertTrue(
      RegistrationCrypto.verifyActivationCode(
        requestCode,
        activationCode.lowercase().replace("-", " "),
      )
    )
    assertFalse(RegistrationCrypto.verifyActivationCode(requestCode, "0000-0000-0000-0000"))
    assertFalse(
      RegistrationCrypto.verifyActivationCode("GR-A4F9C21B-8472910413", activationCode)
    )
  }
}

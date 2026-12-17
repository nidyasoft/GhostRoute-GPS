package ir.yektap.epicghostgps

import android.content.Context
import androidx.test.core.app.ApplicationProvider
import ir.yektap.epicghostgps.billing.ChannelConfig
import ir.yektap.epicghostgps.billing.DistributionChannel
import org.junit.Assert.assertEquals
import org.junit.Test
import org.junit.runner.RunWith
import org.robolectric.RobolectricTestRunner
import org.robolectric.annotation.Config

@RunWith(RobolectricTestRunner::class)
@Config(sdk = [35])
class ExampleRobolectricTest {

  @Test
  fun `read string and package metadata from context`() {
    val context = ApplicationProvider.getApplicationContext<Context>()
    val appName = context.getString(R.string.app_name)
    assertEquals("Epic Ghost GPS", appName)
    assertEquals("epicghostgps.yektap.ir", BuildConfig.APPLICATION_ID)
    assertEquals(DistributionChannel.CAFE_BAZAAR, ChannelConfig.channel)
  }
}

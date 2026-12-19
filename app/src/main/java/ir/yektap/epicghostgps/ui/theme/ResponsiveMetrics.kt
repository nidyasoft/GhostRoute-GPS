package ir.yektap.epicghostgps.ui.theme

import androidx.compose.runtime.Immutable
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp

enum class ScreenWidthTier {
  COMPACT_NARROW, // < 400.dp (e.g., 360dp phones)
  STANDARD, // 400.dp .. 599.dp
  EXPANDED, // >= 600.dp (tablets / unfolded foldables)
}

@Immutable
data class ResponsiveMetrics(
  val tier: ScreenWidthTier = ScreenWidthTier.STANDARD,
  val availableWidth: Dp = 412.dp,
  val availableHeight: Dp = 800.dp,
  val horizontalPadding: Dp = 14.dp,
  val cardPadding: Dp = 14.dp,
  val sectionSpacing: Dp = 12.dp,
  val joystickDiameter: Dp = 136.dp,
  val useTwoRowTopBar: Boolean = false,
  val compactHudByDefault: Boolean = false,
  val stackDualButtons: Boolean = false,
  val contentMaxWidth: Dp = 700.dp,
) {
  val isNarrow: Boolean
    get() = tier == ScreenWidthTier.COMPACT_NARROW

  val isShortHeight: Boolean
    get() = availableHeight < 700.dp

  companion object {
    fun fromConstraints(maxWidth: Dp, maxHeight: Dp): ResponsiveMetrics =
      when {
        maxWidth < 400.dp ->
          ResponsiveMetrics(
            tier = ScreenWidthTier.COMPACT_NARROW,
            availableWidth = maxWidth,
            availableHeight = maxHeight,
            horizontalPadding = 10.dp,
            cardPadding = 12.dp,
            sectionSpacing = 10.dp,
            joystickDiameter = 108.dp,
            useTwoRowTopBar = true,
            compactHudByDefault = true,
            stackDualButtons = true,
            contentMaxWidth = 600.dp,
          )
        maxWidth >= 600.dp ->
          ResponsiveMetrics(
            tier = ScreenWidthTier.EXPANDED,
            availableWidth = maxWidth,
            availableHeight = maxHeight,
            horizontalPadding = 20.dp,
            cardPadding = 18.dp,
            sectionSpacing = 16.dp,
            joystickDiameter = 148.dp,
            useTwoRowTopBar = false,
            compactHudByDefault = false,
            stackDualButtons = false,
            contentMaxWidth = 700.dp,
          )
        else ->
          ResponsiveMetrics(
            tier = ScreenWidthTier.STANDARD,
            availableWidth = maxWidth,
            availableHeight = maxHeight,
            horizontalPadding = 14.dp,
            cardPadding = 14.dp,
            sectionSpacing = 14.dp,
            joystickDiameter = 132.dp,
            useTwoRowTopBar = false,
            compactHudByDefault = maxHeight < 700.dp,
            stackDualButtons = false,
            contentMaxWidth = 700.dp,
          )
      }
  }
}

val LocalResponsiveMetrics = staticCompositionLocalOf { ResponsiveMetrics() }

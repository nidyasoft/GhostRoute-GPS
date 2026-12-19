package ir.yektap.epicghostgps.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.foundation.layout.BoxWithConstraints
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.ColorScheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Shapes
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.Immutable
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.luminance
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import ir.yektap.epicghostgps.i18n.Strings
import ir.yektap.epicghostgps.i18n.localizedStrings
import ir.yektap.epicghostgps.model.AppLanguage
import ir.yektap.epicghostgps.model.SimulationSettings
import ir.yektap.epicghostgps.model.SurfaceStyle
import ir.yektap.epicghostgps.model.ThemeMode
import ir.yektap.epicghostgps.model.ThemePattern

@Immutable
data class GhostRouteStyle(
  val isDark: Boolean,
  val accentColor: Color,
  val secondaryAccent: Color,
  val cardCornerRadius: Dp,
  val hudAlpha: Float,
  val surfaceStyle: SurfaceStyle,
  val strings: Strings,
)

val LocalGhostRouteStyle =
  staticCompositionLocalOf {
    GhostRouteStyle(
      isDark = true,
      accentColor = Color(0xFF00BFA5),
      secondaryAccent = Color(0xFF26C6DA),
      cardCornerRadius = 16.dp,
      hudAlpha = 0.90f,
      surfaceStyle = SurfaceStyle.GLASS,
      strings = localizedStrings(AppLanguage.FA),
    )
  }

@Composable
fun GhostRouteTheme(
  settings: SimulationSettings,
  content: @Composable () -> Unit,
) {
  val isDark =
    when (settings.themeMode) {
      ThemeMode.SYSTEM -> isSystemInDarkTheme()
      ThemeMode.DARK -> true
      ThemeMode.LIGHT -> false
    }

  val baseAccent = Color(settings.customPrimaryHex ?: settings.themePattern.displayHex)
  val secondaryAccent =
    when (settings.themePattern) {
      ThemePattern.TACTICAL_TEAL -> Color(0xFF26C6DA)
      ThemePattern.EMERALD_STEALTH -> Color(0xFF69F0AE)
      ThemePattern.MIDNIGHT_COBALT -> Color(0xFF7C4DFF)
      ThemePattern.DESERT_AMBER -> Color(0xFFFF6E40)
    }

  val onPrimary = if (baseAccent.luminance() > 0.45f) Color(0xFF091217) else Color.White

  val colorScheme: ColorScheme =
    if (isDark) {
      darkColorScheme(
        primary = baseAccent,
        onPrimary = onPrimary,
        primaryContainer = baseAccent.copy(alpha = 0.22f),
        onPrimaryContainer = baseAccent,
        secondary = secondaryAccent,
        onSecondary = Color(0xFF091217),
        secondaryContainer = secondaryAccent.copy(alpha = 0.2f),
        onSecondaryContainer = secondaryAccent,
        background = DarkBg,
        onBackground = Color(0xFFE9F0F8),
        surface = DarkSurface,
        onSurface = Color(0xFFE9F0F8),
        surfaceVariant = DarkSurfaceVariant,
        onSurfaceVariant = Color(0xFF9FB0C4),
        outline = DarkOutline,
        error = StatusErrorColor,
        onError = Color.White,
      )
    } else {
      val lightPrimary =
        if (baseAccent.luminance() > 0.6f) {
          Color(
            red = baseAccent.red * 0.72f,
            green = baseAccent.green * 0.72f,
            blue = baseAccent.blue * 0.72f,
            alpha = 1f,
          )
        } else {
          baseAccent
        }
      val onLightPrimary = if (lightPrimary.luminance() > 0.5f) Color(0xFF091217) else Color.White
      lightColorScheme(
        primary = lightPrimary,
        onPrimary = onLightPrimary,
        primaryContainer = lightPrimary.copy(alpha = 0.14f),
        onPrimaryContainer = lightPrimary,
        secondary = secondaryAccent,
        onSecondary = Color(0xFF091217),
        secondaryContainer = secondaryAccent.copy(alpha = 0.14f),
        onSecondaryContainer = Color(0xFF0D2833),
        background = LightBg,
        onBackground = Color(0xFF101A26),
        surface = LightSurface,
        onSurface = Color(0xFF101A26),
        surfaceVariant = LightSurfaceVariant,
        onSurfaceVariant = Color(0xFF4A5C70),
        outline = LightOutline,
        error = Color(0xFFD32F2F),
        onError = Color.White,
      )
    }

  val cornerRadius =
    when (settings.surfaceStyle) {
      SurfaceStyle.INSTRUMENT -> 8.dp
      SurfaceStyle.PILL -> 24.dp
      SurfaceStyle.GLASS -> 16.dp
    }

  val hudAlpha =
    when (settings.surfaceStyle) {
      SurfaceStyle.INSTRUMENT -> 0.96f
      SurfaceStyle.PILL -> 0.95f
      SurfaceStyle.GLASS -> 0.86f
    }

  val shapes =
    Shapes(
      small = RoundedCornerShape((cornerRadius.value * 0.6f).dp),
      medium = RoundedCornerShape(cornerRadius),
      large = RoundedCornerShape((cornerRadius.value * 1.35f).dp),
    )

  val style =
    GhostRouteStyle(
      isDark = isDark,
      accentColor = colorScheme.primary,
      secondaryAccent = secondaryAccent,
      cardCornerRadius = cornerRadius,
      hudAlpha = hudAlpha,
      surfaceStyle = settings.surfaceStyle,
      strings = localizedStrings(settings.language),
    )

  BoxWithConstraints {
    val metrics =
      ResponsiveMetrics.fromConstraints(maxWidth = maxWidth, maxHeight = maxHeight)
    CompositionLocalProvider(
      LocalGhostRouteStyle provides style,
      LocalResponsiveMetrics provides metrics,
    ) {
      MaterialTheme(
        colorScheme = colorScheme,
        typography = ghostRouteTypography(settings.language),
        shapes = shapes,
        content = content,
      )
    }
  }
}

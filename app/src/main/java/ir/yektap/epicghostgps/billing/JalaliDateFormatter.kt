package ir.yektap.epicghostgps.billing

import ir.yektap.epicghostgps.model.AppLanguage
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Date
import java.util.Locale
import java.util.TimeZone

data class JalaliDateTime(
  val year: Int,
  val month: Int,
  val day: Int,
  val hour: Int,
  val minute: Int,
  val second: Int,
  val dayOfWeek: Int, // Calendar.SUNDAY..Calendar.SATURDAY
)

/**
 * Pure-Kotlin Gregorian-to-Jalali (Solar Hijri) converter and Asia/Tehran subscription countdown
 * formatter. Zero external dependencies, works on Android API 24–36 and pure JVM unit tests.
 */
object JalaliDateFormatter {

  val TEHRAN_TIME_ZONE: TimeZone = TimeZone.getTimeZone("Asia/Tehran")

  private val persianMonths =
    arrayOf(
      "فروردین",
      "اردیبهشت",
      "خرداد",
      "تیر",
      "مرداد",
      "شهریور",
      "مهر",
      "آبان",
      "آذر",
      "دی",
      "بهمن",
      "اسفند",
    )

  private val englishMonths =
    arrayOf(
      "Farvardin",
      "Ordibehesht",
      "Khordad",
      "Tir",
      "Mordad",
      "Shahrivar",
      "Mehr",
      "Aban",
      "Azar",
      "Dey",
      "Bahman",
      "Esfand",
    )

  fun gregorianToJalali(gy: Int, gm: Int, gd: Int): Triple<Int, Int, Int> {
    val gDM = intArrayOf(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334)
    val gy2 = if (gm > 2) gy + 1 else gy
    var days =
      355666 +
        (365 * gy) +
        ((gy2 + 3) / 4) -
        ((gy2 + 99) / 100) +
        ((gy2 + 399) / 400) +
        gd +
        gDM[gm - 1]
    var jy = -1595 + (33 * (days / 12053))
    days %= 12053
    jy += 4 * (days / 1461)
    days %= 1461
    if (days > 365) {
      jy += (days - 1) / 365
      days = (days - 1) % 365
    }
    val jm: Int
    val jd: Int
    if (days < 186) {
      jm = 1 + (days / 31)
      jd = 1 + (days % 31)
    } else {
      jm = 7 + ((days - 186) / 30)
      jd = 1 + ((days - 186) % 30)
    }
    return Triple(jy, jm, jd)
  }

  fun isJalaliLeapYear(jy: Int): Boolean {
    val breaks =
      intArrayOf(
        -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324,
        2394, 2456, 3178,
      )
    var jp = breaks[0]
    var jump = 0
    for (i in 1 until breaks.size) {
      val jm = breaks[i]
      jump = jm - jp
      if (jy < jm) break
      jp = jm
    }
    var n = jy - jp
    if (jump - n < 6) n = n - jump + ((jump + 4) / 33) * 33
    var leap = (((n + 1) % 33) - 1) % 4
    if (leap == -1) leap = 4
    return leap == 0
  }

  fun toJalaliDateTime(epochMs: Long, timeZone: TimeZone = TEHRAN_TIME_ZONE): JalaliDateTime {
    val cal = Calendar.getInstance(timeZone)
    cal.timeInMillis = epochMs
    val gy = cal.get(Calendar.YEAR)
    val gm = cal.get(Calendar.MONTH) + 1
    val gd = cal.get(Calendar.DAY_OF_MONTH)
    val (jy, jm, jd) = gregorianToJalali(gy, gm, gd)
    return JalaliDateTime(
      year = jy,
      month = jm,
      day = jd,
      hour = cal.get(Calendar.HOUR_OF_DAY),
      minute = cal.get(Calendar.MINUTE),
      second = cal.get(Calendar.SECOND),
      dayOfWeek = cal.get(Calendar.DAY_OF_WEEK),
    )
  }

  /**
   * Formats e.g. `سه‌شنبه ۲۴ فروردین ۱۴۰۵ — ساعت ۱۸:۳۵` (FA) or `Tue 24 Farvardin 1405 • 18:35` (EN).
   */
  fun formatFullExpiryDateTime(epochMs: Long, language: AppLanguage): String {
    val dt = toJalaliDateTime(epochMs, TEHRAN_TIME_ZONE)
    val timeStr = String.format(Locale.US, "%02d:%02d", dt.hour, dt.minute)
    return if (language == AppLanguage.FA) {
      val wd = weekdayNameFa(dt.dayOfWeek)
      val mName = persianMonths.getOrElse(dt.month - 1) { "" }
      "$wd ${dt.day} $mName ${dt.year} — ساعت $timeStr"
    } else {
      val wd = weekdayNameEn(dt.dayOfWeek)
      val mName = englishMonths.getOrElse(dt.month - 1) { "" }
      "$wd ${dt.day} $mName ${dt.year} • $timeStr (IRST)"
    }
  }

  fun formatShortJalaliDate(epochMs: Long, language: AppLanguage): String {
    val dt = toJalaliDateTime(epochMs, TEHRAN_TIME_ZONE)
    return if (language == AppLanguage.FA) {
      val mName = persianMonths.getOrElse(dt.month - 1) { "" }
      "${dt.day} $mName ${dt.year}"
    } else {
      val mName = englishMonths.getOrElse(dt.month - 1) { "" }
      "${dt.day} $mName ${dt.year}"
    }
  }

  /**
   * Formats remaining subscription duration in days & hours (e.g., `23 روز و 14 ساعت` or `8 ساعت`).
   */
  fun formatRemainingDaysHours(remainingMs: Long, language: AppLanguage): String {
    if (remainingMs <= 0L) {
      return if (language == AppLanguage.FA) "منقضی‌شده" else "Expired"
    }
    val totalMinutes = remainingMs / 60_000L
    val totalHours = remainingMs / 3_600_000L
    val days = totalHours / 24L
    val hours = totalHours % 24L
    val minutes = totalMinutes % 60L

    return if (language == AppLanguage.FA) {
      when {
        days > 0L && hours > 0L -> "$days روز و $hours ساعت"
        days > 0L -> "$days روز"
        hours > 0L -> "$hours ساعت و $minutes دقیقه"
        else -> "${minutes.coerceAtLeast(1L)} دقیقه"
      }
    } else {
      when {
        days > 0L && hours > 0L -> "${days}d ${hours}h"
        days > 0L -> "${days}d"
        hours > 0L -> "${hours}h ${minutes}m"
        else -> "${minutes.coerceAtLeast(1L)}m"
      }
    }
  }

  fun formatCompactRemainingBadge(remainingMs: Long, language: AppLanguage): String {
    if (remainingMs <= 0L) {
      return if (language == AppLanguage.FA) "منقضی" else "Expired"
    }
    val totalHours = remainingMs / 3_600_000L
    val days = totalHours / 24L
    val hours = totalHours % 24L
    return if (language == AppLanguage.FA) {
      when {
        days > 0L && hours > 0L -> "$days روز و $hours ساعت"
        days > 0L -> "$days روز"
        totalHours > 0L -> "$totalHours ساعت"
        else -> "< ۱ ساعت"
      }
    } else {
      when {
        days > 0L && hours > 0L -> "${days}d ${hours}h"
        days > 0L -> "${days}d"
        totalHours > 0L -> "${totalHours}h"
        else -> "<1h"
      }
    }
  }

  /**
   * Parses a MySQL datetime string (`yyyy-MM-dd HH:mm:ss`) or ISO-8601 string or epoch seconds
   * into epoch milliseconds. Returns null if empty/unparseable or `0`.
   */
  fun parseServerTimestampMs(raw: String?): Long? {
    val clean = raw?.trim().orEmpty()
    if (clean.isEmpty() || clean == "0" || clean.equals("null", ignoreCase = true)) return null
    clean.toLongOrNull()?.let { numeric ->
      return if (numeric <= 0L) null
      else if (numeric < 10_000_000_000L) numeric * 1000L
      else numeric
    }
    val patterns =
      listOf(
        "yyyy-MM-dd HH:mm:ss",
        "yyyy-MM-dd'T'HH:mm:ss'Z'",
        "yyyy-MM-dd'T'HH:mm:ssXXX",
        "yyyy-MM-dd'T'HH:mm:ss",
      )
    for (p in patterns) {
      val parsed =
        runCatching {
            val sdf = SimpleDateFormat(p, Locale.US)
            sdf.timeZone = TimeZone.getTimeZone("UTC")
            sdf.parse(clean)?.time
          }
          .getOrNull()
      if (parsed != null && parsed > 0L) return parsed
    }
    return null
  }

  fun parseEpochSecondsToMs(epochSeconds: Long?): Long? =
    epochSeconds?.takeIf { it > 0L }?.let { it * 1000L }

  private fun weekdayNameFa(dayOfWeek: Int): String =
    when (dayOfWeek) {
      Calendar.SATURDAY -> "شنبه"
      Calendar.SUNDAY -> "یک‌شنبه"
      Calendar.MONDAY -> "دوشنبه"
      Calendar.TUESDAY -> "سه‌شنبه"
      Calendar.WEDNESDAY -> "چهارشنبه"
      Calendar.THURSDAY -> "پنج‌شنبه"
      Calendar.FRIDAY -> "جمعه"
      else -> ""
    }

  private fun weekdayNameEn(dayOfWeek: Int): String =
    when (dayOfWeek) {
      Calendar.SATURDAY -> "Sat"
      Calendar.SUNDAY -> "Sun"
      Calendar.MONDAY -> "Mon"
      Calendar.TUESDAY -> "Tue"
      Calendar.WEDNESDAY -> "Wed"
      Calendar.THURSDAY -> "Thu"
      Calendar.FRIDAY -> "Fri"
      else -> ""
    }

  // Keep Date reference clean for callers needing explicit conversion
  fun formatUtcIso(epochMs: Long): String {
    val sdf = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss'Z'", Locale.US)
    sdf.timeZone = TimeZone.getTimeZone("UTC")
    return sdf.format(Date(epochMs))
  }
}

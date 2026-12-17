package ir.yektap.epicghostgps.util

import android.content.ClipData
import android.content.Context
import android.content.Intent
import android.net.Uri
import androidx.core.content.FileProvider
import java.io.File
import java.util.Locale
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

object ApkShareHelper {

  fun getInstalledApkSizeLabel(context: Context): String? {
    val path = context.applicationInfo.publicSourceDir ?: context.applicationInfo.sourceDir ?: return null
    val file = File(path)
    if (!file.exists()) return null
    val sizeMb = file.length() / (1024.0 * 1024.0)
    return String.format(Locale.US, "%.1f MB", sizeMb)
  }

  suspend fun prepareApkForSharing(context: Context): Result<Uri> =
    withContext(Dispatchers.IO) {
      runCatching {
        val sourcePath =
          context.applicationInfo.publicSourceDir
            ?: context.applicationInfo.sourceDir
            ?: error("APK source path unavailable")
        val sourceFile = File(sourcePath)
        require(sourceFile.exists() && sourceFile.canRead()) { "APK file cannot be read" }

        val versionName =
          runCatching {
              @Suppress("DEPRECATION")
              context.packageManager.getPackageInfo(context.packageName, 0).versionName ?: "1.0"
            }
            .getOrDefault("1.0")
            .replace(Regex("[^A-Za-z0-9._-]"), "_")

        val shareDir = File(context.cacheDir, "shared_apk").apply { mkdirs() }
        shareDir.listFiles()?.forEach { existing ->
          if (existing.isFile) existing.delete()
        }

        val destFile = File(shareDir, "Epic-Ghost-GPS-v$versionName.apk")
        sourceFile.inputStream().use { input ->
          destFile.outputStream().use { output -> input.copyTo(output, bufferSize = 64 * 1024) }
        }

        FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", destFile)
      }
    }

  fun launchApkShareChooser(context: Context, apkUri: Uri, chooserTitle: String) {
    val sendIntent =
      Intent(Intent.ACTION_SEND).apply {
        type = "application/vnd.android.package-archive"
        putExtra(Intent.EXTRA_STREAM, apkUri)
        putExtra(Intent.EXTRA_SUBJECT, "Epic Ghost GPS APK")
        clipData = ClipData.newRawUri("Epic Ghost GPS APK", apkUri)
        addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
      }

    val chooser =
      Intent.createChooser(sendIntent, chooserTitle).apply {
        addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
      }
    context.startActivity(chooser)
  }
}

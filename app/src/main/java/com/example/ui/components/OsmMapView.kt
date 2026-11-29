package com.example.ui.components

import android.content.Context
import android.graphics.Bitmap
import android.graphics.Canvas
import android.graphics.Color as AndroidColor
import android.graphics.Paint
import android.graphics.Path
import android.graphics.Typeface
import android.graphics.drawable.BitmapDrawable
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.viewinterop.AndroidView
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.LifecycleEventObserver
import androidx.lifecycle.compose.LocalLifecycleOwner
import com.example.model.LatLngPoint
import com.example.model.MapInteractionMode
import com.example.model.MapSource
import com.example.model.MapType
import com.example.model.PointType
import com.example.model.RouteData
import com.example.model.RoutePoint
import com.example.model.SimulationState
import com.example.ui.MapCameraCommand
import com.example.ui.theme.PinEndRed
import com.example.ui.theme.PinStartGreen
import com.example.ui.theme.PinWaypointOrange
import kotlinx.coroutines.flow.SharedFlow
import org.osmdroid.events.MapEventsReceiver
import org.osmdroid.tileprovider.MapTileProviderBasic
import org.osmdroid.tileprovider.tilesource.OnlineTileSourceBase
import org.osmdroid.tileprovider.tilesource.TileSourceFactory
import org.osmdroid.tileprovider.tilesource.XYTileSource
import org.osmdroid.util.BoundingBox
import org.osmdroid.util.GeoPoint
import org.osmdroid.util.MapTileIndex
import org.osmdroid.views.CustomZoomButtonsController
import org.osmdroid.views.MapView
import org.osmdroid.views.overlay.MapEventsOverlay
import org.osmdroid.views.overlay.Marker
import org.osmdroid.views.overlay.Polyline
import org.osmdroid.views.overlay.TilesOverlay

/**
 * Abstraction interface so alternative map engines (e.g. Google Maps SDK when Play Services + key
 * are available) can be swapped behind a unified contract.
 */
interface MapProviderDescriptor {
  val source: MapSource
  val isAvailableInRuntime: Boolean
}

private object OsmTileSources {
  val EsriSatellite: OnlineTileSourceBase =
    object :
      XYTileSource(
        "EsriWorldImagery",
        0,
        19,
        256,
        ".jpg",
        arrayOf(
          "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/"
        ),
      ) {
      override fun getTileURLString(pMapTileIndex: Long): String {
        val z = MapTileIndex.getZoom(pMapTileIndex)
        val x = MapTileIndex.getX(pMapTileIndex)
        val y = MapTileIndex.getY(pMapTileIndex)
        return "$baseUrl$z/$y/$x"
      }
    }

  val CartoHybridLabels: OnlineTileSourceBase =
    XYTileSource(
      "CartoLightLabels",
      0,
      19,
      256,
      ".png",
      arrayOf(
        "https://a.basemaps.cartocdn.com/light_only_labels/",
        "https://b.basemaps.cartocdn.com/light_only_labels/",
      ),
    )
}

@Composable
fun OsmMapCanvas(
  route: RouteData,
  simulationState: SimulationState,
  mapType: MapType,
  interactionMode: MapInteractionMode,
  accentColor: Color,
  cameraCommands: SharedFlow<MapCameraCommand>,
  onMapAddPoint: (Double, Double) -> Unit,
  onMarkerTap: (RoutePoint) -> Unit,
  modifier: Modifier = Modifier,
) {
  val context = LocalContext.current
  val lifecycleOwner = LocalLifecycleOwner.current

  val currentOnAddPoint by rememberUpdatedState(onMapAddPoint)
  val currentOnMarkerTap by rememberUpdatedState(onMarkerTap)
  val currentInteractionMode by rememberUpdatedState(interactionMode)

  val mapView = remember {
    MapView(context).apply {
      setMultiTouchControls(true)
      zoomController.setVisibility(CustomZoomButtonsController.Visibility.NEVER)
      controller.setZoom(13.5)
      controller.setCenter(GeoPoint(35.6892, 51.3890))
      minZoomLevel = 3.0
      maxZoomLevel = 20.0
    }
  }

  DisposableEffect(lifecycleOwner, mapView) {
    val observer = LifecycleEventObserver { _, event ->
      when (event) {
        Lifecycle.Event.ON_RESUME -> mapView.onResume()
        Lifecycle.Event.ON_PAUSE -> mapView.onPause()
        else -> Unit
      }
    }
    lifecycleOwner.lifecycle.addObserver(observer)
    onDispose {
      lifecycleOwner.lifecycle.removeObserver(observer)
      mapView.onDetach()
    }
  }

  LaunchedEffect(cameraCommands) {
    cameraCommands.collect { cmd ->
      when (cmd) {
        is MapCameraCommand.CenterOn -> {
          val target = GeoPoint(cmd.lat, cmd.lng)
          if (cmd.zoom != null) {
            mapView.controller.animateTo(target, cmd.zoom, 550L)
          } else {
            mapView.controller.animateTo(target)
          }
        }
        is MapCameraCommand.FitBounds -> {
          if (cmd.points.size == 1) {
            mapView.controller.animateTo(
              GeoPoint(cmd.points.first().latitude, cmd.points.first().longitude),
              15.5,
              550L,
            )
          } else if (cmd.points.size >= 2) {
            val box = BoundingBox.fromGeoPoints(cmd.points.map { GeoPoint(it.latitude, it.longitude) })
            mapView.post {
              runCatching { mapView.zoomToBoundingBox(box, true, 120) }
            }
          }
        }
      }
    }
  }

  val pinCache = remember { mutableMapOf<String, BitmapDrawable>() }
  val cursorDrawable = remember(accentColor) { createGhostCursorDrawable(context, accentColor.toArgb()) }

  AndroidView(
    modifier = modifier.testTag("osm_map_view"),
    factory = { mapView },
    update = { view ->
      // 1. Apply map tile source
      val desiredSource =
        when (mapType) {
          MapType.NORMAL -> TileSourceFactory.MAPNIK
          MapType.SATELLITE,
          MapType.HYBRID -> OsmTileSources.EsriSatellite
        }
      if (view.tileProvider.tileSource.name() != desiredSource.name()) {
        view.setTileSource(desiredSource)
      }

      // 2. Rebuild overlays cleanly
      view.overlays.clear()

      if (mapType == MapType.HYBRID) {
        val labelProvider = MapTileProviderBasic(context, OsmTileSources.CartoHybridLabels)
        val labelsOverlay = TilesOverlay(labelProvider, context).apply {
          loadingBackgroundColor = AndroidColor.TRANSPARENT
        }
        view.overlays.add(labelsOverlay)
      }

      // Map touch events receiver
      val eventsOverlay =
        MapEventsOverlay(
          object : MapEventsReceiver {
            override fun singleTapConfirmedHelper(p: GeoPoint?): Boolean {
              if (p != null && currentInteractionMode == MapInteractionMode.ADD_POINT) {
                currentOnAddPoint(p.latitude, p.longitude)
                return true
              }
              return false
            }

            override fun longPressHelper(p: GeoPoint?): Boolean {
              if (p != null) {
                currentOnAddPoint(p.latitude, p.longitude)
                return true
              }
              return false
            }
          }
        )
      view.overlays.add(eventsOverlay)

      // Route polyline (outer halo + crisp inner accent path)
      val pathCoords: List<LatLngPoint> =
        if (route.roadPathCoordinates.isNotEmpty()) route.roadPathCoordinates
        else route.points.map { it.toLatLng() }

      if (pathCoords.size >= 2) {
        val geoPoints = pathCoords.map { GeoPoint(it.latitude, it.longitude) }
        val halo =
          Polyline().apply {
            setPoints(geoPoints)
            outlinePaint.color = AndroidColor.argb(110, 8, 16, 28)
            outlinePaint.strokeWidth = 15f
            outlinePaint.strokeCap = Paint.Cap.ROUND
            outlinePaint.strokeJoin = Paint.Join.ROUND
          }
        val mainLine =
          Polyline().apply {
            setPoints(geoPoints)
            outlinePaint.color = accentColor.toArgb()
            outlinePaint.strokeWidth = 8.5f
            outlinePaint.strokeCap = Paint.Cap.ROUND
            outlinePaint.strokeJoin = Paint.Join.ROUND
          }
        view.overlays.add(halo)
        view.overlays.add(mainLine)
      }

      // Waypoint markers (Start green, Waypoint orange, End red)
      route.points.forEachIndexed { idx, pt ->
        val pinColor =
          when (pt.type) {
            PointType.START -> PinStartGreen.toArgb()
            PointType.WAYPOINT -> PinWaypointOrange.toArgb()
            PointType.END -> PinEndRed.toArgb()
          }
        val key = "${pt.type.name}_${idx + 1}_${pt.dwellSeconds > 0}"
        val icon =
          pinCache.getOrPut(key) {
            createNumberedPinDrawable(context, idx + 1, pinColor, pt.dwellSeconds > 0)
          }

        val marker =
          Marker(view).apply {
            position = GeoPoint(pt.latitude, pt.longitude)
            setAnchor(Marker.ANCHOR_CENTER, Marker.ANCHOR_CENTER)
            this.icon = icon
            title = "#${idx + 1}"
            setOnMarkerClickListener { _, _ ->
              currentOnMarkerTap(pt)
              true
            }
          }
        view.overlays.add(marker)
      }

      // Live Ghost GPS Cursor Marker
      if (simulationState.isRunning || currentInteractionMode == MapInteractionMode.JOYSTICK) {
        val cursorMarker =
          Marker(view).apply {
            position = GeoPoint(simulationState.currentLat, simulationState.currentLng)
            setAnchor(Marker.ANCHOR_CENTER, Marker.ANCHOR_CENTER)
            icon = cursorDrawable
            rotation = -simulationState.currentBearing
            setInfoWindow(null)
          }
        view.overlays.add(cursorMarker)
      }

      view.invalidate()
    },
  )
}

private fun createNumberedPinDrawable(
  context: Context,
  number: Int,
  fillArgb: Int,
  hasDwell: Boolean,
): BitmapDrawable {
  val density = context.resources.displayMetrics.density
  val sizePx = (36f * density).toInt()
  val bitmap = Bitmap.createBitmap(sizePx, sizePx, Bitmap.Config.ARGB_8888)
  val canvas = Canvas(bitmap)
  val center = sizePx / 2f
  val radius = sizePx * 0.39f

  val shadowPaint =
    Paint(Paint.ANTI_ALIAS_FLAG).apply {
      color = AndroidColor.argb(95, 0, 0, 0)
      style = Paint.Style.FILL
    }
  canvas.drawCircle(center, center + 1.5f * density, radius + 1.5f * density, shadowPaint)

  val fillPaint =
    Paint(Paint.ANTI_ALIAS_FLAG).apply {
      color = fillArgb
      style = Paint.Style.FILL
    }
  canvas.drawCircle(center, center, radius, fillPaint)

  val borderPaint =
    Paint(Paint.ANTI_ALIAS_FLAG).apply {
      color = if (hasDwell) AndroidColor.YELLOW else AndroidColor.WHITE
      style = Paint.Style.STROKE
      strokeWidth = 2.4f * density
    }
  canvas.drawCircle(center, center, radius, borderPaint)

  val textPaint =
    Paint(Paint.ANTI_ALIAS_FLAG).apply {
      color = AndroidColor.WHITE
      textSize = 13f * density
      typeface = Typeface.create(Typeface.DEFAULT, Typeface.BOLD)
      textAlign = Paint.Align.CENTER
    }
  val textY = center - (textPaint.descent() + textPaint.ascent()) / 2f
  canvas.drawText(number.toString(), center, textY, textPaint)

  return BitmapDrawable(context.resources, bitmap)
}

private fun createGhostCursorDrawable(context: Context, accentArgb: Int): BitmapDrawable {
  val density = context.resources.displayMetrics.density
  val sizePx = (44f * density).toInt()
  val bitmap = Bitmap.createBitmap(sizePx, sizePx, Bitmap.Config.ARGB_8888)
  val canvas = Canvas(bitmap)
  val c = sizePx / 2f

  val haloPaint =
    Paint(Paint.ANTI_ALIAS_FLAG).apply {
      color =
        AndroidColor.argb(
          72,
          AndroidColor.red(accentArgb),
          AndroidColor.green(accentArgb),
          AndroidColor.blue(accentArgb),
        )
      style = Paint.Style.FILL
    }
  canvas.drawCircle(c, c, sizePx * 0.46f, haloPaint)

  val arrowPath =
    Path().apply {
      moveTo(c, c - 13f * density)
      lineTo(c + 10f * density, c + 11f * density)
      lineTo(c, c + 5f * density)
      lineTo(c - 10f * density, c + 11f * density)
      close()
    }

  val arrowPaint =
    Paint(Paint.ANTI_ALIAS_FLAG).apply {
      color = accentArgb
      style = Paint.Style.FILL
    }
  canvas.drawPath(arrowPath, arrowPaint)

  val strokePaint =
    Paint(Paint.ANTI_ALIAS_FLAG).apply {
      color = AndroidColor.WHITE
      style = Paint.Style.STROKE
      strokeWidth = 2f * density
      strokeJoin = Paint.Join.ROUND
    }
  canvas.drawPath(arrowPath, strokePaint)

  return BitmapDrawable(context.resources, bitmap)
}

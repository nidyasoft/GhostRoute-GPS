package ir.yektap.epicghostgps.ui.screens

import android.content.Intent
import android.provider.Settings
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.DeveloperMode
import androidx.compose.material3.Button
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.minimumInteractiveComponentSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import ir.yektap.epicghostgps.R
import ir.yektap.epicghostgps.ui.theme.LocalGhostRouteStyle
import kotlinx.coroutines.launch

private data class GuidePageContent(
  val imageRes: Int,
  val title: String,
  val body: String,
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun OnboardingGuideScreen(
  onFinish: () -> Unit,
  onNavigateBack: () -> Unit,
) {
  val context = LocalContext.current
  val scope = rememberCoroutineScope()
  val style = LocalGhostRouteStyle.current
  val strings = style.strings

  val pages =
    listOf(
      GuidePageContent(
        imageRes = R.drawable.img_guide_dev_options,
        title = strings.guidePage1Title,
        body = strings.guidePage1Body,
      ),
      GuidePageContent(
        imageRes = R.drawable.img_guide_mock_app,
        title = strings.guidePage2Title,
        body = strings.guidePage2Body,
      ),
      GuidePageContent(
        imageRes = R.drawable.img_guide_route_sim,
        title = strings.guidePage3Title,
        body = strings.guidePage3Body,
      ),
    )

  val pagerState = rememberPagerState(pageCount = { pages.size })

  Scaffold(
    topBar = {
      TopAppBar(
        title = { Text(strings.guideHeaderTitle) },
        navigationIcon = {
          IconButton(
            onClick = onNavigateBack,
            modifier = Modifier.minimumInteractiveComponentSize().testTag("guide_back_button"),
          ) {
            Icon(
              imageVector = Icons.AutoMirrored.Filled.ArrowBack,
              contentDescription = strings.back,
            )
          }
        },
        actions = {
          TextButton(
            onClick = onFinish,
            modifier = Modifier.minimumInteractiveComponentSize().testTag("guide_skip_button"),
          ) {
            Text(strings.skip)
          }
        },
      )
    },
    bottomBar = {
      Surface(
        color = MaterialTheme.colorScheme.surface,
        tonalElevation = 4.dp,
      ) {
        Column(
          modifier = Modifier.fillMaxWidth().navigationBarsPadding().padding(16.dp),
          verticalArrangement = Arrangement.spacedBy(10.dp),
          horizontalAlignment = Alignment.CenterHorizontally,
        ) {
          Row(
            horizontalArrangement = Arrangement.spacedBy(8.dp),
            verticalAlignment = Alignment.CenterVertically,
          ) {
            repeat(pages.size) { index ->
              val selected = pagerState.currentPage == index
              Box(
                modifier =
                  Modifier.size(if (selected) 10.dp else 7.dp)
                    .clip(CircleShape)
                    .background(
                      if (selected) MaterialTheme.colorScheme.primary
                      else MaterialTheme.colorScheme.outline.copy(alpha = 0.5f)
                    )
              )
            }
          }

          Row(
            modifier = Modifier.fillMaxWidth().widthIn(max = 600.dp),
            horizontalArrangement = Arrangement.spacedBy(10.dp),
          ) {
            OutlinedButton(
              onClick = {
                val devIntent = Intent(Settings.ACTION_APPLICATION_DEVELOPMENT_SETTINGS)
                val fallback = Intent(Settings.ACTION_SETTINGS)
                runCatching { context.startActivity(devIntent) }
                  .onFailure { runCatching { context.startActivity(fallback) } }
              },
              shape = RoundedCornerShape(style.cardCornerRadius),
              modifier =
                Modifier.weight(1f)
                  .minimumInteractiveComponentSize()
                  .testTag("guide_open_dev_options_button"),
            ) {
              Icon(
                imageVector = Icons.Filled.DeveloperMode,
                contentDescription = null,
                modifier = Modifier.size(18.dp),
              )
              Text("  ${strings.guideOpenDevSettings}", maxLines = 1)
            }

            Button(
              onClick = {
                if (pagerState.currentPage < pages.lastIndex) {
                  scope.launch { pagerState.animateScrollToPage(pagerState.currentPage + 1) }
                } else {
                  onFinish()
                }
              },
              shape = RoundedCornerShape(style.cardCornerRadius),
              modifier =
                Modifier.weight(1f)
                  .minimumInteractiveComponentSize()
                  .testTag("guide_primary_next_button"),
            ) {
              Text(
                text =
                  if (pagerState.currentPage < pages.lastIndex) strings.next
                  else strings.guideFinishButton,
                fontWeight = FontWeight.Bold,
                maxLines = 1,
              )
            }
          }
        }
      }
    },
  ) { innerPadding ->
    Box(
      modifier = Modifier.fillMaxSize().padding(innerPadding),
      contentAlignment = Alignment.Center,
    ) {
      HorizontalPager(
        state = pagerState,
        modifier = Modifier.fillMaxSize().widthIn(max = 640.dp).testTag("guide_pager"),
      ) { pageIdx ->
        val page = pages[pageIdx]
        Column(
          modifier =
            Modifier.fillMaxSize()
              .verticalScroll(rememberScrollState())
              .padding(horizontal = 20.dp, vertical = 14.dp),
          horizontalAlignment = Alignment.CenterHorizontally,
          verticalArrangement = Arrangement.spacedBy(16.dp),
        ) {
          Surface(
            modifier = Modifier.fillMaxWidth().aspectRatio(16f / 10f),
            shape = RoundedCornerShape(style.cardCornerRadius),
            tonalElevation = 4.dp,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.4f)),
          ) {
            Image(
              painter = painterResource(id = page.imageRes),
              contentDescription = page.title,
              contentScale = ContentScale.Crop,
              modifier = Modifier.fillMaxSize(),
            )
          }

          Surface(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(style.cardCornerRadius),
            color = MaterialTheme.colorScheme.surface,
            tonalElevation = 2.dp,
            border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.35f)),
          ) {
            Column(
              modifier = Modifier.padding(18.dp),
              verticalArrangement = Arrangement.spacedBy(8.dp),
            ) {
              Text(
                text = page.title,
                style = MaterialTheme.typography.titleLarge,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.primary,
              )
              Text(
                text = page.body,
                style = MaterialTheme.typography.bodyLarge,
                color = MaterialTheme.colorScheme.onSurface,
                textAlign = TextAlign.Start,
              )
            }
          }
          Spacer(modifier = Modifier.height(12.dp))
        }
      }
    }
  }
}

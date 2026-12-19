<?php
/**
 * Admin Studio Views (8-Tab RTL Bento UI) for EMSLM AppHub.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Admin_Views {

    public static function render_page() {
        global $wpdb;
        $t_apps = EMSLM_AppHub_DB::table( 'apps' );
        $apps   = $wpdb->get_results( "SELECT * FROM {$t_apps} ORDER BY id ASC", ARRAY_A );
        $apps   = is_array( $apps ) ? $apps : array();

        $app_id = (int) ( $_GET['app_id'] ?? ( $apps[0]['id'] ?? 0 ) );
        $cur_app = null;
        foreach ( $apps as $a ) {
            if ( (int) $a['id'] === $app_id ) {
                $cur_app = $a;
                break;
            }
        }
        if ( ! $cur_app && ! empty( $apps ) ) {
            $cur_app = $apps[0];
            $app_id  = (int) $cur_app['id'];
        }

        $tab    = sanitize_key( (string) ( $_GET['tab'] ?? 'overview' ) );
        $tabs   = array(
            'overview'       => 'داشبورد و سلامت AIOS',
            'manifest'       => 'تحلیلگر مانیفست و .env',
            'apps_keys'      => 'اپ‌ها، کلیدها و کافه‌بازار',
            'plans_wc'       => 'پلن‌ها و ووکامرس',
            'licenses'       => 'لایسنس‌ها و اکسل',
            'devices_stores' => 'دستگاه‌ها، HWM و رسید استور',
            'releases_crl'   => 'آپدیت APK و لیست ابطال (CRL)',
            'backup_migrate' => 'بکاپ رمزنگاری و مهاجرت ELM',
        );
        if ( ! isset( $tabs[ $tab ] ) ) {
            $tab = 'overview';
        }

        $notice = get_transient( 'emslm_apphub_notice_' . get_current_user_id() );
        if ( $notice ) {
            delete_transient( 'emslm_apphub_notice_' . get_current_user_id() );
        }

        $active_key = $app_id > 0 ? EMSLM_AppHub_Crypto::get_active_key( $app_id ) : null;
        ?>
        <div class="emslm-studio apphub-studio">
            <div class="emslm-hero">
                <div class="emslm-hero-brand">
                    <div class="emslm-hero-logo">A</div>
                    <div>
                        <div class="emslm-hero-eyebrow">EMSLM ISOLATED APPHUB ENGINE · ZERO-INTERFERENCE</div>
                        <h1>هاب یکپارچه لایسنس و توزیع اپلیکیشن‌ها (AppHub)</h1>
                        <div class="emslm-hero-sub">
                            <?php echo $cur_app ? esc_html( $cur_app['app_name'] . ' (' . $cur_app['app_slug'] . ') — ' . $cur_app['default_channel'] ) : 'بدون اپ انتخاب‌شده'; ?>
                        </div>
                    </div>
                </div>
                <div class="emslm-hero-badges">
                    <span class="emslm-hbadge is-ok"><span class="emslm-dot"></span> جداول ایزوله wp_emslm_apphub_*</span>
                    <span class="emslm-hbadge <?php echo EMSLM_AppHub_Crypto::has_sodium() ? 'is-ok' : 'is-err'; ?>">
                        <span class="emslm-dot"></span> Ed25519 Sodium: <?php echo EMSLM_AppHub_Crypto::has_sodium() ? 'فعال' : 'غیرفعال'; ?>
                    </span>
                    <span class="emslm-hbadge is-ok"><span class="emslm-dot"></span> همزیستی ۱۰۰٪ با Epic Managing System</span>
                </div>
            </div>

            <div class="apphub-switcher">
                <span class="apphub-sw-label">انتخاب سریع اپلیکیشن:</span>
                <?php foreach ( $apps as $a ) :
                    $u = add_query_arg( array( 'page' => EMSLM_AppHub_Admin::PAGE_SLUG, 'tab' => $tab, 'app_id' => (int) $a['id'] ), admin_url( 'admin.php' ) );
                    ?>
                    <a class="apphub-sw-pill <?php echo (int) $a['id'] === $app_id ? 'is-active' : ''; ?>" href="<?php echo esc_url( $u ); ?>">
                        <?php echo esc_html( $a['app_name'] ); ?> <code><?php echo esc_html( $a['app_slug'] ); ?></code>
                    </a>
                <?php endforeach; ?>
                <a class="apphub-sw-add" href="<?php echo esc_url( add_query_arg( array( 'page' => EMSLM_AppHub_Admin::PAGE_SLUG, 'tab' => 'manifest' ), admin_url( 'admin.php' ) ) ); ?>">+ ثبت اپ با مانیفست / .env</a>
            </div>

            <nav class="emslm-nav">
                <?php foreach ( $tabs as $k => $lbl ) :
                    $u = add_query_arg( array( 'page' => EMSLM_AppHub_Admin::PAGE_SLUG, 'tab' => $k, 'app_id' => $app_id ), admin_url( 'admin.php' ) );
                    ?>
                    <a class="apphub-tab <?php echo $tab === $k ? 'is-active' : ''; ?>" href="<?php echo esc_url( $u ); ?>"><?php echo esc_html( $lbl ); ?></a>
                <?php endforeach; ?>
            </nav>

            <?php if ( is_array( $notice ) ) : ?>
                <div class="apphub-notice is-<?php echo esc_attr( $notice['type'] ); ?>"><?php echo esc_html( $notice['msg'] ); ?></div>
            <?php endif; ?>

            <div class="apphub-body">
                <?php
                switch ( $tab ) {
                    case 'manifest':
                        self::tab_manifest( $cur_app, $active_key );
                        break;
                    case 'apps_keys':
                        self::tab_apps_keys( $cur_app, $active_key );
                        break;
                    case 'plans_wc':
                        self::tab_plans_wc( $cur_app );
                        break;
                    case 'licenses':
                        self::tab_licenses( $cur_app );
                        break;
                    case 'devices_stores':
                        self::tab_devices_stores( $cur_app );
                        break;
                    case 'releases_crl':
                        self::tab_releases_crl( $cur_app );
                        break;
                    case 'backup_migrate':
                        self::tab_backup_migrate( $cur_app );
                        break;
                    default:
                        self::tab_overview( $cur_app, $active_key );
                        break;
                }
                ?>
            </div>
        </div>
        <?php
    }

    private static function nonce_field( $action ) {
        echo '<input type="hidden" name="apphub_action" value="' . esc_attr( $action ) . '">';
        wp_nonce_field( 'apphub_act_' . $action, 'apphub_nonce' );
    }

    private static function tab_overview( $app, $active_key ) {
        global $wpdb;
        $aid   = $app ? (int) $app['id'] : 0;
        $t_lic = EMSLM_AppHub_DB::table( 'app_licenses' );
        $t_dev = EMSLM_AppHub_DB::table( 'app_devices' );
        $t_rec = EMSLM_AppHub_DB::table( 'app_store_receipts' );
        $t_log = EMSLM_AppHub_DB::table( 'app_activations_log' );

        $cnt_active = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_lic} WHERE app_id = %d AND status = 'active'", $aid ) );
        $cnt_devs   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_dev} WHERE app_id = %d AND status = 'active'", $aid ) );
        $cnt_rec    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_rec} WHERE app_id = %d", $aid ) );
        $cnt_alerts = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_log} WHERE app_id = %d AND event_type IN ('clock_tamper','hw_mismatch','replay_blocked','rate_limited')", $aid ) );

        $site = home_url( '/' );
        ?>
        <div class="apphub-kpi-grid">
            <div class="apphub-card"><div class="apphub-k-lbl">لایسنس‌های فعال این اپ</div><div class="apphub-k-val"><?php echo number_format( $cnt_active ); ?></div></div>
            <div class="apphub-card"><div class="apphub-k-lbl">دستگاه‌های متصل</div><div class="apphub-k-val"><?php echo number_format( $cnt_devs ); ?></div></div>
            <div class="apphub-card"><div class="apphub-k-lbl">رسیدهای تاییدشده استور</div><div class="apphub-k-val"><?php echo number_format( $cnt_rec ); ?></div></div>
            <div class="apphub-card"><div class="apphub-k-lbl">هشدارهای امنیتی / تقلب ساعت</div><div class="apphub-k-val" style="color:var(--emslm-rose);"><?php echo number_format( $cnt_alerts ); ?></div></div>
        </div>

        <div class="apphub-two-col">
            <div class="apphub-card">
                <h3>نقاط اتصال REST و مسیر Bypass ضدفایروال AIOS</h3>
                <table class="widefat striped">
                    <tbody>
                        <tr><th>مسیر اختصاصی اصلی</th><td><code dir="ltr"><?php echo esc_html( trailingslashit( $site ) . 'wp-json/elm-app/v1/' ); ?></code></td></tr>
                        <tr><th>مسیر آلیاس سازمانی</th><td><code dir="ltr"><?php echo esc_html( trailingslashit( $site ) . 'wp-json/emslm-apps/v1/' ); ?></code></td></tr>
                        <tr><th>مسیر سازگار ELM (غیرتداخلی)</th><td><code dir="ltr"><?php echo esc_html( trailingslashit( $site ) . 'wp-json/elm/v1/activate' ); ?></code></td></tr>
                        <tr><th>دورزدن کامل /wp-json/ (AIOS)</th><td><code dir="ltr"><?php echo esc_html( add_query_arg( 'elm_app_api', 'health', $site ) ); ?></code></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="apphub-card">
                <h3>وضعیت کلید Ed25519 و خروجی سریع توسعه‌دهنده</h3>
                <?php if ( $app ) : ?>
                    <p>
                        کلید عمومی فعال: <code dir="ltr"><?php echo esc_html( $active_key['public_key_hex'] ?? 'تنظیم‌نشده' ); ?></code><br>
                        کلید خصوصی برای امضای توکن: <strong><?php echo ! empty( $active_key['private_key_enc'] ) ? 'ثبت‌شده و امن (AES-256-GCM)' : 'فقط کلید عمومی (برای صدور توکن، کلید خصوصی را ثبت یا تولید کنید)'; ?></strong>
                    </p>
                    <a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'apphub_dl' => 'env_file', 'app_id' => $aid ), admin_url( 'admin.php' ) ), 'apphub_dl_env_file' ) ); ?>">دانلود فایل .env آماده</a>
                    <a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => EMSLM_AppHub_Admin::PAGE_SLUG, 'tab' => 'manifest', 'app_id' => $aid ), admin_url( 'admin.php' ) ) ); ?>">دریافت کد Kotlin</a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private static function tab_manifest( $app, $active_key ) {
        $parsed       = get_transient( 'emslm_apphub_parsed_' . get_current_user_id() );
        $sample       = EMSLM_AppHub_Manifest::get_ghostroute_env_sample();
        $music_sample = EMSLM_AppHub_Manifest::get_music_player_manifest_sample();
        ?>
        <div class="apphub-two-col">
            <div class="apphub-card">
                <h3>تحلیلگر هوشمند مانیفست / .env / Gradle / AndroidManifest</h3>
                <p>فایل را بکشید و رها کنید یا متن <code>.env</code> (هم‌شکل <code>GhostRoute-GPS</code>)، <code>elm-manifest.json</code> (هم‌شکل <code>Epic Music Player</code>) یا Gradle را جای‌گذاری کنید.</p>
                <form method="post" enctype="multipart/form-data">
                    <?php self::nonce_field( 'analyze_manifest' ); ?>
                    <input type="hidden" name="app_id" value="<?php echo $app ? (int) $app['id'] : 0; ?>">
                    <div style="margin-bottom:10px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <select name="manifest_format">
                            <option value="auto">تشخیص خودکار فرمت</option>
                            <option value="env">.env / .env.example</option>
                            <option value="json">elm-manifest.json / elm-app-manifest.json</option>
                            <option value="gradle">build.gradle(.kts)</option>
                            <option value="android_manifest">AndroidManifest.xml</option>
                        </select>
                        <input type="file" name="manifest_file" accept=".env,.example,.json,.gradle,.kts,.xml,.txt">
                        <button type="button" class="button" onclick="document.getElementById('apphub_manifest_raw').value=document.getElementById('apphub_ghost_sample').textContent;">پرکردن با نمونه Epic Ghost GPS</button>
                        <button type="button" class="button" onclick="document.getElementById('apphub_manifest_raw').value=document.getElementById('apphub_music_sample').textContent;">پرکردن با نمونه Epic Music Player (elm-manifest.json)</button>
                    </div>
                    <textarea id="apphub_manifest_raw" name="manifest_raw" rows="12" dir="ltr" style="width:100%;font-family:monospace;"><?php echo esc_textarea( is_array( $parsed ) ? ( $parsed['_raw'] ?? '' ) : $sample ); ?></textarea>
                    <pre id="apphub_ghost_sample" style="display:none;"><?php echo esc_html( $sample ); ?></pre>
                    <pre id="apphub_music_sample" style="display:none;"><?php echo esc_html( $music_sample ); ?></pre>
                    <p><button type="submit" class="button button-primary">تحلیل و استخراج خودکار مشخصات</button></p>
                </form>
            </div>

            <div class="apphub-card">
                <?php if ( is_array( $parsed ) ) : ?>
                    <h3>نتیجه تحلیل (فرمت: <?php echo esc_html( $parsed['detected_format'] ); ?>)</h3>
                    <?php foreach ( (array) $parsed['errors'] as $er ) : ?>
                        <div class="apphub-notice is-error"><?php echo esc_html( $er ); ?></div>
                    <?php endforeach; ?>
                    <?php foreach ( (array) $parsed['warnings'] as $wn ) : ?>
                        <div class="apphub-notice is-warn"><?php echo esc_html( $wn ); ?></div>
                    <?php endforeach; ?>
                    <form method="post">
                        <?php self::nonce_field( 'save_manifest_app' ); ?>
                        <input type="hidden" name="manifest_raw" value="<?php echo esc_attr( $parsed['_raw'] ?? '' ); ?>">
                        <table class="form-table">
                            <tr><th>نام اپلیکیشن</th><td><input type="text" name="app_name" value="<?php echo esc_attr( $parsed['app_name'] ); ?>" class="regular-text" required></td></tr>
                            <tr><th>اسلاگ (Product Slug)</th><td><input type="text" name="app_slug" value="<?php echo esc_attr( $parsed['app_slug'] ); ?>" dir="ltr" class="regular-text" required></td></tr>
                            <tr><th>Package Name</th><td><input type="text" name="package_name" value="<?php echo esc_attr( $parsed['package_name'] ); ?>" dir="ltr" class="regular-text"></td></tr>
                            <tr><th>کانال پیش‌فرض</th><td><input type="text" name="default_channel" value="<?php echo esc_attr( $parsed['default_channel'] ); ?>" dir="ltr" class="regular-text"></td></tr>
                            <tr><th>آدرس پایه API</th><td><input type="url" name="api_base_url" value="<?php echo esc_attr( $parsed['api_base_url'] ?: home_url() ); ?>" dir="ltr" class="regular-text"></td></tr>
                            <tr><th>کلید عمومی Ed25519</th><td><input type="text" name="ed25519_pub" value="<?php echo esc_attr( $parsed['ed25519_pub_hex'] ?: $parsed['ed25519_pub_raw'] ); ?>" dir="ltr" class="regular-text"></td></tr>
                            <tr><th>کلید عمومی RSA بازار</th><td><textarea name="bazaar_rsa_pub" rows="2" dir="ltr" style="width:100%;"><?php echo esc_textarea( $parsed['bazaar_rsa_pub'] ); ?></textarea></td></tr>
                            <tr><th>سیاست کلید امضا</th><td>
                                <select name="key_mode">
                                    <option value="keep_or_generate">حفظ کلید عمومی استخراج‌شده</option>
                                    <option value="generate_new">تولید جفت‌کلید جدید Ed25519</option>
                                </select>
                                <br><input type="text" name="ed25519_priv" placeholder="(اختیاری) کلید خصوصی یا Seed ۶۴ کاراکتری Hex" dir="ltr" class="regular-text" style="margin-top:6px;">
                            </td></tr>
                        </table>
                        <p><button type="submit" class="button button-primary">ثبت نهایی اپ و پلن‌های استخراج‌شده</button></p>
                    </form>
                <?php elseif ( $app ) : ?>
                    <h3>خروجی آماده کد Kotlin و فایل .env برای <?php echo esc_html( $app['app_name'] ); ?></h3>
                    <label><strong>خروجی .env (کانال DIRECT_WEBSITE):</strong></label>
                    <textarea readonly rows="7" dir="ltr" style="width:100%;font-family:monospace;"><?php echo esc_textarea( EMSLM_AppHub_Manifest::generate_env_output( $app, $active_key, 'DIRECT_WEBSITE' ) ); ?></textarea>
                    <label style="display:block;margin-top:12px;"><strong>خروجی .env (کانال CAFE_BAZAAR):</strong></label>
                    <textarea readonly rows="7" dir="ltr" style="width:100%;font-family:monospace;"><?php echo esc_textarea( EMSLM_AppHub_Manifest::generate_env_output( $app, $active_key, 'CAFE_BAZAAR' ) ); ?></textarea>
                    <label style="display:block;margin-top:12px;"><strong>کلاس پیکربندی Kotlin:</strong></label>
                    <textarea readonly rows="10" dir="ltr" style="width:100%;font-family:monospace;"><?php echo esc_textarea( EMSLM_AppHub_Manifest::generate_kotlin_snippet( $app, $active_key ) ); ?></textarea>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private static function tab_apps_keys( $app, $active_key ) {
        $ch  = $app ? ( json_decode( (string) $app['channels_config_json'], true ) ?: array() ) : array();
        $sec = $app ? ( json_decode( (string) $app['security_config_json'], true ) ?: array() ) : array();
        $keys = $app ? EMSLM_AppHub_Crypto::get_all_public_keys( (int) $app['id'] ) : array();
        ?>
        <div class="apphub-two-col">
            <div class="apphub-card">
                <h3>تعریف / ویرایش دستی اپلیکیشن، کانال‌ها و API کافه‌بازار</h3>
                <form method="post">
                    <?php self::nonce_field( 'save_app_manual' ); ?>
                    <input type="hidden" name="app_id" value="<?php echo $app ? (int) $app['id'] : 0; ?>">
                    <table class="form-table">
                        <tr><th>نام اپلیکیشن</th><td><input type="text" name="app_name" value="<?php echo esc_attr( $app['app_name'] ?? '' ); ?>" class="regular-text" required></td></tr>
                        <tr><th>اسلاگ اپ</th><td><input type="text" name="app_slug" value="<?php echo esc_attr( $app['app_slug'] ?? '' ); ?>" dir="ltr" class="regular-text" required></td></tr>
                        <tr><th>Package Name</th><td><input type="text" name="package_name" value="<?php echo esc_attr( $app['package_name'] ?? '' ); ?>" dir="ltr" class="regular-text"></td></tr>
                        <tr><th>وضعیت اپلیکیشن</th><td>
                            <select name="status">
                                <option value="active" <?php selected( $app['status'] ?? 'active', 'active' ); ?>>فعال (Active)</option>
                                <option value="inactive" <?php selected( $app['status'] ?? 'active', 'inactive' ); ?>>غیرفعال (Inactive)</option>
                            </select>
                        </td></tr>
                        <tr><th>توضیحات اپلیکیشن</th><td><textarea name="description" rows="2" style="width:100%;"><?php echo esc_textarea( $app['description'] ?? '' ); ?></textarea></td></tr>
                        <tr><th>کانال پیش‌فرض</th><td>
                            <select name="default_channel">
                                <?php foreach ( array( 'DIRECT_WEBSITE', 'CAFE_BAZAAR', 'MYKET', 'GOOGLE_PLAY', 'ENTERPRISE_B2B' ) as $opt ) : ?>
                                    <option value="<?php echo esc_attr( $opt ); ?>" <?php selected( $app['default_channel'] ?? 'DIRECT_WEBSITE', $opt ); ?>><?php echo esc_html( $opt ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td></tr>
                        <tr><th>آدرس API</th><td><input type="url" name="api_base_url" value="<?php echo esc_attr( $app['api_base_url'] ?? home_url() ); ?>" dir="ltr" class="regular-text"></td></tr>
                        <tr><th>پیشوند توکن</th><td><input type="text" name="token_prefix" value="<?php echo esc_attr( $app['token_prefix'] ?? 'ELM-V1' ); ?>" dir="ltr" class="regular-text"></td></tr>
                        <tr><th>کانال‌های فعال</th><td>
                            <label><input type="checkbox" name="ch_direct" value="1" <?php checked( ! empty( $ch['DIRECT_WEBSITE']['enabled'] ) ); ?>> DIRECT_WEBSITE</label><br>
                            <label><input type="checkbox" name="ch_bazaar" value="1" <?php checked( ! empty( $ch['CAFE_BAZAAR']['enabled'] ) ); ?>> CAFE_BAZAAR</label><br>
                            <label><input type="checkbox" name="ch_myket" value="1" <?php checked( ! empty( $ch['MYKET']['enabled'] ) ); ?>> MYKET</label><br>
                            <label><input type="checkbox" name="ch_gplay" value="1" <?php checked( ! empty( $ch['GOOGLE_PLAY']['enabled'] ) ); ?>> GOOGLE_PLAY</label><br>
                            <label><input type="checkbox" name="ch_b2b" value="1" <?php checked( ! empty( $ch['ENTERPRISE_B2B']['enabled'] ) ); ?>> ENTERPRISE_B2B</label>
                        </td></tr>
                        <tr><th>BAZAAR_RSA_PUBLIC_KEY</th><td><textarea name="bazaar_rsa_pub" rows="3" dir="ltr" style="width:100%;"><?php echo esc_textarea( $ch['CAFE_BAZAAR']['rsa_public_key'] ?? '' ); ?></textarea></td></tr>
                        <tr><th>API توسعه‌دهندگان بازار</th><td>
                            <input type="text" name="bazaar_client_id" placeholder="Client ID" value="<?php echo esc_attr( $ch['CAFE_BAZAAR']['api_client_id'] ?? '' ); ?>" dir="ltr" class="regular-text"><br>
                            <input type="password" name="bazaar_client_secret" placeholder="Client Secret (در صورت تغییر وارد کنید)" dir="ltr" class="regular-text" style="margin-top:4px;"><br>
                            <input type="password" name="bazaar_refresh_token" placeholder="Refresh Token (در صورت تغییر وارد کنید)" dir="ltr" class="regular-text" style="margin-top:4px;"><br>
                            <label><input type="checkbox" name="bazaar_require_api" value="1" <?php checked( ! empty( $ch['CAFE_BAZAAR']['require_server_api'] ) ); ?>> الزام تایید آنلاین API کافه‌بازار</label>
                        </td></tr>
                        <tr><th>امنیت API و HWM</th><td>
                            Rate Limit/دقیقه: <input type="number" name="rate_limit_per_min" value="<?php echo (int) ( $sec['rate_limit_per_min'] ?? 60 ); ?>" style="width:70px;">
                            پنجره Replay (ثانیه): <input type="number" name="enforce_replay_window" value="<?php echo (int) ( $sec['enforce_replay_window'] ?? 300 ); ?>" style="width:70px;">
                            تحمل HWM (ثانیه): <input type="number" name="hwm_tolerance_seconds" value="<?php echo (int) ( $sec['hwm_tolerance_seconds'] ?? 120 ); ?>" style="width:70px;"><br>
                            <label><input type="checkbox" name="require_signed_response" value="1" <?php checked( $sec['require_signed_response'] ?? true ); ?>> امضای Ed25519 پاسخ‌های API</label>
                        </td></tr>
                        <tr><th>سورس خام مانیفست / .env</th><td><textarea name="manifest_raw" rows="4" dir="ltr" style="width:100%;font-family:monospace;font-size:11.5px;"><?php echo esc_textarea( $app['manifest_raw'] ?? '' ); ?></textarea></td></tr>
                    </table>
                    <p><button type="submit" class="button button-primary">ذخیره کامل مشخصات اپلیکیشن و مانیفست</button></p>
                </form>
            </div>

            <div class="apphub-card">
                <h3>مدیریت جفت‌کلید ایزوله Ed25519 (ایمپورت و تولید خودکار)</h3>
                <?php if ( $app ) : ?>
                    <form method="post" style="margin-bottom:16px;">
                        <?php self::nonce_field( 'key_action' ); ?>
                        <input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>">
                        <input type="hidden" name="kmode" value="generate">
                        <button type="submit" class="button button-primary">تولید جفت‌کلید جدید Ed25519 (و چرخش نسخه)</button>
                    </form>
                    <form method="post" style="margin-bottom:18px;padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
                        <?php self::nonce_field( 'key_action' ); ?>
                        <input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>">
                        <input type="hidden" name="kmode" value="import_secret">
                        <label><strong>ایمپورت کلید خصوصی یا Seed موجود:</strong></label>
                        <input type="text" name="secret_input" placeholder="64-hex seed یا 128-hex SK یا Base64 64-byte" dir="ltr" style="width:100%;margin:8px 0;">
                        <button type="submit" class="button">ایمپورت و اشتقاق کلید عمومی</button>
                    </form>
                    <h4>تاریخچه کلیدهای این اپ</h4>
                    <table class="widefat striped">
                        <thead><tr><th>نسخه</th><th>کلید عمومی (Hex)</th><th>کلید خصوصی</th><th>وضعیت</th></tr></thead>
                        <tbody>
                        <?php foreach ( $keys as $k ) : ?>
                            <tr>
                                <td>v<?php echo (int) $k['key_version']; ?></td>
                                <td><code dir="ltr" style="font-size:11px;"><?php echo esc_html( $k['public_key_hex'] ); ?></code></td>
                                <td><?php echo ! empty( $k['has_private'] ) ? 'ثبت‌شده ✓' : 'ندارد'; ?></td>
                                <td><?php echo (int) $k['is_active'] === 1 ? '<strong>فعال</strong>' : 'چرخیده'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private static function tab_plans_wc( $app ) {
        global $wpdb;
        $t_plans     = EMSLM_AppHub_DB::table( 'app_plans' );
        $plans       = $app ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_plans} WHERE app_id = %d ORDER BY sort_order ASC, id ASC", (int) $app['id'] ), ARRAY_A ) : array();
        $export_pkg  = EMSLM_AppHub_Product_Package::export_package( $app ? (int) $app['id'] : 0 );
        $sample_json = wp_json_encode( $export_pkg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        $wc_pid      = 0;
        foreach ( (array) $plans as $pl ) {
            if ( (int) $pl['wc_product_id'] > 0 ) {
                $wc_pid = (int) $pl['wc_product_id'];
                if ( (int) $pl['wc_variation_id'] > 0 ) {
                    break;
                }
            }
        }
        $edit_plan_id = (int) ( $_GET['edit_plan_id'] ?? 0 );
        $edit_plan    = null;
        if ( $edit_plan_id > 0 && $app ) {
            foreach ( (array) $plans as $pl ) {
                if ( (int) $pl['id'] === $edit_plan_id ) {
                    $edit_plan = $pl;
                    break;
                }
            }
        }
        $ep_flags    = $edit_plan ? ( json_decode( (string) $edit_plan['feature_flags_json'], true ) ?: array() ) : array();
        $ep_skus     = $edit_plan ? ( json_decode( (string) $edit_plan['store_skus_json'], true ) ?: array() ) : array();
        $ep_flags_csv = implode( ', ', array_keys( array_filter( (array) $ep_flags ) ) );

        $dl_pkg_url = wp_nonce_url( add_query_arg( array( 'apphub_dl' => 'package_json', 'app_id' => $app ? (int) $app['id'] : 0 ), admin_url( 'admin.php' ) ), 'apphub_dl_package_json' );
        $wc_products     = EMSLM_AppHub_WC::list_existing_wc_variable_products();
        $selected_wc_pid = isset( $_GET['link_wc_pid'] ) ? (int) $_GET['link_wc_pid'] : $wc_pid;
        if ( $selected_wc_pid <= 0 && ! empty( $wc_products ) ) {
            $selected_wc_pid = (int) $wc_products[0]['id'];
        }
        $wc_vars = $selected_wc_pid > 0 ? EMSLM_AppHub_WC::get_wc_product_variations_detail( $selected_wc_pid ) : array();
        ?>
        <div class="apphub-card" style="margin-bottom:16px;border-top:3px solid #F97316;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
                <div>
                    <h3>استودیوی بسته JSON یکپارچه محصول متغیر (`apphub_app`) و ویترین</h3>
                    <p style="margin:0;color:#475569;">یک فایل JSON واحد (شامل مشخصات اپ، فیلدهای تخصصی رایگان/پرو، پلن‌ها، متغیرها، کلیدها، اینفوگرافیک‌ها، سوالات متداول و سئو) وارد کنید تا محصول اختصاصی و قابل ویرایش در المنتور پرو ساخته شود.</p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a class="button" href="<?php echo esc_url( $dl_pkg_url ); ?>">دانلود خروجی JSON فعلی</a>
                    <?php if ( $wc_pid > 0 ) : ?>
                        <a class="button" href="<?php echo esc_url( get_edit_post_link( $wc_pid ) ); ?>" target="_blank">ویرایش در ووکامرس (#<?php echo (int) $wc_pid; ?>)</a>
                        <a class="button" href="<?php echo esc_url( admin_url( 'post.php?post=' . $wc_pid . '&action=elementor' ) ); ?>" target="_blank">ویرایش در المنتور پرو</a>
                        <a class="button button-primary" href="<?php echo esc_url( get_permalink( $wc_pid ) ); ?>" target="_blank">مشاهده صفحه ویترین محصول</a>
                    <?php endif; ?>
                </div>
            </div>
            <form method="post" enctype="multipart/form-data">
                <?php self::nonce_field( 'import_product_package' ); ?>
                <input type="hidden" name="app_id" value="<?php echo $app ? (int) $app['id'] : 0; ?>">
                <textarea name="package_json_raw" rows="10" dir="ltr" style="width:100%;font-family:monospace;font-size:12px;"><?php echo esc_textarea( $sample_json ); ?></textarea>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:10px;">
                    <input type="file" name="package_json_file" accept=".json,application/json">
                    <button type="submit" class="button button-primary">ایمپورت JSON و ساخت/بروزرسانی محصول متغیر AppHub</button>
                    <button type="submit" name="load_preset" value="epic_ghost_gps" class="button" formnovalidate>بارگذاری و ایمپورت ۱کلیکی الگوی Epic Ghost GPS</button>
                    <button type="submit" name="load_preset" value="epic_music_player" class="button" formnovalidate>بارگذاری و ایمپورت ۱کلیکی Epic Music Player</button>
                </div>
            </form>
        </div>

        <?php if ( ! $app ) { echo '<div class="apphub-card">برای تعریف دستی پلن‌ها، ابتدا از بالا یک اپلیکیشن انتخاب یا با استودیوی JSON بالا یک محصول ایجاد کنید.</div>'; return; } ?>

        <div class="apphub-card" style="margin-bottom:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div><h3>ساخت و همگام‌سازی خودکار محصول ووکامرس (`apphub_app`)</h3><p style="margin:0;color:#475569;">مستقل از نوع محصول هسته سیستم مدیریتی اپیک (`emslm_license`) + فیلدهای تخصصی رایگان/پرو و المنتور پرو</p></div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <form method="post"><?php self::nonce_field( 'sync_wc_product' ); ?><input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>"><input type="hidden" name="wc_mode" value="variable"><button class="button button-primary">ساخت / همگام‌سازی محصول متغیر AppHub</button></form>
                    <form method="post"><?php self::nonce_field( 'sync_wc_product' ); ?><input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>"><input type="hidden" name="wc_mode" value="simple"><button class="button">ساخت محصولات ساده ووکامرس</button></form>
                    <?php if ( $app['app_slug'] === 'epic-ghost-gps' ) : ?>
                        <form method="post"><?php self::nonce_field( 'consolidate_ghost_skus' ); ?><input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>"><button class="button">تراز کردن با ۴ شناسه کافه‌بازار Epic Ghost GPS</button></form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="apphub-card" style="margin-bottom:16px;border-top:3px solid #0F294A;">
            <h3>اتصال دوتایی به محصول متغیر فعلی فروشگاه (ووکامرس / المنتور پرو)</h3>
            <p style="color:#475569;margin-top:0;">اگر از قبل یک محصول متغیر در فروشگاه ووکامرس دارید (مثلاً برای Epic Music Player یا Epic Ghost GPS)، آن را انتخاب کنید و هر متغیر را به پلن AppHub خود متصل نمایید تا تغییرات قیمت و کد از هر دو طرف همگام بمانند.</p>
            <?php if ( empty( $wc_products ) ) : ?>
                <p>محصول متغیر فعلی در ووکامرس یافت نشد. می‌توانید از کارت بالا به‌صورت خودکار محصول متغیر AppHub بسازید.</p>
            <?php else : ?>
                <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:14px;">
                    <input type="hidden" name="page" value="<?php echo esc_attr( EMSLM_AppHub_Admin::PAGE_SLUG ); ?>">
                    <input type="hidden" name="tab" value="plans_wc">
                    <input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>">
                    <label for="link_wc_pid"><strong>انتخاب محصول فعلی ووکامرس:</strong></label>
                    <select name="link_wc_pid" id="link_wc_pid" style="min-width:280px;">
                        <?php foreach ( $wc_products as $wp ) : ?>
                            <option value="<?php echo (int) $wp['id']; ?>" <?php selected( $selected_wc_pid, (int) $wp['id'] ); ?>>
                                #<?php echo (int) $wp['id']; ?> — <?php echo esc_html( $wp['title'] ); ?> (<?php echo esc_html( $wp['type'] ); ?> · <?php echo (int) $wp['variation_count']; ?> متغیر)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="button">بارگذاری متغیرهای این محصول</button>
                    <?php if ( $selected_wc_pid > 0 ) : ?>
                        <a class="button" href="<?php echo esc_url( get_edit_post_link( $selected_wc_pid ) ); ?>" target="_blank">ویرایش در ووکامرس</a>
                        <a class="button" href="<?php echo esc_url( admin_url( 'post.php?post=' . $selected_wc_pid . '&action=elementor' ) ); ?>" target="_blank">طراحی با المنتور پرو</a>
                    <?php endif; ?>
                </form>

                <form method="post">
                    <?php self::nonce_field( 'link_existing_wc_product' ); ?>
                    <input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>">
                    <input type="hidden" name="wc_product_id" value="<?php echo (int) $selected_wc_pid; ?>">
                    <?php if ( ! empty( $wc_vars ) ) : ?>
                        <table class="widefat striped" style="margin-bottom:12px;">
                            <thead><tr><th>شناسه متغیر WC</th><th>عنوان / صفت متغیر</th><th>قیمت فعلی ووکامرس</th><th>نگاشت به پلن AppHub</th></tr></thead>
                            <tbody>
                            <?php foreach ( $wc_vars as $wv ) : ?>
                                <tr>
                                    <td><code>#<?php echo (int) $wv['id']; ?></code></td>
                                    <td><strong><?php echo esc_html( $wv['label'] ); ?></strong><?php echo $wv['sku'] ? ' <small><code>' . esc_html( $wv['sku'] ) . '</code></small>' : ''; ?></td>
                                    <td><?php echo esc_html( $wv['price'] !== '' ? number_format( (float) $wv['price'] ) . ' تومان' : '—' ); ?></td>
                                    <td>
                                        <select name="var_plan_map[<?php echo (int) $wv['id']; ?>]" style="min-width:240px;">
                                            <option value="0">— متصل نشود (یا از روی نام ایمپورت شود) —</option>
                                            <?php foreach ( (array) $plans as $pl ) :
                                                $is_mapped = ( (int) $wv['linked_plan_id'] === (int) $pl['id'] ) || ( (int) $pl['wc_variation_id'] === (int) $wv['id'] );
                                                ?>
                                                <option value="<?php echo (int) $pl['id']; ?>" <?php selected( $is_mapped ); ?>>
                                                    <?php echo esc_html( $pl['title'] . ' (' . $pl['plan_slug'] . ') — ' . number_format( (int) $pl['price_toman'] ) ); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <p>این محصول هنوز متغیر ساخته شده‌ای ندارد؛ می‌توانید تیک ساخت خودکار متغیرها را بزنید تا متغیرهای پلن‌های AppHub به آن اضافه شوند.</p>
                    <?php endif; ?>
                    <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:12px;">
                        <label><input type="checkbox" name="convert_to_apphub" value="1" checked> تبدیل نوع محصول به <code>apphub_app</code> (با فیلدهای مستقل و پشتیبانی المنتور پرو)</label>
                        <label><input type="checkbox" name="import_unmapped" value="1"> متغیرهای متصل‌نشده به‌عنوان پلن جدید در AppHub ساخته شوند</label>
                        <label><input type="checkbox" name="create_missing_variations" value="1"> پلن‌های AppHub فاقد متغیر به‌عنوان متغیر جدید به محصول اضافه شوند</label>
                    </div>
                    <button type="submit" class="button button-primary">ذخیره و همگام‌سازی دوتایی محصول و متغیرها</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="apphub-two-col">
            <div class="apphub-card">
                <h3>
                    <?php echo $edit_plan ? 'ویرایش کامل پلن: ' . esc_html( $edit_plan['title'] ) : 'افزودن پلن جدید (پشتیبانی از ۵ مدل لایسنس)'; ?>
                    <?php if ( $edit_plan ) : ?>
                        <a class="button button-small" style="float:left;" href="<?php echo esc_url( add_query_arg( array( 'page' => EMSLM_AppHub_Admin::PAGE_SLUG, 'tab' => 'plans_wc', 'app_id' => (int) $app['id'] ), admin_url( 'admin.php' ) ) ); ?>">لغو ویرایش</a>
                    <?php endif; ?>
                </h3>
                <form method="post">
                    <?php self::nonce_field( 'save_plan' ); ?>
                    <input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>">
                    <input type="hidden" name="plan_id" value="<?php echo $edit_plan ? (int) $edit_plan['id'] : 0; ?>">
                    <table class="form-table">
                        <tr><th>عنوان پلن</th><td><input type="text" name="title" value="<?php echo esc_attr( $edit_plan['title'] ?? '' ); ?>" required class="regular-text"></td></tr>
                        <tr><th>اسلاگ پلن (شناسه یکتا)</th><td><input type="text" name="plan_slug" value="<?php echo esc_attr( $edit_plan['plan_slug'] ?? '' ); ?>" dir="ltr" required class="regular-text" placeholder="epic_ghost_sub_1m"></td></tr>
                        <tr><th>مدل لایسنس</th><td>
                            <select name="license_model">
                                <?php
                                $cur_mod = $edit_plan['license_model'] ?? 'subscription';
                                $models  = array(
                                    'subscription' => 'اشتراکی زمان‌دار (Subscription)',
                                    'perpetual'    => 'دائمی / مادام‌العمر (Perpetual)',
                                    'trial'        => 'آزمایشی مقید به سخت‌افزار (Trial)',
                                    'tiered'       => 'سطح‌بندی‌شده با Feature Flags (Tiered)',
                                    'quota'        => 'سهمیه‌ای / اعتباری (Quota)',
                                );
                                foreach ( $models as $mk => $ml ) :
                                    ?>
                                    <option value="<?php echo esc_attr( $mk ); ?>" <?php selected( $cur_mod, $mk ); ?>><?php echo esc_html( $ml ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td></tr>
                        <tr><th>پیشوند کد لایسنس و شناسه متغیر</th><td>پیشوند: <input type="text" name="license_prefix" value="<?php echo esc_attr( $edit_plan['license_prefix'] ?? '' ); ?>" dir="ltr" style="width:110px;" placeholder="EGG-1M"> کد متغیر WC: <input type="text" name="variation_code" value="<?php echo esc_attr( $edit_plan['variation_code'] ?? '' ); ?>" style="width:160px;" placeholder="اشتراک ۱ ماهه"></td></tr>
                        <tr><th>نوع پرداخت کافه‌بازار / استور</th><td>
                            <select name="store_billing_type">
                                <?php $cur_bt = $edit_plan['store_billing_type'] ?? 'auto'; ?>
                                <option value="auto" <?php selected( $cur_bt, 'auto' ); ?>>خودکار (بر اساس مدل)</option>
                                <option value="subscription" <?php selected( $cur_bt, 'subscription' ); ?>>اشتراک (Subscription)</option>
                                <option value="inapp" <?php selected( $cur_bt, 'inapp' ); ?>>غیرمصرفی دائمی (In-App / Non-Consumable)</option>
                            </select>
                        </td></tr>
                        <tr><th>نشان و خلاصه ویترین</th><td>نشان: <input type="text" name="badge_text" value="<?php echo esc_attr( $edit_plan['badge_text'] ?? '' ); ?>" style="width:110px;" placeholder="پیشنهادی"> <label><input type="checkbox" name="is_recommended" value="1" <?php checked( ! empty( $edit_plan['is_recommended'] ) ); ?>> پلن پیشنهادی</label><br><input type="text" name="summary" value="<?php echo esc_attr( $edit_plan['summary'] ?? '' ); ?>" class="regular-text" style="margin-top:4px;" placeholder="خلاصه کوتاه نمایش‌داده‌شده در کارت انتخاب پلن"></td></tr>
                        <tr><th>مدت (روز) / قیمت (تومان)</th><td>روز: <input type="number" name="duration_days" value="<?php echo (int) ( $edit_plan['duration_days'] ?? 30 ); ?>" style="width:80px;"> قیمت: <input type="number" name="price_toman" value="<?php echo (int) ( $edit_plan['price_toman'] ?? 250000 ); ?>" style="width:120px;"></td></tr>
                        <tr><th>دستگاه / انتقال / Cooldown(h)</th><td>دستگاه: <input type="number" name="max_devices" value="<?php echo (int) ( $edit_plan['max_devices'] ?? 1 ); ?>" style="width:60px;"> انتقال: <input type="number" name="max_transfers" value="<?php echo (int) ( $edit_plan['max_transfers'] ?? 2 ); ?>" style="width:60px;"> انتظار: <input type="number" name="transfer_cooldown_hours" value="<?php echo (int) ( $edit_plan['transfer_cooldown_hours'] ?? 24 ); ?>" style="width:60px;"></td></tr>
                        <tr><th>مهلت آفلاین / سهمیه / امتیاز باشگاه</th><td>Grace(d): <input type="number" name="offline_grace_days" value="<?php echo (int) ( $edit_plan['offline_grace_days'] ?? 7 ); ?>" style="width:60px;"> Quota: <input type="number" name="quota_limit" value="<?php echo (int) ( $edit_plan['quota_limit'] ?? 0 ); ?>" style="width:70px;"> امتیاز ESS: <input type="number" name="club_points" value="<?php echo (int) ( $edit_plan['club_points'] ?? 100 ); ?>" style="width:70px;"></td></tr>
                        <tr><th>پرچم قابلیت‌ها (CSV)</th><td><input type="text" name="feature_flags_csv" value="<?php echo esc_attr( $ep_flags_csv ); ?>" placeholder="mock_gps,gpx_route,stealth_mode" dir="ltr" class="regular-text"></td></tr>
                        <tr><th>SKU فروشگاه‌ها</th><td>بازار: <input type="text" name="sku_bazaar" value="<?php echo esc_attr( $ep_skus['CAFE_BAZAAR'] ?? '' ); ?>" dir="ltr" style="width:140px;"> مایکت: <input type="text" name="sku_myket" value="<?php echo esc_attr( $ep_skus['MYKET'] ?? '' ); ?>" dir="ltr" style="width:120px;"> پلی: <input type="text" name="sku_gplay" value="<?php echo esc_attr( $ep_skus['GOOGLE_PLAY'] ?? '' ); ?>" dir="ltr" style="width:110px;"></td></tr>
                    </table>
                    <p><button type="submit" class="button button-primary"><?php echo $edit_plan ? 'به‌روزرسانی پلن و همگام‌سازی متغیر WC' : 'ذخیره پلن جدید'; ?></button></p>
                </form>
            </div>
            <div class="apphub-card">
                <h3>پلن‌های ثبت‌شده (<?php echo count( (array) $plans ); ?>)</h3>
                <table class="widefat striped">
                    <thead><tr><th>عنوان / پیشوند</th><th>مدل / مدت</th><th>سقف</th><th>قیمت</th><th>SKU بازار / نوع</th><th>WC</th><th>عملیات</th></tr></thead>
                    <tbody>
                    <?php foreach ( (array) $plans as $p ) :
                        $sk       = json_decode( (string) $p['store_skus_json'], true ) ?: array();
                        $edit_url = add_query_arg( array( 'page' => EMSLM_AppHub_Admin::PAGE_SLUG, 'tab' => 'plans_wc', 'app_id' => (int) $app['id'], 'edit_plan_id' => (int) $p['id'] ), admin_url( 'admin.php' ) );
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html( $p['title'] ); ?></strong>
                                <br><code><?php echo esc_html( $p['plan_slug'] ); ?></code>
                                <?php if ( ! empty( $p['license_prefix'] ) ) : ?>
                                    <br><small>پیشوند: <code><?php echo esc_html( $p['license_prefix'] ); ?></code></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html( $p['license_model'] ); ?> / <?php echo (int) $p['duration_days']; ?>d</td>
                            <td><?php echo (int) $p['max_devices']; ?></td>
                            <td><?php echo number_format( (int) $p['price_toman'] ); ?></td>
                            <td><code><?php echo esc_html( $sk['CAFE_BAZAAR'] ?? '—' ); ?></code><br><small><?php echo esc_html( $p['store_billing_type'] ?? 'auto' ); ?></small></td>
                            <td>
                                <?php if ( (int) $p['wc_product_id'] > 0 ) : ?>
                                    #<?php echo (int) $p['wc_product_id']; ?>
                                    <?php if ( (int) $p['wc_variation_id'] > 0 ) : ?>
                                        <br><small>var #<?php echo (int) $p['wc_variation_id']; ?></small>
                                    <?php endif; ?>
                                <?php else : ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td style="display:flex;gap:4px;flex-wrap:wrap;">
                                <a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>">ویرایش</a>
                                <form method="post"><?php self::nonce_field( 'duplicate_plan' ); ?><input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>"><input type="hidden" name="plan_id" value="<?php echo (int) $p['id']; ?>"><button class="button button-small">کپی</button></form>
                                <form method="post" onsubmit="return confirm('این پلن حذف شود؟ (لایسنس‌های صادرشده قبلی حفظ می‌شوند)');"><?php self::nonce_field( 'delete_plan' ); ?><input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>"><input type="hidden" name="plan_id" value="<?php echo (int) $p['id']; ?>"><button class="button button-small">حذف</button></form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    private static function tab_licenses( $app ) {
        if ( ! $app ) { echo '<div class="apphub-card">ابتدا یک اپ انتخاب کنید.</div>'; return; }
        global $wpdb;
        $t_lics  = EMSLM_AppHub_DB::table( 'app_licenses' );
        $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
        $plans   = $wpdb->get_results( $wpdb->prepare( "SELECT id, title FROM {$t_plans} WHERE app_id = %d", (int) $app['id'] ), ARRAY_A );
        $f_stat  = sanitize_key( (string) ( $_GET['f_status'] ?? '' ) );
        $f_q     = sanitize_text_field( wp_unslash( $_GET['f_q'] ?? '' ) );

        $edit_lic_id = (int) ( $_GET['edit_lic_id'] ?? 0 );
        $edit_lic    = $edit_lic_id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_lics} WHERE id = %d AND app_id = %d LIMIT 1", $edit_lic_id, (int) $app['id'] ), ARRAY_A ) : null;

        $where = $wpdb->prepare( 'WHERE app_id = %d', (int) $app['id'] );
        if ( $f_stat !== '' ) {
            $where .= $wpdb->prepare( ' AND status = %s', $f_stat );
        }
        if ( $f_q !== '' ) {
            $like   = '%' . $wpdb->esc_like( $f_q ) . '%';
            $where .= $wpdb->prepare( ' AND (serial LIKE %s OR license_key LIKE %s OR customer_email LIKE %s)', $like, $like, $like );
        }
        $rows = $wpdb->get_results( "SELECT * FROM {$t_lics} {$where} ORDER BY id DESC LIMIT 100", ARRAY_A );
        ?>
        <?php if ( $edit_lic ) :
            $el_flags = json_decode( (string) $edit_lic['feature_flags_json'], true ) ?: array();
            $el_csv   = implode( ', ', array_keys( array_filter( (array) $el_flags ) ) );
            $cancel_u = add_query_arg( array( 'page' => EMSLM_AppHub_Admin::PAGE_SLUG, 'tab' => 'licenses', 'app_id' => (int) $app['id'] ), admin_url( 'admin.php' ) );
            ?>
            <div class="apphub-card" style="margin-bottom:16px;border-top:3px solid #F97316;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                    <h3>ویرایش کامل مشخصات لایسنس مشتری: <code dir="ltr"><?php echo esc_html( $edit_lic['serial'] ); ?></code></h3>
                    <a class="button" href="<?php echo esc_url( $cancel_u ); ?>">بستن فرم ویرایش</a>
                </div>
                <form method="post">
                    <?php self::nonce_field( 'update_license' ); ?>
                    <input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>">
                    <input type="hidden" name="license_id" value="<?php echo (int) $edit_lic['id']; ?>">
                    <table class="form-table">
                        <tr><th>کلید لایسنس (فقط خواندنی)</th><td><code dir="ltr"><?php echo esc_html( $edit_lic['license_key'] ); ?></code></td></tr>
                        <tr><th>پلن و مدل اشتراک</th><td>
                            پلن: <select name="plan_id">
                                <option value="0">— مستقل / دستی —</option>
                                <?php foreach ( (array) $plans as $pl ) : ?>
                                    <option value="<?php echo (int) $pl['id']; ?>" <?php selected( (int) $edit_lic['plan_id'], (int) $pl['id'] ); ?>><?php echo esc_html( $pl['title'] ); ?></option>
                                <?php endforeach; ?>
                            </select>
                            مدل: <select name="license_model">
                                <?php foreach ( array( 'subscription', 'perpetual', 'trial', 'tiered', 'quota' ) as $lm ) : ?>
                                    <option value="<?php echo esc_attr( $lm ); ?>" <?php selected( $edit_lic['license_model'], $lm ); ?>><?php echo esc_html( $lm ); ?></option>
                                <?php endforeach; ?>
                            </select>
                            وضعیت: <select name="status">
                                <?php foreach ( array( 'active' => 'فعال', 'suspended' => 'معلق', 'expired' => 'منقضی', 'revoked' => 'باطل‌شده (CRL)' ) as $sk => $sl ) : ?>
                                    <option value="<?php echo esc_attr( $sk ); ?>" <?php selected( $edit_lic['status'], $sk ); ?>><?php echo esc_html( $sl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td></tr>
                        <tr><th>تاریخ انقضا و تمدید</th><td>
                            تاریخ انقضا (میلادی YYYY-MM-DD HH:MM:SS، خالی=دائمی): <input type="text" name="expires_at" value="<?php echo esc_attr( (string) $edit_lic['expires_at'] ); ?>" dir="ltr" style="width:190px;" placeholder="2027-01-01 23:59:59">
                            افزودن/کسر روز (+ یا -): <input type="number" name="add_days" value="0" style="width:80px;">
                            <label><input type="checkbox" name="set_lifetime" value="1"> تبدیل به مادام‌العمر VIP</label>
                        </td></tr>
                        <tr><th>سقف دستگاه، انتقال و آفلاین</th><td>
                            دستگاه مجاز: <input type="number" name="max_devices" value="<?php echo (int) $edit_lic['max_devices']; ?>" style="width:65px;">
                            انتقال مجاز: <input type="number" name="max_transfers" value="<?php echo (int) $edit_lic['max_transfers']; ?>" style="width:65px;">
                            استفاده‌شده: <input type="number" name="transfers_used" value="<?php echo (int) $edit_lic['transfers_used']; ?>" style="width:65px;">
                            Cooldown(h): <input type="number" name="transfer_cooldown_hours" value="<?php echo (int) $edit_lic['transfer_cooldown_hours']; ?>" style="width:65px;">
                            Grace(d): <input type="number" name="offline_grace_days" value="<?php echo (int) $edit_lic['offline_grace_days']; ?>" style="width:65px;">
                        </td></tr>
                        <tr><th>سهمیه و کانال</th><td>
                            کل سهمیه: <input type="number" name="quota_total" value="<?php echo (int) $edit_lic['quota_total']; ?>" style="width:80px;">
                            مصرف‌شده: <input type="number" name="quota_used" value="<?php echo (int) $edit_lic['quota_used']; ?>" style="width:80px;">
                            کانال: <select name="channel">
                                <?php foreach ( array( 'DIRECT_WEBSITE', 'CAFE_BAZAAR', 'MYKET', 'GOOGLE_PLAY', 'ENTERPRISE_B2B' ) as $ch_o ) : ?>
                                    <option value="<?php echo esc_attr( $ch_o ); ?>" <?php selected( $edit_lic['channel'], $ch_o ); ?>><?php echo esc_html( $ch_o ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td></tr>
                        <tr><th>مالک (کاربر، ایمیل، موبایل)</th><td>
                            WP UID: <input type="number" name="wp_user_id" value="<?php echo (int) $edit_lic['wp_user_id']; ?>" style="width:80px;">
                            ایمیل: <input type="email" name="customer_email" value="<?php echo esc_attr( $edit_lic['customer_email'] ); ?>" style="width:200px;">
                            موبایل: <input type="text" name="customer_phone" value="<?php echo esc_attr( $edit_lic['customer_phone'] ); ?>" style="width:140px;">
                        </td></tr>
                        <tr><th>پرچم قابلیت‌ها (CSV)</th><td><input type="text" name="feature_flags_csv" value="<?php echo esc_attr( $el_csv ); ?>" dir="ltr" class="regular-text"></td></tr>
                        <tr><th>یادداشت مدیر</th><td><textarea name="notes" rows="2" style="width:100%;"><?php echo esc_textarea( (string) $edit_lic['notes'] ); ?></textarea></td></tr>
                    </table>
                    <p><button type="submit" class="button button-primary">ذخیره تغییرات و بازامضای خودکار توکن Ed25519</button></p>
                </form>
            </div>
        <?php endif; ?>

        <div class="apphub-card" style="margin-bottom:16px;">
            <h3>صدور دستی لایسنس برای <?php echo esc_html( $app['app_name'] ); ?></h3>
            <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <?php self::nonce_field( 'issue_license' ); ?>
                <input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>">
                <select name="plan_id">
                    <?php foreach ( (array) $plans as $pl ) : ?>
                        <option value="<?php echo (int) $pl['id']; ?>"><?php echo esc_html( $pl['title'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="channel">
                    <option value="DIRECT_WEBSITE">DIRECT_WEBSITE</option>
                    <option value="CAFE_BAZAAR">CAFE_BAZAAR</option>
                    <option value="ENTERPRISE_B2B">ENTERPRISE_B2B</option>
                </select>
                <input type="number" name="wp_user_id" placeholder="WP User ID" style="width:110px;">
                <input type="email" name="customer_email" placeholder="ایمیل مشتری">
                <input type="text" name="customer_phone" placeholder="موبایل">
                <button type="submit" class="button button-primary">صدور و امضای Ed25519</button>
            </form>
        </div>

        <div class="apphub-card">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                <form method="get" style="display:flex;gap:6px;flex-wrap:wrap;">
                    <input type="hidden" name="page" value="<?php echo esc_attr( EMSLM_AppHub_Admin::PAGE_SLUG ); ?>">
                    <input type="hidden" name="tab" value="licenses">
                    <input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>">
                    <input type="text" name="f_q" value="<?php echo esc_attr( $f_q ); ?>" placeholder="جستجو سریال، کلید یا ایمیل...">
                    <select name="f_status">
                        <option value="">همه وضعیت‌ها</option>
                        <option value="active" <?php selected( $f_stat, 'active' ); ?>>فعال</option>
                        <option value="expired" <?php selected( $f_stat, 'expired' ); ?>>منقضی</option>
                        <option value="revoked" <?php selected( $f_stat, 'revoked' ); ?>>باطل‌شده</option>
                    </select>
                    <button class="button">فیلتر</button>
                </form>
                <a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'apphub_dl' => 'licenses_xlsx', 'app_id' => (int) $app['id'] ), admin_url( 'admin.php' ) ), 'apphub_dl_licenses_xlsx' ) ); ?>">خروجی واقعی Excel (.xlsx)</a>
            </div>
            <table class="widefat striped">
                <thead><tr><th>سریال / کلید</th><th>کانال / مدل</th><th>کاربر / ایمیل</th><th>وضعیت</th><th>انتقال</th><th>انقضا</th><th>عملیات</th></tr></thead>
                <tbody>
                <?php foreach ( (array) $rows as $r ) :
                    $edit_lic_url = add_query_arg( array( 'page' => EMSLM_AppHub_Admin::PAGE_SLUG, 'tab' => 'licenses', 'app_id' => (int) $app['id'], 'edit_lic_id' => (int) $r['id'] ), admin_url( 'admin.php' ) );
                    ?>
                    <tr>
                        <td><code dir="ltr"><?php echo esc_html( $r['serial'] ); ?></code><br><code dir="ltr" style="font-size:11px;"><?php echo esc_html( $r['license_key'] ); ?></code></td>
                        <td><?php echo esc_html( $r['channel'] . ' / ' . $r['license_model'] ); ?></td>
                        <td><?php echo $r['wp_user_id'] ? '#' . (int) $r['wp_user_id'] . ' ' : ''; ?><?php echo esc_html( $r['customer_email'] ); ?></td>
                        <td><strong><?php echo esc_html( $r['status'] ); ?></strong></td>
                        <td><?php echo (int) $r['transfers_used'] . '/' . (int) $r['max_transfers']; ?></td>
                        <td><?php echo $r['expires_at'] ? esc_html( $r['expires_at'] ) : 'دائمی'; ?></td>
                        <td style="display:flex;gap:4px;flex-wrap:wrap;">
                            <a class="button button-small button-primary" href="<?php echo esc_url( $edit_lic_url ); ?>">ویرایش کامل</a>
                            <form method="post"><?php self::nonce_field( 'license_row_action' ); ?><input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>"><input type="hidden" name="license_id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="op" value="renew_30"><button class="button button-small">+30d</button></form>
                            <form method="post"><?php self::nonce_field( 'license_row_action' ); ?><input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>"><input type="hidden" name="license_id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="op" value="reset_transfer"><button class="button button-small">ریست انتقال</button></form>
                            <?php if ( $r['status'] !== 'revoked' ) : ?>
                                <form method="post" onsubmit="return confirm('آیا از ابطال و ثبت در CRL مطمئن هستید؟');"><?php self::nonce_field( 'license_row_action' ); ?><input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>"><input type="hidden" name="license_id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="op" value="revoke"><button class="button button-small">ابطال</button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    private static function tab_devices_stores( $app ) {
        if ( ! $app ) { return; }
        global $wpdb;
        $devs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . EMSLM_AppHub_DB::table( 'app_devices' ) . " WHERE app_id = %d ORDER BY last_heartbeat_at DESC LIMIT 50", (int) $app['id'] ), ARRAY_A );
        $recs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . EMSLM_AppHub_DB::table( 'app_store_receipts' ) . " WHERE app_id = %d ORDER BY id DESC LIMIT 50", (int) $app['id'] ), ARRAY_A );
        ?>
        <div class="apphub-two-col">
            <div class="apphub-card">
                <h3>دستگاه‌های فعال و شاخص ساعت HWM</h3>
                <table class="widefat striped">
                    <thead><tr><th>مدل</th><th>هش دستگاه</th><th>HWM Client TS</th><th>تخطی</th><th>وضعیت</th></tr></thead>
                    <tbody>
                    <?php foreach ( (array) $devs as $d ) : ?>
                        <tr>
                            <td><?php echo esc_html( $d['device_model'] . ' (' . $d['os_version'] . ')' ); ?></td>
                            <td><code dir="ltr"><?php echo esc_html( substr( $d['device_hash'], 0, 14 ) ); ?>...</code></td>
                            <td><code dir="ltr"><?php echo (int) $d['client_clock_hwm']; ?></code></td>
                            <td><?php echo (int) $d['mismatch_count']; ?></td>
                            <td><?php echo esc_html( $d['status'] ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="apphub-card">
                <h3>دفترکل رسیدهای کافه‌بازار / استورها</h3>
                <table class="widefat striped">
                    <thead><tr><th>استور</th><th>SKU</th><th>توکن ماسک‌شده</th><th>تایید</th><th>زمان</th></tr></thead>
                    <tbody>
                    <?php foreach ( (array) $recs as $rc ) : ?>
                        <tr>
                            <td><?php echo esc_html( $rc['store_type'] ); ?></td>
                            <td><code><?php echo esc_html( $rc['sku'] ); ?></code></td>
                            <td><code dir="ltr"><?php echo esc_html( $rc['purchase_token_masked'] ); ?></code></td>
                            <td><?php echo esc_html( $rc['verified_via'] ); ?></td>
                            <td><?php echo esc_html( $rc['verified_at'] ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    private static function tab_releases_crl( $app ) {
        if ( ! $app ) { return; }
        global $wpdb;
        $rels = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . EMSLM_AppHub_DB::table( 'app_releases' ) . " WHERE app_id = %d ORDER BY version_code DESC", (int) $app['id'] ), ARRAY_A );
        $crl  = EMSLM_AppHub_Engine::build_signed_crl( $app );
        ?>
        <div class="apphub-two-col">
            <div class="apphub-card">
                <h3>انتشار نسخه جدید (APK / آپدیت اجباری بر اساس کانال)</h3>
                <form method="post">
                    <?php self::nonce_field( 'save_release' ); ?>
                    <input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>">
                    <table class="form-table">
                        <tr><th>کانال</th><td><select name="channel"><option value="DIRECT_WEBSITE">DIRECT_WEBSITE</option><option value="CAFE_BAZAAR">CAFE_BAZAAR</option></select></td></tr>
                        <tr><th>Version Code / Name</th><td><input type="number" name="version_code" value="10" style="width:80px;"> <input type="text" name="version_name" value="1.1.0" dir="ltr" style="width:120px;"></td></tr>
                        <tr><th>حداقل نسخه مجاز</th><td><input type="number" name="min_supported_version_code" value="1" style="width:80px;"> <label><input type="checkbox" name="is_forced" value="1"> آپدیت اجباری</label></td></tr>
                        <tr><th>لینک دانلود APK / بازار</th><td><input type="url" name="download_url" dir="ltr" class="regular-text"></td></tr>
                        <tr><th>SHA-256 فایل</th><td><input type="text" name="sha256" dir="ltr" class="regular-text"></td></tr>
                        <tr><th>یادداشت تغییرات</th><td><textarea name="changelog" rows="3" style="width:100%;"></textarea></td></tr>
                    </table>
                    <p><button class="button button-primary">ثبت نسخه انتشار</button></p>
                </form>
                <table class="widefat striped" style="margin-top:12px;">
                    <thead><tr><th>کانال</th><th>نسخه</th><th>اجباری</th><th>تاریخ</th></tr></thead>
                    <tbody>
                    <?php foreach ( (array) $rels as $rl ) : ?>
                        <tr><td><?php echo esc_html( $rl['channel'] ); ?></td><td><?php echo esc_html( $rl['version_name'] . ' (' . $rl['version_code'] . ')' ); ?></td><td><?php echo (int) $rl['is_forced'] ? 'بله' : 'خیر'; ?></td><td><?php echo esc_html( $rl['released_at'] ); ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="apphub-card">
                <h3>فهرست ابطال امضاشده (Signed CRL)</h3>
                <p>تعداد رکوردهای باطل‌شده: <strong><?php echo count( $crl['revoked'] ?? array() ); ?></strong> | وضعیت امضا: <strong><?php echo ! empty( $crl['signed'] ) ? 'امضاشده با Ed25519 ✓' : 'نیاز به کلید خصوصی'; ?></strong></p>
                <textarea readonly rows="12" dir="ltr" style="width:100%;font-family:monospace;"><?php echo esc_textarea( wp_json_encode( $crl, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); ?></textarea>
            </div>
        </div>
        <?php
    }

    private static function tab_backup_migrate( $app ) {
        global $wpdb;
        $legacy = EMSLM_AppHub_Migration::scan_legacy_elm();
        $bkps   = $wpdb->get_results( "SELECT * FROM " . EMSLM_AppHub_DB::table( 'app_backups' ) . " ORDER BY id DESC LIMIT 20", ARRAY_A );
        ?>
        <div class="apphub-two-col">
            <div class="apphub-card">
                <h3>بکاپ و بازیابی مستقل (JSON ساده بدون رمز یا AES-256-GCM)</h3>
                <div style="margin-bottom:14px;padding:10px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;">
                    <strong>خروجی سریع بدون رمز (Plain JSON):</strong>
                    <a class="button button-primary" style="margin-right:8px;" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'apphub_dl' => 'plain_backup' ), admin_url( 'admin.php' ) ), 'apphub_dl_plain_backup' ) ); ?>">ساخت و دانلود بکاپ ساده JSON (بدون رمز AES)</a>
                </div>
                <form method="post" style="margin-bottom:14px;">
                    <?php self::nonce_field( 'create_backup' ); ?>
                    <input type="text" name="backup_label" value="apphub-snapshot" placeholder="برچسب بکاپ">
                    <input type="password" name="backup_password" placeholder="رمز عبور AES-256-GCM (اختیاری — خالی = JSON ساده)">
                    <button class="button button-primary">ساخت و ذخیره بکاپ در سرور</button>
                </form>
                <form method="post" enctype="multipart/form-data" style="margin-bottom:14px;padding:10px;background:#f8fafc;border:1px solid #e2e8f0;">
                    <?php self::nonce_field( 'restore_backup' ); ?>
                    <strong>بازیابی از فایل بکاپ (.apphub.json یا رمزنگاری‌شده):</strong><br>
                    <input type="file" name="backup_file" accept=".json" required style="margin:6px 0;"><br>
                    <input type="password" name="restore_password" placeholder="رمز فایل رمزنگاری‌شده (برای JSON بدون رمز خالی بگذارید)" style="width:280px;">
                    <label style="margin:0 8px;"><input type="checkbox" name="merge_duplicate_plans" value="1" checked> ادغام خودکار پلن‌های تکراری پس از بازیابی</label>
                    <button class="button" onclick="return confirm('بازیابی روی جداول AppHub اعمال شود؟');">شروع بازیابی</button>
                </form>
                <table class="widefat striped">
                    <thead><tr><th>نام فایل</th><th>رمزنگاری</th><th>تاریخ</th><th>دانلود</th></tr></thead>
                    <tbody>
                    <?php foreach ( (array) $bkps as $b ) : ?>
                        <tr>
                            <td><?php echo esc_html( $b['filename'] ); ?></td>
                            <td><?php echo (int) $b['is_encrypted'] ? 'AES-256-GCM' : 'JSON'; ?></td>
                            <td><?php echo esc_html( $b['created_at'] ); ?></td>
                            <td><a class="button button-small" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'apphub_dl' => 'backup_file', 'file' => $b['filename'] ), admin_url( 'admin.php' ) ), 'apphub_dl_backup_file' ) ); ?>">دانلود</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="apphub-card">
                <h3>ویزارد مهاجرت غیرتخریبی از جداول قدیمی wp_elm_* و لاگ ممیزی</h3>
                <?php if ( ! empty( $legacy['available'] ) ) : ?>
                    <p>تعداد اپ‌های غیرسیستمی شناسایی‌شده در <code>wp_elm_apps</code>: <strong><?php echo count( $legacy['apps'] ); ?></strong> (تعداد کل لایسنس‌های <code>wp_elm_licenses</code>: <?php echo (int) $legacy['license_count']; ?>)</p>
                    <form method="post">
                        <?php self::nonce_field( 'run_legacy_migration' ); ?>
                        <button class="button button-primary">ایمپورت غیرتخریبی اپ‌ها و لایسنس‌های قدیمی (بدون حذف جداول قبلی)</button>
                    </form>
                <?php else : ?>
                    <p>جداول قدیمی <code>wp_elm_*</code> در این پایگاه‌داده یافت نشد (یا قبلاً پاک‌سازی شده است).</p>
                <?php endif; ?>
                <hr>
                <a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'apphub_dl' => 'audit_xlsx' ), admin_url( 'admin.php' ) ), 'apphub_dl_audit_xlsx' ) ); ?>">دریافت گزارش ممیزی Audit در قالب Excel (.xlsx)</a>
            </div>
        </div>
        <?php
    }
}

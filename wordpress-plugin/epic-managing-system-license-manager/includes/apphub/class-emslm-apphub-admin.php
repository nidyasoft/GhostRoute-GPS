<?php
/**
 * Admin Studio Controller & Action Dispatcher for EMSLM AppHub.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_AppHub_Admin {

    const PAGE_SLUG = 'emslm-apphub';

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
        add_action( 'admin_init', array( __CLASS__, 'handle_actions_and_downloads' ) );
    }

    public static function register_menu() {
        add_submenu_page(
            EMSLM_Admin::PAGE_SLUG,
            'اپ‌لایسنس هاب (AppHub) — مدیریت اپ‌ها و کافه‌بازار',
            'اپ‌لایسنس هاب (AppHub)',
            'manage_options',
            self::PAGE_SLUG,
            array( 'EMSLM_AppHub_Admin_Views', 'render_page' )
        );
    }

    public static function enqueue_assets( $hook ) {
        if ( strpos( (string) $hook, self::PAGE_SLUG ) === false ) {
            return;
        }
        wp_enqueue_style( 'emslm-admin', EMSLM_PLUGIN_URL . 'assets/admin.css', array(), EMSLM_VERSION );
        wp_enqueue_style( 'emslm-apphub-admin', EMSLM_PLUGIN_URL . 'assets/apphub-admin.css', array( 'emslm-admin' ), EMSLM_VERSION );
    }

    private static function redirect_notice( $tab, $type, $msg, $app_id = 0 ) {
        set_transient( 'emslm_apphub_notice_' . get_current_user_id(), array( 'type' => $type, 'msg' => $msg ), 45 );
        $args = array( 'page' => self::PAGE_SLUG, 'tab' => $tab );
        if ( (int) $app_id > 0 ) {
            $args['app_id'] = (int) $app_id;
        }
        wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
        exit;
    }

    public static function handle_actions_and_downloads() {
        if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( isset( $_GET['apphub_dl'] ) && isset( $_GET['_wpnonce'] ) ) {
            $dl = sanitize_key( wp_unslash( $_GET['apphub_dl'] ) );
            if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'apphub_dl_' . $dl ) ) {
                wp_die( 'توکن امنیتی دانلود نامعتبر است.' );
            }
            self::handle_download( $dl );
            exit;
        }

        if ( $_SERVER['REQUEST_METHOD'] !== 'POST' || empty( $_POST['apphub_action'] ) ) {
            return;
        }
        $action = sanitize_key( wp_unslash( $_POST['apphub_action'] ) );
        if ( empty( $_POST['apphub_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['apphub_nonce'] ) ), 'apphub_act_' . $action ) ) {
            wp_die( 'درخواست فاقد Nonce معتبر است.' );
        }

        global $wpdb;
        $app_id = (int) ( $_POST['app_id'] ?? 0 );

        switch ( $action ) {
            case 'analyze_manifest':
                $raw = (string) wp_unslash( $_POST['manifest_raw'] ?? '' );
                if ( ! empty( $_FILES['manifest_file']['tmp_name'] ) && is_uploaded_file( $_FILES['manifest_file']['tmp_name'] ) ) {
                    $raw = (string) file_get_contents( $_FILES['manifest_file']['tmp_name'] );
                }
                $fmt = sanitize_key( (string) ( $_POST['manifest_format'] ?? 'auto' ) );
                $res = EMSLM_AppHub_Manifest::analyze( $raw, $fmt );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'manifest', 'error', $res->get_error_message(), $app_id );
                }
                $res['_raw'] = $raw;
                set_transient( 'emslm_apphub_parsed_' . get_current_user_id(), $res, 600 );
                self::redirect_notice( 'manifest', 'success', 'مانیفست با موفقیت تحلیل شد. مشخصات استخراج‌شده را بررسی و ذخیره کنید.', $app_id );
                break;

            case 'save_manifest_app':
                $slug   = sanitize_title( wp_unslash( $_POST['app_slug'] ?? '' ) );
                $name   = sanitize_text_field( wp_unslash( $_POST['app_name'] ?? $slug ) );
                $pkg    = sanitize_text_field( wp_unslash( $_POST['package_name'] ?? '' ) );
                $ch     = strtoupper( sanitize_key( wp_unslash( $_POST['default_channel'] ?? 'DIRECT_WEBSITE' ) ) );
                $api    = esc_url_raw( wp_unslash( $_POST['api_base_url'] ?? home_url() ) );
                $pub    = trim( (string) wp_unslash( $_POST['ed25519_pub'] ?? '' ) );
                $priv   = trim( (string) wp_unslash( $_POST['ed25519_priv'] ?? '' ) );
                $rsa    = trim( (string) wp_unslash( $_POST['bazaar_rsa_pub'] ?? '' ) );
                $key_md = sanitize_key( wp_unslash( $_POST['key_mode'] ?? 'keep_or_generate' ) );
                $raw    = (string) wp_unslash( $_POST['manifest_raw'] ?? '' );

                if ( $slug === '' || $slug === 'epic-managing-system' ) {
                    self::redirect_notice( 'manifest', 'error', 'اسلاگ اپ خالی است یا متعلق به هسته سیستم مدیریتی اپیک است.' );
                }

                $now    = current_time( 'mysql' );
                $t_apps = EMSLM_AppHub_DB::table( 'apps' );
                $exist  = EMSLM_AppHub_Engine::get_app_by_slug_or_id( $slug );

                $channels = array(
                    'DIRECT_WEBSITE' => array( 'enabled' => true ),
                    'CAFE_BAZAAR'    => array( 'enabled' => $ch === 'CAFE_BAZAAR' || $rsa !== '', 'rsa_public_key' => $rsa ),
                    'MYKET'          => array( 'enabled' => false ),
                    'GOOGLE_PLAY'    => array( 'enabled' => false ),
                    'ENTERPRISE_B2B' => array( 'enabled' => true ),
                );
                if ( $exist ) {
                    $old_ch = json_decode( (string) $exist['channels_config_json'], true );
                    if ( is_array( $old_ch ) ) {
                        $channels = array_replace_recursive( $old_ch, $channels );
                    }
                    $wpdb->update( $t_apps, array(
                        'app_name'             => $name,
                        'package_name'         => $pkg,
                        'default_channel'      => $ch,
                        'api_base_url'         => $api,
                        'channels_config_json' => wp_json_encode( $channels, JSON_UNESCAPED_UNICODE ),
                        'manifest_raw'         => $raw,
                        'updated_at'           => $now,
                    ), array( 'id' => (int) $exist['id'] ) );
                    $target_id = (int) $exist['id'];
                } else {
                    $wpdb->insert( $t_apps, array(
                        'app_slug'             => $slug,
                        'app_name'             => $name,
                        'package_name'         => $pkg,
                        'description'          => 'ثبت‌شده از تحلیلگر مانیفست AppHub',
                        'default_channel'      => $ch,
                        'api_base_url'         => $api,
                        'token_prefix'         => 'ELM-V1',
                        'channels_config_json' => wp_json_encode( $channels, JSON_UNESCAPED_UNICODE ),
                        'security_config_json' => wp_json_encode( array( 'rate_limit_per_min' => 60, 'require_signed_response' => true, 'enforce_replay_window' => 300, 'hwm_tolerance_seconds' => 120 ) ),
                        'manifest_raw'         => $raw,
                        'status'               => 'active',
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ) );
                    $target_id = (int) $wpdb->insert_id;
                }

                if ( $priv !== '' ) {
                    $kp = EMSLM_AppHub_Crypto::parse_secret_key( $priv );
                    if ( is_wp_error( $kp ) ) {
                        self::redirect_notice( 'apps_keys', 'error', $kp->get_error_message(), $target_id );
                    }
                    EMSLM_AppHub_Crypto::store_new_keypair( $target_id, $kp, 'کلید خصوصی ایمپورت‌شده', 'manifest_privkey' );
                } elseif ( $key_md === 'generate_new' ) {
                    $kp = EMSLM_AppHub_Crypto::generate_keypair();
                    if ( ! is_wp_error( $kp ) ) {
                        EMSLM_AppHub_Crypto::store_new_keypair( $target_id, $kp, 'کلید تولیدشده خودکار Ed25519', 'generated' );
                    }
                } elseif ( $pub !== '' && stripos( $pub, 'UNSET_' ) !== 0 ) {
                    $norm = EMSLM_AppHub_Crypto::normalize_public_key( $pub );
                    if ( ! is_wp_error( $norm ) ) {
                        EMSLM_AppHub_Crypto::store_new_keypair( $target_id, array(
                            'public_hex'  => $norm['public_hex'],
                            'public_b64'  => $norm['public_b64'],
                            'private_b64' => '',
                        ), 'کلید عمومی استخراج‌شده از مانیفست', 'manifest_public' );
                    }
                }

                // Import JSON plans if present in parsed transient
                $parsed = get_transient( 'emslm_apphub_parsed_' . get_current_user_id() );
                if ( is_array( $parsed ) && ! empty( $parsed['plans'] ) ) {
                    $t_plans = EMSLM_AppHub_DB::table( 'app_plans' );
                    foreach ( $parsed['plans'] as $idx => $pl ) {
                        $ex_p = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_plans} WHERE app_id = %d AND plan_slug = %s LIMIT 1", $target_id, $pl['plan_slug'] ) );
                        if ( ! $ex_p ) {
                            $wpdb->insert( $t_plans, array(
                                'app_id'                  => $target_id,
                                'plan_slug'               => $pl['plan_slug'],
                                'title'                   => $pl['title'],
                                'license_model'           => $pl['license_model'],
                                'duration_days'           => $pl['duration_days'],
                                'max_devices'             => $pl['max_devices'],
                                'max_transfers'           => $pl['max_transfers'],
                                'transfer_cooldown_hours' => 24,
                                'offline_grace_days'      => $pl['offline_grace_days'],
                                'quota_limit'             => $pl['quota_limit'],
                                'feature_flags_json'      => wp_json_encode( $pl['feature_flags'], JSON_UNESCAPED_UNICODE ),
                                'store_skus_json'         => wp_json_encode( $pl['skus'], JSON_UNESCAPED_UNICODE ),
                                'club_points'             => $pl['club_points'],
                                'price_toman'             => $pl['price_toman'],
                                'sort_order'              => ( $idx + 1 ) * 10,
                                'is_active'               => 1,
                                'created_at'              => $now,
                                'updated_at'              => $now,
                            ) );
                        }
                    }
                }
                delete_transient( 'emslm_apphub_parsed_' . get_current_user_id() );
                self::redirect_notice( 'apps_keys', 'success', sprintf( 'اپلیکیشن «%s» با موفقیت ثبت/به‌روزرسانی شد.', $name ), $target_id );
                break;

            case 'save_app_manual':
                $slug = sanitize_title( wp_unslash( $_POST['app_slug'] ?? '' ) );
                if ( $slug === '' || $slug === 'epic-managing-system' ) {
                    self::redirect_notice( 'apps_keys', 'error', 'اسلاگ نامعتبر است.', $app_id );
                }
                $t_apps = EMSLM_AppHub_DB::table( 'apps' );
                $old    = $app_id > 0 ? EMSLM_AppHub_Engine::get_app_by_slug_or_id( $app_id ) : null;
                $old_ch = $old ? ( json_decode( (string) $old['channels_config_json'], true ) ?: array() ) : array();

                $bazaar_refresh = trim( (string) wp_unslash( $_POST['bazaar_refresh_token'] ?? '' ) );
                $bazaar_ref_enc = $bazaar_refresh !== ''
                    ? EMSLM_AppHub_Crypto::seal_private_key( $bazaar_refresh )
                    : ( $old_ch['CAFE_BAZAAR']['api_refresh_token_enc'] ?? '' );

                $channels = array(
                    'DIRECT_WEBSITE' => array( 'enabled' => ! empty( $_POST['ch_direct'] ) ),
                    'CAFE_BAZAAR'    => array(
                        'enabled'               => ! empty( $_POST['ch_bazaar'] ),
                        'rsa_public_key'        => trim( (string) wp_unslash( $_POST['bazaar_rsa_pub'] ?? '' ) ),
                        'api_client_id'         => sanitize_text_field( wp_unslash( $_POST['bazaar_client_id'] ?? '' ) ),
                        'api_client_secret'     => trim( (string) wp_unslash( $_POST['bazaar_client_secret'] ?? '' ) ) ?: ( $old_ch['CAFE_BAZAAR']['api_client_secret'] ?? '' ),
                        'api_refresh_token_enc' => $bazaar_ref_enc,
                        'require_server_api'    => ! empty( $_POST['bazaar_require_api'] ),
                    ),
                    'MYKET'          => array( 'enabled' => ! empty( $_POST['ch_myket'] ), 'rsa_public_key' => trim( (string) wp_unslash( $_POST['myket_rsa_pub'] ?? '' ) ) ),
                    'GOOGLE_PLAY'    => array( 'enabled' => ! empty( $_POST['ch_gplay'] ) ),
                    'ENTERPRISE_B2B' => array( 'enabled' => ! empty( $_POST['ch_b2b'] ) ),
                );
                $security = array(
                    'rate_limit_per_min'      => max( 5, (int) ( $_POST['rate_limit_per_min'] ?? 60 ) ),
                    'enforce_replay_window'   => max( 30, (int) ( $_POST['enforce_replay_window'] ?? 300 ) ),
                    'hwm_tolerance_seconds'   => max( 10, (int) ( $_POST['hwm_tolerance_seconds'] ?? 120 ) ),
                    'require_signed_response' => ! empty( $_POST['require_signed_response'] ),
                );
                $status = sanitize_key( wp_unslash( $_POST['status'] ?? 'active' ) );
                if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
                    $status = 'active';
                }
                $data = array(
                    'app_slug'             => $slug,
                    'app_name'             => sanitize_text_field( wp_unslash( $_POST['app_name'] ?? $slug ) ),
                    'package_name'         => sanitize_text_field( wp_unslash( $_POST['package_name'] ?? '' ) ),
                    'description'          => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
                    'default_channel'      => strtoupper( sanitize_key( wp_unslash( $_POST['default_channel'] ?? 'DIRECT_WEBSITE' ) ) ),
                    'api_base_url'         => esc_url_raw( wp_unslash( $_POST['api_base_url'] ?? home_url() ) ),
                    'token_prefix'         => sanitize_text_field( wp_unslash( $_POST['token_prefix'] ?? 'ELM-V1' ) ),
                    'channels_config_json' => wp_json_encode( $channels, JSON_UNESCAPED_UNICODE ),
                    'security_config_json' => wp_json_encode( $security, JSON_UNESCAPED_UNICODE ),
                    'manifest_raw'         => (string) wp_unslash( $_POST['manifest_raw'] ?? ( $old['manifest_raw'] ?? '' ) ),
                    'status'               => $status,
                    'updated_at'           => current_time( 'mysql' ),
                );
                if ( $old ) {
                    $wpdb->update( $t_apps, $data, array( 'id' => $app_id ) );
                    $target_id = $app_id;
                } else {
                    $data['created_at'] = current_time( 'mysql' );
                    $wpdb->insert( $t_apps, $data );
                    $target_id = (int) $wpdb->insert_id;
                }
                self::redirect_notice( 'apps_keys', 'success', 'تنظیمات کامل اپلیکیشن، مانیفست و کانال‌های توزیع ذخیره شد.', $target_id );
                break;

            case 'key_action':
                $kmode = sanitize_key( wp_unslash( $_POST['kmode'] ?? 'generate' ) );
                if ( $app_id <= 0 ) {
                    self::redirect_notice( 'apps_keys', 'error', 'ابتدا یک اپ انتخاب کنید.' );
                }
                if ( $kmode === 'import_secret' ) {
                    $kp = EMSLM_AppHub_Crypto::parse_secret_key( wp_unslash( $_POST['secret_input'] ?? '' ) );
                    if ( is_wp_error( $kp ) ) {
                        self::redirect_notice( 'apps_keys', 'error', $kp->get_error_message(), $app_id );
                    }
                    $res = EMSLM_AppHub_Crypto::store_new_keypair( $app_id, $kp, 'کلید خصوصی ایمپورت‌شده', 'manual_import' );
                    self::redirect_notice( 'apps_keys', 'success', 'کلید خصوصی Ed25519 تایید و با نسخه کلید #' . $res['key_version'] . ' ثبت شد.', $app_id );
                } else {
                    $kp = EMSLM_AppHub_Crypto::generate_keypair();
                    if ( is_wp_error( $kp ) ) {
                        self::redirect_notice( 'apps_keys', 'error', $kp->get_error_message(), $app_id );
                    }
                    $res = EMSLM_AppHub_Crypto::store_new_keypair( $app_id, $kp, 'جفت‌کلید تازه تولیدشده Ed25519', 'generated' );
                    self::redirect_notice( 'apps_keys', 'success', 'جفت‌کلید جدید Ed25519 (نسخه #' . $res['key_version'] . ') تولید و فعال شد.', $app_id );
                }
                break;

            case 'save_plan':
                if ( $app_id <= 0 ) {
                    self::redirect_notice( 'plans_wc', 'error', 'اپلیکیشن انتخاب نشده است.' );
                }
                $flags = array_filter( array_map( 'trim', explode( ',', (string) wp_unslash( $_POST['feature_flags_csv'] ?? '' ) ) ) );
                $fmap  = array();
                foreach ( $flags as $fl ) {
                    $k = sanitize_text_field( $fl );
                    if ( $k !== '' ) {
                        $fmap[ $k ] = true;
                    }
                }
                $skus = array(
                    'CAFE_BAZAAR' => sanitize_text_field( wp_unslash( $_POST['sku_bazaar'] ?? '' ) ),
                    'MYKET'       => sanitize_text_field( wp_unslash( $_POST['sku_myket'] ?? '' ) ),
                    'GOOGLE_PLAY' => sanitize_text_field( wp_unslash( $_POST['sku_gplay'] ?? '' ) ),
                );
                $saved_plan = EMSLM_AppHub_Engine::save_plan( $app_id, array(
                    'id'                      => (int) ( $_POST['plan_id'] ?? 0 ),
                    'plan_slug'               => (string) wp_unslash( $_POST['plan_slug'] ?? 'custom_plan' ),
                    'title'                   => sanitize_text_field( wp_unslash( $_POST['title'] ?? 'پلن جدید' ) ),
                    'license_model'           => sanitize_key( wp_unslash( $_POST['license_model'] ?? 'subscription' ) ),
                    'license_prefix'          => sanitize_text_field( wp_unslash( $_POST['license_prefix'] ?? '' ) ),
                    'store_billing_type'      => sanitize_key( wp_unslash( $_POST['store_billing_type'] ?? 'auto' ) ),
                    'variation_code'          => sanitize_text_field( wp_unslash( $_POST['variation_code'] ?? '' ) ),
                    'badge_text'              => sanitize_text_field( wp_unslash( $_POST['badge_text'] ?? '' ) ),
                    'summary'                 => sanitize_text_field( wp_unslash( $_POST['summary'] ?? '' ) ),
                    'is_recommended'          => ! empty( $_POST['is_recommended'] ) ? 1 : 0,
                    'duration_days'           => max( 1, (int) ( $_POST['duration_days'] ?? 30 ) ),
                    'max_devices'             => max( 1, (int) ( $_POST['max_devices'] ?? 1 ) ),
                    'max_transfers'           => max( 0, (int) ( $_POST['max_transfers'] ?? 2 ) ),
                    'transfer_cooldown_hours' => max( 0, (int) ( $_POST['transfer_cooldown_hours'] ?? 24 ) ),
                    'offline_grace_days'      => max( 0, (int) ( $_POST['offline_grace_days'] ?? 7 ) ),
                    'quota_limit'             => max( 0, (int) ( $_POST['quota_limit'] ?? 0 ) ),
                    'feature_flags'           => $fmap,
                    'store_skus'              => $skus,
                    'club_points'             => max( 0, (int) ( $_POST['club_points'] ?? 0 ) ),
                    'price_toman'             => max( 0, (int) ( $_POST['price_toman'] ?? 0 ) ),
                ) );
                if ( is_wp_error( $saved_plan ) ) {
                    self::redirect_notice( 'plans_wc', 'error', $saved_plan->get_error_message(), $app_id );
                }
                self::redirect_notice( 'plans_wc', 'success', 'پلن با موفقیت ذخیره و به‌صورت دوطرفه با متغیر ووکامرس همگام‌سازی شد.', $app_id );
                break;

            case 'duplicate_plan':
                $res = EMSLM_AppHub_Engine::duplicate_plan( (int) ( $_POST['plan_id'] ?? 0 ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'plans_wc', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice( 'plans_wc', 'success', 'نسخه کپی از پلن با موفقیت ایجاد شد. اکنون می‌توانید آن را ویرایش و به ووکامرس متصل کنید.', $app_id );
                break;

            case 'delete_plan':
                $res = EMSLM_AppHub_Engine::delete_plan( (int) ( $_POST['plan_id'] ?? 0 ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'plans_wc', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice( 'plans_wc', 'success', 'پلن حذف شد (لایسنس‌های صادرشده قبلی محفوظ ماندند).', $app_id );
                break;

            case 'link_existing_wc_product':
                $wc_pid      = (int) ( $_POST['wc_product_id'] ?? 0 );
                $raw_map     = isset( $_POST['var_plan_map'] ) && is_array( $_POST['var_plan_map'] ) ? wp_unslash( $_POST['var_plan_map'] ) : array();
                $var_map     = array();
                foreach ( $raw_map as $vk => $pv ) {
                    $var_map[ (int) $vk ] = (int) $pv;
                }
                $res = EMSLM_AppHub_WC::link_existing_wc_product(
                    $app_id,
                    $wc_pid,
                    $var_map,
                    ! empty( $_POST['convert_to_apphub'] ),
                    ! empty( $_POST['import_unmapped'] ),
                    ! empty( $_POST['create_missing_variations'] )
                );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'plans_wc', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice(
                    'plans_wc',
                    'success',
                    sprintf( 'اتصال دوتایی محصول ووکامرس #%d انجام شد (%d متغیر متصل، %d پلن جدید ایمپورت و %d متغیر جدید ساخته شد).', (int) $res['product_id'], (int) $res['mapped'], (int) $res['imported'], (int) $res['created'] ),
                    $app_id
                );
                break;

            case 'consolidate_ghost_skus':
                $res = EMSLM_AppHub_DB::consolidate_ghostroute_exact_skus( true );
                self::redirect_notice(
                    'plans_wc',
                    'success',
                    sprintf( 'ادغام پلن‌های Epic Ghost GPS با ۴ شناسه دقیق کافه‌بازار انجام شد (بروزرسانی: %d، افزوده: %d، تجمیع تکراری: %d).', (int) ( $res['updated'] ?? 0 ), (int) ( $res['inserted'] ?? 0 ), (int) ( $res['merged'] ?? 0 ) ),
                    $app_id
                );
                break;

            case 'sync_wc_product':
                $mode = sanitize_key( wp_unslash( $_POST['wc_mode'] ?? 'variable' ) );
                $res  = EMSLM_AppHub_WC::sync_wc_product_for_app( $app_id, $mode );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'plans_wc', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice( 'plans_wc', 'success', 'محصولات ووکامرس (' . $mode . ') با موفقیت ایجاد و به پلن‌های اپ متصل شدند.', $app_id );
                break;

            case 'import_product_package':
                $raw    = '';
                $preset = sanitize_key( wp_unslash( $_POST['load_preset'] ?? '' ) );
                if ( $preset === 'epic_ghost_gps' ) {
                    $raw = EMSLM_AppHub_Product_Package::get_ghostroute_product_package_array();
                } elseif ( $preset === 'epic_music_player' ) {
                    $raw = EMSLM_AppHub_Product_Package::get_music_player_product_package_array();
                } elseif ( ! empty( $_FILES['package_json_file']['tmp_name'] ) && is_uploaded_file( $_FILES['package_json_file']['tmp_name'] ) ) {
                    $raw = (string) file_get_contents( $_FILES['package_json_file']['tmp_name'] );
                } else {
                    $raw = (string) wp_unslash( $_POST['package_json_raw'] ?? '' );
                }
                $res = EMSLM_AppHub_Product_Package::import_package( $raw, $app_id, true );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'plans_wc', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice(
                    'plans_wc',
                    'success',
                    sprintf(
                        'بسته یکپارچه «%s» ایمپورت شد (%d پلن + محصول متغیر AppHub با شناسه #%d ساخته/به‌روزرسانی شد).',
                        $res['app_name'],
                        (int) $res['plan_count'],
                        (int) $res['wc_product_id']
                    ),
                    (int) $res['app_id']
                );
                break;

            case 'issue_license':
                $res = EMSLM_AppHub_Engine::issue_license( array(
                    'app_id'         => $app_id,
                    'plan_id'        => (int) ( $_POST['plan_id'] ?? 0 ),
                    'wp_user_id'     => (int) ( $_POST['wp_user_id'] ?? 0 ),
                    'customer_email' => sanitize_email( wp_unslash( $_POST['customer_email'] ?? '' ) ),
                    'customer_phone' => sanitize_text_field( wp_unslash( $_POST['customer_phone'] ?? '' ) ),
                    'channel'        => sanitize_text_field( wp_unslash( $_POST['channel'] ?? 'DIRECT_WEBSITE' ) ),
                    'notes'          => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'licenses', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice( 'licenses', 'success', 'لایسنس جدید با سریال ' . $res['serial'] . ' صادر شد.', $app_id );
                break;

            case 'update_license':
                $lic_id = (int) ( $_POST['license_id'] ?? 0 );
                $flags  = array_filter( array_map( 'trim', explode( ',', (string) wp_unslash( $_POST['feature_flags_csv'] ?? '' ) ) ) );
                $fmap   = array();
                foreach ( $flags as $fl ) {
                    $k = sanitize_text_field( $fl );
                    if ( $k !== '' ) {
                        $fmap[ $k ] = true;
                    }
                }
                $res = EMSLM_AppHub_Engine::update_license_admin( $lic_id, array(
                    'plan_id'                 => (int) ( $_POST['plan_id'] ?? 0 ),
                    'license_model'           => sanitize_key( wp_unslash( $_POST['license_model'] ?? 'subscription' ) ),
                    'status'                  => sanitize_key( wp_unslash( $_POST['status'] ?? 'active' ) ),
                    'expires_at'              => sanitize_text_field( wp_unslash( $_POST['expires_at'] ?? '' ) ),
                    'add_days'                => (int) ( $_POST['add_days'] ?? 0 ),
                    'set_lifetime'            => ! empty( $_POST['set_lifetime'] ),
                    'max_devices'             => (int) ( $_POST['max_devices'] ?? 1 ),
                    'max_transfers'           => (int) ( $_POST['max_transfers'] ?? 2 ),
                    'transfers_used'          => (int) ( $_POST['transfers_used'] ?? 0 ),
                    'transfer_cooldown_hours' => (int) ( $_POST['transfer_cooldown_hours'] ?? 24 ),
                    'offline_grace_days'      => (int) ( $_POST['offline_grace_days'] ?? 7 ),
                    'quota_total'             => (int) ( $_POST['quota_total'] ?? 0 ),
                    'quota_used'              => (int) ( $_POST['quota_used'] ?? 0 ),
                    'channel'                 => sanitize_text_field( wp_unslash( $_POST['channel'] ?? 'DIRECT_WEBSITE' ) ),
                    'wp_user_id'              => (int) ( $_POST['wp_user_id'] ?? 0 ),
                    'customer_email'          => sanitize_email( wp_unslash( $_POST['customer_email'] ?? '' ) ),
                    'customer_phone'          => sanitize_text_field( wp_unslash( $_POST['customer_phone'] ?? '' ) ),
                    'feature_flags'           => $fmap,
                    'notes'                   => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
                ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'licenses', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice( 'licenses', 'success', 'تمام مشخصات لایسنس ' . ( $res['serial'] ?? '#' . $lic_id ) . ' ذخیره و توکن Ed25519 مجدداً امضا شد.', $app_id );
                break;

            case 'license_row_action':
                $lic_id = (int) ( $_POST['license_id'] ?? 0 );
                $op     = sanitize_key( wp_unslash( $_POST['op'] ?? '' ) );
                if ( $op === 'reset_transfer' ) {
                    EMSLM_AppHub_Engine::reset_transfer_quota( $lic_id );
                    self::redirect_notice( 'licenses', 'success', 'سهمیه انتقال و دوره انتظار این لایسنس ریست شد.', $app_id );
                } elseif ( $op === 'renew_30' ) {
                    EMSLM_AppHub_Engine::renew_license( $lic_id, 30 );
                    self::redirect_notice( 'licenses', 'success', 'اعتبار لایسنس ۳۰ روز تمدید و بازامضا شد.', $app_id );
                } elseif ( $op === 'revoke' ) {
                    EMSLM_AppHub_Engine::revoke_license( $lic_id, sanitize_text_field( wp_unslash( $_POST['reason'] ?? 'ابطال دستی توسط مدیر' ) ) );
                    self::redirect_notice( 'licenses', 'success', 'لایسنس باطل شد و به فهرست CRL اضافه گردید.', $app_id );
                }
                break;

            case 'save_release':
                $t_rel = EMSLM_AppHub_DB::table( 'app_releases' );
                $wpdb->insert( $t_rel, array(
                    'app_id'                     => $app_id,
                    'channel'                    => strtoupper( sanitize_key( wp_unslash( $_POST['channel'] ?? 'DIRECT_WEBSITE' ) ) ),
                    'version_code'               => max( 1, (int) ( $_POST['version_code'] ?? 1 ) ),
                    'version_name'               => sanitize_text_field( wp_unslash( $_POST['version_name'] ?? '1.0.0' ) ),
                    'min_supported_version_code' => max( 1, (int) ( $_POST['min_supported_version_code'] ?? 1 ) ),
                    'is_forced'                  => ! empty( $_POST['is_forced'] ) ? 1 : 0,
                    'download_url'               => esc_url_raw( wp_unslash( $_POST['download_url'] ?? '' ) ),
                    'sha256'                     => sanitize_text_field( wp_unslash( $_POST['sha256'] ?? '' ) ),
                    'changelog'                  => sanitize_textarea_field( wp_unslash( $_POST['changelog'] ?? '' ) ),
                    'is_active'                  => 1,
                    'released_at'                => current_time( 'mysql' ),
                    'created_at'                 => current_time( 'mysql' ),
                ) );
                self::redirect_notice( 'releases_crl', 'success', 'نسخه انتشار جدید برای اپ ثبت شد.', $app_id );
                break;

            case 'create_backup':
                $pass = (string) wp_unslash( $_POST['backup_password'] ?? '' );
                $lbl  = sanitize_text_field( wp_unslash( $_POST['backup_label'] ?? 'apphub-manual' ) );
                $res  = EMSLM_AppHub_Backup::create_backup( $lbl, $pass );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'backup_migrate', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice( 'backup_migrate', 'success', 'بکاپ مستقل AppHub با نام ' . $res['filename'] . ' ایجاد شد.', $app_id );
                break;

            case 'restore_backup':
                if ( empty( $_FILES['backup_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['backup_file']['tmp_name'] ) ) {
                    self::redirect_notice( 'backup_migrate', 'error', 'فایل بکاپ انتخاب نشده است.', $app_id );
                }
                $raw   = (string) file_get_contents( $_FILES['backup_file']['tmp_name'] );
                $pass  = (string) wp_unslash( $_POST['restore_password'] ?? '' );
                $merge = ! empty( $_POST['merge_duplicate_plans'] );
                $res   = EMSLM_AppHub_Backup::restore_from_json_string( $raw, $pass, $merge );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'backup_migrate', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice( 'backup_migrate', 'success', 'بازیابی مستقل AppHub با موفقیت انجام شد.', $app_id );
                break;

            case 'run_legacy_migration':
                $res = EMSLM_AppHub_Migration::run_import( sanitize_title( wp_unslash( $_POST['only_slug'] ?? '' ) ) );
                if ( is_wp_error( $res ) ) {
                    self::redirect_notice( 'backup_migrate', 'error', $res->get_error_message(), $app_id );
                }
                self::redirect_notice( 'backup_migrate', 'success', sprintf( 'مهاجرت غیرتخریبی انجام شد: %d اپلیکیشن و %d لایسنس ایمپورت شدند.', $res['apps'], $res['licenses'] ), $app_id );
                break;
        }
    }

    private static function handle_download( $dl ) {
        global $wpdb;
        $app_id = (int) ( $_GET['app_id'] ?? 0 );
        if ( $dl === 'licenses_xlsx' ) {
            $t_lics = EMSLM_AppHub_DB::table( 'app_licenses' );
            $t_apps = EMSLM_AppHub_DB::table( 'apps' );
            $where  = $app_id > 0 ? $wpdb->prepare( 'WHERE l.app_id = %d', $app_id ) : '';
            $rows   = $wpdb->get_results( "SELECT l.id, a.app_slug, l.serial, l.license_key, l.channel, l.license_model, l.status, l.max_devices, l.transfers_used, l.customer_email, l.issued_at, l.expires_at FROM {$t_lics} l LEFT JOIN {$t_apps} a ON a.id = l.app_id {$where} ORDER BY l.id DESC", ARRAY_A );
            EMSLM_XLSX::stream_xlsx( 'apphub-licenses-' . gmdate( 'Ymd' ) . '.xlsx', 'AppHub Licenses', array( 'ID', 'App Slug', 'Serial', 'License Key', 'Channel', 'Model', 'Status', 'Max Devices', 'Transfers', 'Email', 'Issued At', 'Expires At' ), is_array( $rows ) ? $rows : array() );
        } elseif ( $dl === 'audit_xlsx' ) {
            $t_aud = EMSLM_AppHub_DB::table( 'app_audit' );
            $rows  = $wpdb->get_results( "SELECT id, app_id, actor_user_id, action, target_type, target_id, created_at FROM {$t_aud} ORDER BY id DESC LIMIT 1000", ARRAY_A );
            EMSLM_XLSX::stream_xlsx( 'apphub-audit-' . gmdate( 'Ymd' ) . '.xlsx', 'AppHub Audit', array( 'ID', 'App ID', 'Actor UID', 'Action', 'Target', 'Target ID', 'Created At' ), is_array( $rows ) ? $rows : array() );
        } elseif ( $dl === 'env_file' && $app_id > 0 ) {
            $app = EMSLM_AppHub_Engine::get_app_by_slug_or_id( $app_id );
            $key = EMSLM_AppHub_Crypto::get_active_key( $app_id );
            $ch  = sanitize_text_field( wp_unslash( $_GET['ch'] ?? '' ) );
            if ( $app ) {
                while ( ob_get_level() > 0 ) {
                    ob_end_clean();
                }
                header( 'Content-Type: text/plain; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename=".env.' . sanitize_file_name( $app['app_slug'] ) . '.example"' );
                echo EMSLM_AppHub_Manifest::generate_env_output( $app, $key, $ch );
                exit;
            }
        } elseif ( $dl === 'package_json' ) {
            $pkg   = EMSLM_AppHub_Product_Package::export_package( $app_id );
            $slug  = sanitize_file_name( (string) ( $pkg['app']['app_slug'] ?? 'apphub-product' ) );
            while ( ob_get_level() > 0 ) {
                ob_end_clean();
            }
            header( 'Content-Type: application/json; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename="' . $slug . '-package-v1.json"' );
            echo wp_json_encode( $pkg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
            exit;
        } elseif ( $dl === 'plain_backup' ) {
            $json = EMSLM_AppHub_Backup::export_plain_json_string();
            while ( ob_get_level() > 0 ) {
                ob_end_clean();
            }
            header( 'Content-Type: application/json; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename="apphub-plain-backup-' . gmdate( 'Ymd-His' ) . '.apphub.json"' );
            echo $json;
            exit;
        } elseif ( $dl === 'backup_file' ) {
            $fname = sanitize_file_name( wp_unslash( $_GET['file'] ?? '' ) );
            $path  = trailingslashit( EMSLM_AppHub_Backup::get_backup_dir() ) . $fname;
            if ( $fname !== '' && file_exists( $path ) ) {
                while ( ob_get_level() > 0 ) {
                    ob_end_clean();
                }
                header( 'Content-Type: application/json; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename="' . $fname . '"' );
                readfile( $path );
                exit;
            }
        }
    }
}

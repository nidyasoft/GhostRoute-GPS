<?php
/**
 * Epic SmartConnect UI Layer:
 *  - EMSLM Admin Studio dedicated tab (`tab=smartconnect`) + inline badges/actions inside `tab=licenses`
 *  - WooCommerce My Account Customer Dashboard (Live status, Health Check, IP history, Agent download, Port/Pause, Renewal)
 *  - Dedicated Marketing & Product Showcase Page (`/epic-smartconnect/` + `[emslm_smartconnect_showcase]` shortcode with FAQPage JSON-LD)
 *  - Idempotent WooCommerce Subscription Products & Showcase Page Provisioning
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_SmartConnect_UI {

    public static function init() {
        add_shortcode( 'emslm_smartconnect_showcase', array( __CLASS__, 'render_marketing_showcase' ) );
        add_action( 'wp_ajax_emslm_sc_submit_lead', array( __CLASS__, 'ajax_submit_consult_lead' ) );
        add_action( 'wp_ajax_nopriv_emslm_sc_submit_lead', array( __CLASS__, 'ajax_submit_consult_lead' ) );
    }

    /**
     * Provisions/syncs WooCommerce subscription products for SmartConnect plans + /epic-smartconnect/ marketing page (idempotent).
     */
    public static function ensure_wc_products_and_page() {
        $stats = array( 'products' => 0, 'page_id' => 0 );

        // 1. Provision Marketing Page `/epic-smartconnect/`
        $page = get_page_by_path( 'epic-smartconnect' );
        if ( ! $page ) {
            $pid = wp_insert_post( array(
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => 'Epic SmartConnect — دروازه اتصال هوشمند و SSL دائمی بدون IP ثابت',
                'post_name'    => 'epic-smartconnect',
                'post_content' => '[emslm_smartconnect_showcase]',
            ) );
            if ( $pid && ! is_wp_error( $pid ) ) {
                $stats['page_id'] = (int) $pid;
            }
        } else {
            $stats['page_id'] = (int) $page->ID;
        }

        // 2. Provision WooCommerce Subscription Products for each paid plan
        if ( ! class_exists( 'WC_Product_Simple' ) ) {
            return $stats;
        }
        $plans = EMSLM_SmartConnect::get_plans();
        foreach ( $plans as $slug => $plan ) {
            if ( ! empty( $plan['isTrial'] ) ) {
                continue;
            }
            $existing = get_posts( array(
                'post_type'      => 'product',
                'post_status'    => array( 'publish', 'draft', 'private' ),
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array( 'key' => '_emslm_item_kind', 'value' => 'smartconnect' ),
                    array( 'key' => '_emslm_item_slug', 'value' => $slug ),
                ),
            ) );
            $prod_id = ! empty( $existing ) ? (int) $existing[0] : 0;
            $prod = $prod_id > 0 ? wc_get_product( $prod_id ) : new WC_Product_Simple();
            if ( ! $prod ) {
                $prod = new WC_Product_Simple();
            }
            if ( $prod_id === 0 ) {
                $is_307 = ( ( $plan['routingMode'] ?? '' ) === 'instant_307' );
                $short_desc = $is_307
                    ? 'اتصال دائمی سرور داخلی با آی‌پی پویا بدون محدودیت ترافیک! ریدایرکت لحظه‌ای HTTP 307 با پشتیبانی کامل WebSocket، تماس زنده LiveKit، انتقال فایل حجیم، پایش ۱۰ ثانیه‌ای و اتصال مجدد خودکار بدون خروج از حساب.'
                    : 'اتصال دائمی و امن سرور داخلی با آی‌پی پویا روی دامنه yektap.ir با SSL سبز معتبر، مخفی‌سازی کامل IP دفتر، احراز هویت HMAC-SHA256، امکان سوییچ به ریدایرکت 307 و سهمیه ترافیک پروکسی ' . (int) $plan['quotaGb'] . ' گیگابایت ماهانه.';
                $prod->set_name( $plan['titleFa'] );
                $prod->set_slug( 'epic-smartconnect-' . str_replace( '_', '-', $slug ) );
                $prod->set_status( 'publish' );
                $prod->set_virtual( true );
                $prod->set_regular_price( (string) (int) $plan['priceToman'] );
                $prod->set_short_description( $short_desc );
                $prod->set_description( '[emslm_smartconnect_showcase]' );
                $prod_id = $prod->save();
            } else {
                // Smart Sync: NEVER overwrite manual WooCommerce prices or order history on existing products!
                update_post_meta( $prod_id, '_emslm_version', EMSLM_VERSION );
            }
            if ( $prod_id > 0 ) {
                update_post_meta( $prod_id, '_emslm_item_kind', 'smartconnect' );
                update_post_meta( $prod_id, '_emslm_item_slug', $slug );
                update_post_meta( $prod_id, '_emslm_duration_days', (int) $plan['days'] );
                update_post_meta( $prod_id, '_emslm_traffic_quota_gb', (int) $plan['quotaGb'] );
                update_post_meta( $prod_id, '_emslm_routing_mode', (string) ( $plan['routingMode'] ?? 'reverse_proxy' ) );
                $stats['products']++;
            }
        }
        return $stats;
    }

    public static function get_wc_product_id_for_plan( $plan_slug ) {
        $ids = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => array(
                array( 'key' => '_emslm_item_kind', 'value' => 'smartconnect' ),
                array( 'key' => '_emslm_item_slug', 'value' => sanitize_key( (string) $plan_slug ) ),
            ),
        ) );
        return ! empty( $ids ) ? (int) $ids[0] : 0;
    }

    /* ---------------------------------------------------------------------
     * Inline SmartConnect Cell Inside `tab=licenses`
     * ------------------------------------------------------------------- */

    public static function render_license_row_cell( array $license, $tunnel ) {
        $page_slug = EMSLM_Admin::PAGE_SLUG;
        if ( is_array( $tunnel ) ) {
            $url = EMSLM_SmartConnect::get_tunnel_url( $tunnel['slug'] );
            $hb  = ! empty( $tunnel['last_heartbeat_at'] ) ? strtotime( $tunnel['last_heartbeat_at'] ) : 0;
            $online = $hb > 0 && ( current_time( 'timestamp' ) - $hb ) <= 120;
            $st_tag = $tunnel['status'] === 'active'
                ? ( $online ? '<span class="emslm-tag emslm-tag-ok">آنلاین</span>' : '<span class="emslm-tag emslm-tag-blue">فعال (در انتظار Agent)</span>' )
                : '<span class="emslm-tag emslm-tag-warn">' . esc_html( $tunnel['status'] ) . '</span>';
            $rm = ! empty( $tunnel['routing_mode'] ) ? (string) $tunnel['routing_mode'] : 'reverse_proxy';
            $rm_badge = $rm === 'instant_307'
                ? '<span class="emslm-tag emslm-tag-ok" style="font-size:10px;">307 نامحدود</span>'
                : '<span class="emslm-tag emslm-tag-blue" style="font-size:10px;">پروکسی HTTPS</span>';
            echo '<div style="margin-top:6px;padding:6px 8px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;font-size:11px;">';
            echo '<div style="display:flex;justify-content:space-between;align-items:center;gap:4px;"><strong>SmartConnect:</strong> ' . $st_tag . ' ' . $rm_badge . '</div>';
            echo '<div dir="ltr" style="font-family:monospace;font-size:10.5px;margin-top:3px;word-break:break-all;"><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( '/' . $tunnel['slug'] . '/' ) . '</a></div>';
            if ( (int) $tunnel['cgnat_detected'] === 1 ) {
                echo '<div style="margin-top:3px;"><span class="emslm-tag emslm-tag-err">هشدار CGNAT</span></div>';
            }
            echo '<div style="margin-top:4px;"><a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="' . esc_url( add_query_arg( array( 'page' => $page_slug, 'tab' => 'smartconnect', 'focus' => (int) $tunnel['id'] ), admin_url( 'admin.php' ) ) ) . '">مدیریت دروازه</a></div>';
            echo '</div>';
            return;
        }
        ?>
        <form method="post" style="margin-top:6px;">
            <?php wp_nonce_field( 'emslm_act_sc_create_tunnel', 'emslm_nonce' ); ?>
            <input type="hidden" name="emslm_action" value="sc_create_tunnel">
            <input type="hidden" name="return_tab" value="licenses">
            <input type="hidden" name="license_id" value="<?php echo (int) $license['id']; ?>">
            <input type="hidden" name="customer_id" value="<?php echo (int) $license['customer_id']; ?>">
            <input type="hidden" name="label" value="<?php echo esc_attr( 'دروازه ' . ( $license['company_name'] ?: $license['serial'] ) ); ?>">
            <input type="hidden" name="plan_slug" value="org_monthly">
            <input type="hidden" name="internal_port" value="8443">
            <button type="submit" class="emslm-btn emslm-btn-teal emslm-btn-sm" title="ایجاد آدرس اختصاصی SmartConnect برای این لایسنس">+ فعال‌سازی SmartConnect</button>
        </form>
        <?php
    }

    /* ---------------------------------------------------------------------
     * EMSLM Admin Dedicated Tab (`tab=smartconnect`)
     * ------------------------------------------------------------------- */

    public static function render_admin_tab() {
        global $wpdb;
        $stats = EMSLM_SmartConnect::get_dashboard_stats();
        $plans = EMSLM_SmartConnect::get_plans();
        $t_tun = EMSLM_DB::table( 'smartconnect_tunnels' );
        $t_iph = EMSLM_DB::table( 'smartconnect_ip_history' );
        $t_evt = EMSLM_DB::table( 'smartconnect_events' );
        $t_lic = EMSLM_DB::table( 'licenses' );
        $t_cus = EMSLM_DB::table( 'customers' );

        $tunnels   = $wpdb->get_results( "SELECT sc.*, l.serial AS lic_serial, c.company_name, c.full_name FROM {$t_tun} sc LEFT JOIN {$t_lic} l ON l.id = sc.license_id LEFT JOIN {$t_cus} c ON c.id = sc.customer_id ORDER BY sc.id DESC LIMIT 100", ARRAY_A );
        $licenses  = $wpdb->get_results( "SELECT l.id, l.serial, l.customer_id, c.company_name, c.full_name FROM {$t_lic} l LEFT JOIN {$t_cus} c ON c.id = l.customer_id WHERE l.status != 'revoked' ORDER BY l.id DESC LIMIT 100", ARRAY_A );
        $customers = $wpdb->get_results( "SELECT id, full_name, company_name, wp_user_id FROM {$t_cus} ORDER BY id DESC LIMIT 100", ARRAY_A );
        $ip_hist   = $wpdb->get_results( "SELECT h.*, sc.tunnel_uid, sc.slug FROM {$t_iph} h LEFT JOIN {$t_tun} sc ON sc.id = h.tunnel_id ORDER BY h.id DESC LIMIT 30", ARRAY_A );
        $events    = $wpdb->get_results( "SELECT e.*, sc.tunnel_uid FROM {$t_evt} e LEFT JOIN {$t_tun} sc ON sc.id = e.tunnel_id ORDER BY e.id DESC LIMIT 35", ARRAY_A );
        $page_url  = home_url( '/epic-smartconnect/' );
        ?>
        <div class="emslm-kpi-grid">
            <div class="emslm-kpi" style="--kpi-color:#2563eb;"><div class="emslm-kpi-label">کل دروازه‌های SmartConnect</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $stats['total'] ) ); ?></div><div class="emslm-kpi-sub">فعال: <?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $stats['active'] ) ); ?></div></div>
            <div class="emslm-kpi" style="--kpi-color:#059669;"><div class="emslm-kpi-label">سرورهای آنلاین لحظه‌ای</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $stats['online'] ) ); ?></div><div class="emslm-kpi-sub">پالس کمتر از ۲ دقیقه</div></div>
            <div class="emslm-kpi" style="--kpi-color:#d97706;"><div class="emslm-kpi-label">در مهلت ارفاقی ۳ روزه</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $stats['grace'] ) ); ?></div><div class="emslm-kpi-sub">نیازمند یادآوری تمدید</div></div>
            <div class="emslm-kpi" style="--kpi-color:#e11d48;"><div class="emslm-kpi-label">هشدار CGNAT / NAT</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $stats['cgnat'] ) ); ?></div><div class="emslm-kpi-sub">نیازمند آی‌پی عمومی ISP</div></div>
            <div class="emslm-kpi" style="--kpi-color:#7c3aed;"><div class="emslm-kpi-label">ترافیک ماه جاری</div><div class="emslm-kpi-val"><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $stats['traffic_gb'] ) ); ?> GB</div><div class="emslm-kpi-sub">پروکسی Streaming HTTPS</div></div>
        </div>

        <div class="emslm-grid-2">
            <!-- Create New SmartConnect Gateway -->
            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>صدور دروازه اتصال هوشمند جدید (Epic SmartConnect)</h2>
                        <p class="emslm-card-desc">ایجاد مسیر تصادفی امن (<code>/epic-c-xxxxxxxx/</code>) با کلید HMAC-SHA256 یکتا برای لایسنس اپیک یا هر وب‌اپلیکیشن مستقل</p>
                    </div>
                </div>
                <form method="post" style="display:grid;gap:10px;">
                    <?php wp_nonce_field( 'emslm_act_sc_create_tunnel', 'emslm_nonce' ); ?>
                    <input type="hidden" name="emslm_action" value="sc_create_tunnel">
                    <input type="hidden" name="return_tab" value="smartconnect">

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <div>
                            <label>عنوان سازمان / سرویس</label>
                            <input type="text" name="label" required placeholder="مثلاً: سرور مرکزی شرکت رایحه گستر" style="width:100%;">
                        </div>
                        <div>
                            <label>نوع اپلیکیشن مقصد</label>
                            <select name="app_kind" style="width:100%;">
                                <option value="epic">سیستم مدیریتی اپیک (Agent داخلی سرور)</option>
                                <option value="standalone_web">وب‌اپلیکیشن مستقل (Agent ویندوز/لینوکس)</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <div>
                            <label>اتصال به لایسنس سازمانی (اختیاری)</label>
                            <select name="license_id" style="width:100%;">
                                <option value="0">— مستقل (بدون اتصال به لایسنس) —</option>
                                <?php foreach ( $licenses as $lic ) : ?>
                                    <option value="<?php echo (int) $lic['id']; ?>"><?php echo esc_html( $lic['serial'] . ' — ' . ( $lic['company_name'] ?: $lic['full_name'] ?: 'عمومی' ) ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label>مشتری CRM (اختیاری)</label>
                            <select name="customer_id" style="width:100%;">
                                <option value="0">— انتخاب مشتری —</option>
                                <?php foreach ( $customers as $cu ) : ?>
                                    <option value="<?php echo (int) $cu['id']; ?>"><?php echo esc_html( ( $cu['company_name'] ? $cu['company_name'] . ' — ' : '' ) . $cu['full_name'] ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:10px;">
                        <div>
                            <label>پلن اشتراک</label>
                            <select name="plan_slug" style="width:100%;">
                                <?php foreach ( $plans as $pk => $pv ) : ?>
                                    <option value="<?php echo esc_attr( $pk ); ?>"><?php echo esc_html( $pv['shortFa'] . ' (' . number_format( (int) $pv['priceToman'] ) . ' ت)' ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label>حالت مسیریابی (Routing Mode)</label>
                            <select name="routing_mode" style="width:100%;">
                                <option value="reverse_proxy">پروکسی معکوس HTTPS (SSL دائمی)</option>
                                <option value="instant_307">ریدایرکت لحظه‌ای 307 (نامحدود + WS)</option>
                            </select>
                        </div>
                        <div>
                            <label>پورت سرور داخلی</label>
                            <input type="number" name="internal_port" value="8443" min="1" max="65535" style="width:100%;">
                        </div>
                        <div>
                            <label>بازه پایش Agent (ثانیه)</label>
                            <input type="number" name="poll_interval_sec" value="10" min="5" max="60" style="width:100%;">
                        </div>
                    </div>

                    <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;">
                        <input type="checkbox" name="iran_only_geo" value="1"> فعال‌سازی فیلتر جغرافیایی (محدودیت دسترسی فقط به آی‌پی‌های داخل ایران)
                    </label>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="submit" class="emslm-btn emslm-btn-primary">صدور دروازه SmartConnect و کلید HMAC</button>
                    </div>
                </form>
            </div>

            <!-- Marketing Page & WooCommerce Sync Card -->
            <div class="emslm-card">
                <div class="emslm-card-head">
                    <div>
                        <h2>فروش خودکار ووکامرس و صفحه مارکتینگ محصول</h2>
                        <p class="emslm-card-desc">ایجاد خودکار پلن‌های دوگانه اکونومی 307 (۴۰۰ هزار تا ۳.۶ میلیون) و پرو HTTPS (۹۵۰ هزار تا ۱۶ میلیون) + صفحه اختصاصی <code>/epic-smartconnect/</code> بدون بازنویسی قیمت‌های دستی</p>
                    </div>
                </div>
                <div style="display:grid;gap:10px;font-size:13px;">
                    <div style="padding:12px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;">
                        <div><strong>آدرس صفحه فروش و معرفی محصول:</strong> <a href="<?php echo esc_url( $page_url ); ?>" target="_blank" rel="noopener" dir="ltr"><?php echo esc_html( $page_url ); ?></a></div>
                        <div style="margin-top:6px;"><strong>شورت‌کد المنتور/گوتنبرگ:</strong> <code dir="ltr">[emslm_smartconnect_showcase]</code></div>
                        <div style="margin-top:6px;"><strong>اندپوینت‌های امن و Resolver:</strong> <code dir="ltr">/?emslm_api=sc-checkin</code> · <code dir="ltr">/?emslm_api=sc-myip</code> · <code dir="ltr">/epic-c-xxxx/?sc_resolve=1</code></div>
                    </div>
                    <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;">
                        <?php wp_nonce_field( 'emslm_act_sc_provision_wc', 'emslm_nonce' ); ?>
                        <input type="hidden" name="emslm_action" value="sc_provision_wc">
                        <button type="submit" class="emslm-btn emslm-btn-purple">ساخت / همگام‌سازی محصولات اشتراکی ووکامرس و صفحه محصول</button>
                        <a href="<?php echo esc_url( $page_url ); ?>" target="_blank" rel="noopener" class="emslm-btn emslm-btn-ghost">مشاهده صفحه مارکتینگ</a>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tunnels Table -->
        <div class="emslm-card">
            <div class="emslm-card-head">
                <div>
                    <h2>فهرست دروازه‌های اتصال هوشمند مشتریان (<?php echo count( $tunnels ); ?>)</h2>
                    <p class="emslm-card-desc">پایش زنده وضعیت آنلاین، آی‌پی مودم، تشخیص CGNAT، مصرف ترافیک ماهانه، چرخش کلید HMAC و کلید قطع اضطراری (Kill Switch)</p>
                </div>
            </div>
            <div class="emslm-table-wrap">
                <table class="emslm-table">
                    <thead>
                        <tr>
                            <th>شناسه و مسیر امن</th>
                            <th>سازمان / لایسنس</th>
                            <th>وضعیت و آخرین پالس</th>
                            <th>IP مودم و سلامت (CGNAT)</th>
                            <th>کلید HMAC و ترافیک</th>
                            <th>عملیات فوری</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ( empty( $tunnels ) ) : ?>
                        <tr><td colspan="6" style="text-align:center;color:#64748b;padding:24px;">هنوز دروازه SmartConnect صادر نشده است.</td></tr>
                    <?php else : foreach ( $tunnels as $sc ) :
                        $url = EMSLM_SmartConnect::get_tunnel_url( $sc['slug'] );
                        $hb  = ! empty( $sc['last_heartbeat_at'] ) ? strtotime( $sc['last_heartbeat_at'] ) : 0;
                        $online = $hb > 0 && ( current_time( 'timestamp' ) - $hb ) <= max( 90, (int) $sc['poll_interval_sec'] * 4 );
                        $used_gb = round( (int) $sc['traffic_bytes_month'] / ( 1024 * 1024 * 1024 ), 2 );
                        $quota_gb = max( 1, (int) $sc['traffic_quota_gb'] );
                        $pct = min( 100, round( ( $used_gb / $quota_gb ) * 100 ) );
                        $dl_nonce = wp_create_nonce( 'emslm_sc_customer' );
                    ?>
                        <tr>
                            <?php $rm = ! empty( $sc['routing_mode'] ) ? (string) $sc['routing_mode'] : 'reverse_proxy'; ?>
                            <td>
                                <strong><?php echo esc_html( $sc['tunnel_uid'] ); ?></strong>
                                <span class="emslm-tag <?php echo $rm === 'instant_307' ? 'emslm-tag-ok' : 'emslm-tag-blue'; ?>" style="margin-right:4px;"><?php echo $rm === 'instant_307' ? '307 Redirect' : 'HTTPS Proxy'; ?></span>
                                <div style="margin-top:4px;"><span class="emslm-code-chip" dir="ltr"><?php echo esc_html( $url ); ?><button class="emslm-copy-mini" data-emslm-copy="<?php echo esc_attr( $url ); ?>">کپی</button></span></div>
                                <div style="font-size:11px;color:#64748b;margin-top:3px;">پورت <?php echo (int) $sc['internal_port']; ?> · پایش هر <?php echo (int) $sc['poll_interval_sec']; ?> ثانیه · <?php echo esc_html( $rm === 'instant_307' ? 'ترافیک نامحدود' : 'پروکسی SSL' ); ?></div>
                            </td>
                            <td>
                                <strong><?php echo esc_html( $sc['label'] ?: ( $sc['company_name'] ?: $sc['full_name'] ?: 'عمومی' ) ); ?></strong>
                                <div style="font-size:11px;color:#64748b;">
                                    <?php echo $sc['lic_serial'] ? ( 'لایسنس: ' . esc_html( $sc['lic_serial'] ) ) : 'وب‌اپلیکیشن مستقل'; ?>
                                    <?php if ( ! empty( $sc['expires_at'] ) ) : ?> · انقضا: <?php echo esc_html( EMSLM_Calendar::format_dual( $sc['expires_at'], false ) ); ?><?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if ( $sc['status'] === 'active' ) : ?>
                                    <span class="emslm-tag <?php echo $online ? 'emslm-tag-ok' : 'emslm-tag-blue'; ?>"><?php echo $online ? 'آنلاین' : 'فعال (آفلاین)'; ?></span>
                                <?php elseif ( $sc['status'] === 'grace' ) : ?>
                                    <span class="emslm-tag emslm-tag-warn">مهلت ارفاقی (<?php echo EMSLM_SmartConnect::compute_grace_days_left( $sc ); ?> روز)</span>
                                <?php else : ?>
                                    <span class="emslm-tag emslm-tag-err"><?php echo esc_html( $sc['status'] ); ?></span>
                                <?php endif; ?>
                                <div style="font-size:11px;color:#64748b;margin-top:4px;">پالس: <?php echo $hb > 0 ? esc_html( EMSLM_Calendar::format_dual( $sc['last_heartbeat_at'] ) ) : '—'; ?></div>
                                <div style="font-size:11px;color:#64748b;">پینگ: <?php echo (int) $sc['avg_latency_ms']; ?>ms · ایران: <?php echo (int) $sc['iran_only_geo'] === 1 ? 'فقط ایران' : 'آزاد'; ?></div>
                            </td>
                            <td>
                                <code dir="ltr"><?php echo esc_html( $sc['current_ip'] ?: '—' ); ?></code>
                                <?php if ( ! empty( $sc['ip_source'] ) ) : ?><span class="emslm-tag emslm-tag-blue" style="margin-right:4px;"><?php echo esc_html( $sc['ip_source'] ); ?></span><?php endif; ?>
                                <?php if ( (int) $sc['cgnat_detected'] === 1 ) : ?>
                                    <div style="margin-top:4px;"><span class="emslm-tag emslm-tag-err">هشدار CGNAT!</span></div>
                                    <div style="font-size:10.5px;color:#b91c1c;margin-top:2px;"><?php echo esc_html( $sc['cgnat_reason'] ); ?></div>
                                <?php endif; ?>
                                <?php if ( ! empty( $sc['pinned_cert_sha256'] ) ) : ?>
                                    <div style="font-size:10px;color:#0f766e;margin-top:3px;" dir="ltr">TLS Pin: <?php echo esc_html( substr( $sc['pinned_cert_sha256'], 0, 14 ) ); ?>...</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="emslm-code-chip" dir="ltr"><?php echo esc_html( substr( $sc['hmac_secret'], 0, 14 ) . '…' ); ?><button class="emslm-copy-mini" data-emslm-copy="<?php echo esc_attr( $sc['hmac_secret'] ); ?>">کپی کلید</button></span>
                                <div style="font-size:11px;margin-top:5px;">ترافیک: <strong><?php echo esc_html( $used_gb . ' / ' . $quota_gb ); ?> GB</strong> (<?php echo (int) $pct; ?>%)</div>
                                <div style="height:5px;border-radius:99px;background:#e2e8f0;overflow:hidden;margin-top:3px;"><div style="width:<?php echo (int) $pct; ?>%;height:100%;background:#2563eb;"></div></div>
                            </td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:5px;">
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field( 'emslm_act_sc_health_check', 'emslm_nonce' ); ?>
                                        <input type="hidden" name="emslm_action" value="sc_health_check">
                                        <input type="hidden" name="tunnel_id" value="<?php echo (int) $sc['id']; ?>">
                                        <button type="submit" class="emslm-btn emslm-btn-teal emslm-btn-sm">تست سلامت</button>
                                    </form>
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field( 'emslm_act_sc_rotate_secret', 'emslm_nonce' ); ?>
                                        <input type="hidden" name="emslm_action" value="sc_rotate_secret">
                                        <input type="hidden" name="tunnel_id" value="<?php echo (int) $sc['id']; ?>">
                                        <button type="submit" class="emslm-btn emslm-btn-amber emslm-btn-sm" data-emslm-confirm="کلید HMAC جدید جایگزین شود؟ باید کلید جدید در سرور مشتری ثبت گردد.">چرخش کلید</button>
                                    </form>
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field( 'emslm_act_sc_set_routing_mode', 'emslm_nonce' ); ?>
                                        <input type="hidden" name="emslm_action" value="sc_set_routing_mode">
                                        <input type="hidden" name="tunnel_id" value="<?php echo (int) $sc['id']; ?>">
                                        <input type="hidden" name="routing_mode" value="<?php echo ( ( $sc['routing_mode'] ?? 'reverse_proxy' ) === 'instant_307' ) ? 'reverse_proxy' : 'instant_307'; ?>">
                                        <button type="submit" class="emslm-btn emslm-btn-ghost emslm-btn-sm"><?php echo ( ( $sc['routing_mode'] ?? 'reverse_proxy' ) === 'instant_307' ) ? 'سوییچ به پروکسی HTTPS' : 'سوییچ به ریدایرکت 307'; ?></button>
                                    </form>
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field( 'emslm_act_sc_toggle_iran_geo', 'emslm_nonce' ); ?>
                                        <input type="hidden" name="emslm_action" value="sc_toggle_iran_geo">
                                        <input type="hidden" name="tunnel_id" value="<?php echo (int) $sc['id']; ?>">
                                        <button type="submit" class="emslm-btn emslm-btn-ghost emslm-btn-sm"><?php echo (int) $sc['iran_only_geo'] === 1 ? 'لغو فیلتر ایران' : 'فقط ایران'; ?></button>
                                    </form>
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field( 'emslm_act_sc_extend_days', 'emslm_nonce' ); ?>
                                        <input type="hidden" name="emslm_action" value="sc_extend_days">
                                        <input type="hidden" name="tunnel_id" value="<?php echo (int) $sc['id']; ?>">
                                        <input type="hidden" name="days" value="30">
                                        <button type="submit" class="emslm-btn emslm-btn-purple emslm-btn-sm">+۳۰ روز</button>
                                    </form>
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field( 'emslm_act_sc_toggle_status', 'emslm_nonce' ); ?>
                                        <input type="hidden" name="emslm_action" value="sc_toggle_status">
                                        <input type="hidden" name="tunnel_id" value="<?php echo (int) $sc['id']; ?>">
                                        <input type="hidden" name="target_status" value="<?php echo $sc['status'] === 'killed' ? 'active' : 'killed'; ?>">
                                        <button type="submit" class="emslm-btn <?php echo $sc['status'] === 'killed' ? 'emslm-btn-primary' : 'emslm-btn-danger'; ?> emslm-btn-sm"><?php echo $sc['status'] === 'killed' ? 'وصل مجدد' : 'Kill Switch'; ?></button>
                                    </form>
                                    <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=emslm_sc_download_agent&os=windows&tunnel_id=' . (int) $sc['id'] . '&nonce=' . $dl_nonce ) ); ?>">نصاب Win</a>
                                    <a class="emslm-btn emslm-btn-ghost emslm-btn-sm" href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=emslm_sc_download_agent&os=linux&tunnel_id=' . (int) $sc['id'] . '&nonce=' . $dl_nonce ) ); ?>">نصاب Linux</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- History & Security Events -->
        <div class="emslm-grid-2">
            <div class="emslm-card">
                <div class="emslm-card-head"><h3>تاریخچه تغییرات آی‌پی مودم مشتریان</h3></div>
                <table class="emslm-table">
                    <thead><tr><th>دروازه</th><th>تغییر IP</th><th>منبع</th><th>زمان</th></tr></thead>
                    <tbody>
                    <?php if ( empty( $ip_hist ) ) : ?>
                        <tr><td colspan="4" style="text-align:center;color:#64748b;">هنوز تغییری ثبت نشده است.</td></tr>
                    <?php else : foreach ( $ip_hist as $ih ) : ?>
                        <tr>
                            <td><strong><?php echo esc_html( $ih['tunnel_uid'] ); ?></strong></td>
                            <td dir="ltr" style="font-family:monospace;font-size:11px;"><?php echo esc_html( ( $ih['old_ip'] ?: '—' ) . ' → ' . $ih['new_ip'] ); ?></td>
                            <td><span class="emslm-tag emslm-tag-blue"><?php echo esc_html( $ih['source'] ); ?></span></td>
                            <td style="font-size:11px;"><?php echo esc_html( EMSLM_Calendar::format_dual( $ih['changed_at'] ) ); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="emslm-card">
                <div class="emslm-card-head"><h3>رویدادهای امنیتی، HMAC و هشدارهای CGNAT</h3></div>
                <table class="emslm-table">
                    <thead><tr><th>رویداد</th><th>توضیحات</th><th>زمان</th></tr></thead>
                    <tbody>
                    <?php if ( empty( $events ) ) : ?>
                        <tr><td colspan="3" style="text-align:center;color:#64748b;">رویدادی ثبت نشده است.</td></tr>
                    <?php else : foreach ( $events as $ev ) :
                        $cls = $ev['severity'] === 'critical' ? 'emslm-tag-err' : ( $ev['severity'] === 'warning' ? 'emslm-tag-warn' : 'emslm-tag-blue' );
                    ?>
                        <tr>
                            <td><span class="emslm-tag <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $ev['event_type'] ); ?></span></td>
                            <td style="font-size:11.5px;"><?php echo esc_html( $ev['message'] ); ?></td>
                            <td style="font-size:11px;"><?php echo esc_html( EMSLM_Calendar::format_dual( $ev['created_at'] ) ); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * WooCommerce My Account Customer Dashboard Section
     * ------------------------------------------------------------------- */

    public static function render_my_account_section( $user, array $cust_ids ) {
        global $wpdb;
        $t_tun = EMSLM_DB::table( 'smartconnect_tunnels' );
        $t_iph = EMSLM_DB::table( 'smartconnect_ip_history' );
        $uid   = (int) $user->ID;

        $where = $wpdb->prepare( 'wp_user_id = %d', $uid );
        if ( ! empty( $cust_ids ) ) {
            $in = implode( ',', array_map( 'intval', $cust_ids ) );
            $where .= " OR customer_id IN ({$in})";
        }
        $tunnels = $wpdb->get_results( "SELECT * FROM {$t_tun} WHERE {$where} ORDER BY id DESC", ARRAY_A );
        $nonce   = wp_create_nonce( 'emslm_sc_customer' );
        $trial_nonce = wp_create_nonce( 'emslm_sc_trial' );
        $showcase_url = home_url( '/epic-smartconnect/' );
        $renew_pid = self::get_wc_product_id_for_plan( 'org_monthly' );
        $renew_url = $renew_pid > 0 ? add_query_arg( 'add-to-cart', $renew_pid, wc_get_checkout_url() ) : $showcase_url;

        echo '<div style="margin-top:24px;">';
        echo '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">';
        echo '<h4 class="emslm-sec-title" style="margin:0;">دروازه‌های اتصال هوشمند و SSL دائمی (Epic SmartConnect)</h4>';
        echo '<div style="display:flex;gap:8px;flex-wrap:wrap;">';
        echo '<a href="' . esc_url( $showcase_url ) . '" class="emslm-btn-sm">خرید یا ارتقای اشتراک SmartConnect</a>';
        if ( empty( $tunnels ) ) {
            echo '<button type="button" class="emslm-btn-sm is-accent" onclick="emslmStartScTrial(this)">شروع دوره تست رایگان ۷ روزه</button>';
        }
        echo '</div></div>';

        if ( empty( $tunnels ) ) {
            echo '<div class="emslm-empty-box">هنوز سرویس Epic SmartConnect برای حساب شما فعال نشده است. می‌توانید همین حالا دوره آزمایشی رایگان ۷ روزه را فعال کنید تا بدون نیاز به IP ثابت، سرور داخلی خود را با SSL معتبر yektap.ir متصل نمایید.</div>';
        } else {
            foreach ( $tunnels as $sc ) {
                $tid = (int) $sc['id'];
                $url = EMSLM_SmartConnect::get_tunnel_url( $sc['slug'] );
                $hb  = ! empty( $sc['last_heartbeat_at'] ) ? strtotime( $sc['last_heartbeat_at'] ) : 0;
                $online = $hb > 0 && ( current_time( 'timestamp' ) - $hb ) <= max( 90, (int) $sc['poll_interval_sec'] * 4 );
                $used_gb = round( (int) $sc['traffic_bytes_month'] / ( 1024 * 1024 * 1024 ), 2 );
                $quota_gb = max( 1, (int) $sc['traffic_quota_gb'] );
                $hist = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t_iph} WHERE tunnel_id = %d ORDER BY id DESC LIMIT 5", $tid ), ARRAY_A );
                $connect_blob = wp_json_encode( array(
                    'portalUrl'  => untrailingslashit( home_url() ),
                    'tunnelUid'  => $sc['tunnel_uid'],
                    'hmacSecret' => $sc['hmac_secret'],
                    'slug'       => $sc['slug'],
                    'port'       => (int) $sc['internal_port'],
                ) );
                ?>
                <div class="emslm-acc-card" style="border-right:4px solid <?php echo $online ? '#059669' : '#d97706'; ?>;">
                    <div class="emslm-acc-card-top">
                        <div>
                            <strong><?php echo esc_html( $sc['label'] ?: $sc['tunnel_uid'] ); ?></strong>
                            <span class="emslm-pill <?php echo $online ? 'is-ok' : 'is-warn'; ?>"><?php echo $online ? 'آنلاین' : esc_html( $sc['status'] ); ?></span>
                            <?php if ( (int) $sc['cgnat_detected'] === 1 ) : ?><span class="emslm-pill" style="background:#fee2e2;color:#b91c1c;">هشدار CGNAT</span><?php endif; ?>
                        </div>
                        <div style="font-size:12px;">
                            انقضا: <strong><?php echo esc_html( ! empty( $sc['expires_at'] ) ? EMSLM_Calendar::format_dual( $sc['expires_at'], false ) : '—' ); ?></strong>
                            · ترافیک ماهانه: <strong><?php echo esc_html( $used_gb . ' / ' . $quota_gb ); ?> GB</strong>
                        </div>
                    </div>

                    <div class="emslm-copy-row">
                        <span>لینک اختصاصی HTTPS:</span>
                        <code dir="ltr"><?php echo esc_html( $url ); ?></code>
                        <button type="button" class="emslm-copy-btn" onclick="navigator.clipboard.writeText('<?php echo esc_js( $url ); ?>');this.innerText='کپی شد!';">کپی لینک</button>
                    </div>

                    <div class="emslm-copy-row" style="margin-top:6px;">
                        <span>شناسه و کلید اتصال (HMAC):</span>
                        <code dir="ltr"><?php echo esc_html( $sc['tunnel_uid'] . ' · ' . substr( $sc['hmac_secret'], 0, 14 ) . '…' ); ?></code>
                        <button type="button" class="emslm-copy-btn" onclick="navigator.clipboard.writeText('<?php echo esc_js( $connect_blob ); ?>');this.innerText='کپی شد!';">کپی کلید اتصال یکپارچه</button>
                    </div>

                    <?php
                    $rm = ! empty( $sc['routing_mode'] ) ? (string) $sc['routing_mode'] : 'reverse_proxy';
                    $all_plans = EMSLM_SmartConnect::get_plans();
                    $cur_plan = $all_plans[ (string) $sc['plan_slug'] ] ?? null;
                    $can_switch_mode = is_array( $cur_plan ) && ! empty( $cur_plan['allowModeSwitch'] );
                    ?>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:10px;font-size:12px;">
                        <label>حالت مسیریابی:
                            <select id="sc-mode-<?php echo $tid; ?>" <?php echo $can_switch_mode ? '' : 'disabled'; ?> style="padding:4px 8px;">
                                <option value="reverse_proxy" <?php selected( $rm, 'reverse_proxy' ); ?>>پروکسی HTTPS (SSL دائمی)</option>
                                <option value="instant_307" <?php selected( $rm, 'instant_307' ); ?>>ریدایرکت لحظه‌ای 307 (نامحدود + WS)</option>
                            </select>
                        </label>
                        <label>پورت سرور داخلی: <input type="number" id="sc-port-<?php echo $tid; ?>" value="<?php echo (int) $sc['internal_port']; ?>" min="1" max="65535" style="width:82px;padding:4px 6px;"></label>
                        <label>بازه پایش (ثانیه): <input type="number" id="sc-poll-<?php echo $tid; ?>" value="<?php echo (int) $sc['poll_interval_sec']; ?>" min="5" max="60" style="width:65px;padding:4px 6px;"></label>
                        <button type="button" class="emslm-btn-sm" onclick="emslmScSaveSettings(<?php echo $tid; ?>, '', this)">ذخیره تنظیمات</button>
                        <button type="button" class="emslm-btn-sm" onclick="emslmScSaveSettings(<?php echo $tid; ?>, '<?php echo $sc['status'] === 'paused' ? 'resume' : 'pause'; ?>', this)"><?php echo $sc['status'] === 'paused' ? 'ادامه سرویس (Resume)' : 'توقف موقت (Pause)'; ?></button>
                        <button type="button" class="emslm-btn-sm is-accent" onclick="emslmScHealth(<?php echo $tid; ?>, this)">تست سلامت یک‌کلیک (Health Check)</button>
                        <a class="emslm-btn-sm" href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=emslm_sc_download_agent&os=windows&tunnel_id=' . $tid . '&nonce=' . $nonce ) ); ?>">دانلود Agent ویندوز</a>
                        <a class="emslm-btn-sm" href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=emslm_sc_download_agent&os=linux&tunnel_id=' . $tid . '&nonce=' . $nonce ) ); ?>">دانلود Agent لینوکس</a>
                        <a class="emslm-btn-sm is-accent" href="<?php echo esc_url( $renew_url ); ?>">تمدید سریع اشتراک</a>
                    </div>
                    <?php if ( ! $can_switch_mode ) : ?>
                        <div style="margin-top:8px;font-size:11.5px;color:#0f766e;background:#f0fdfa;border:1px solid #99f6e4;border-radius:8px;padding:8px 10px;">
                            حالت فعال شما <strong>اکونومی ریدایرکت لحظه‌ای 307 (ترافیک نامحدود + WebSocket کامل)</strong> است. برای مخفی‌سازی IP دفتر و SSL سبز دائمی yektap.ir می‌توانید به پلن <strong>پرو پروکسی HTTPS</strong> ارتقا دهید.
                        </div>
                    <?php endif; ?>

                    <div id="sc-health-box-<?php echo $tid; ?>" style="display:none;margin-top:10px;padding:10px;border-radius:8px;background:#f8fafc;border:1px solid #cbd5e1;font-size:12px;"></div>

                    <?php if ( ! empty( $hist ) ) : ?>
                        <details style="margin-top:10px;font-size:11.5px;">
                            <summary style="cursor:pointer;font-weight:700;color:#334155;">تاریخچه آخرین تغییرات IP مودم (<?php echo count( $hist ); ?> مورد)</summary>
                            <div style="margin-top:6px;display:grid;gap:4px;">
                                <?php foreach ( $hist as $h ) : ?>
                                    <div style="display:flex;justify-content:space-between;background:#f8fafc;padding:4px 8px;border-radius:6px;">
                                        <span dir="ltr" style="font-family:monospace;"><?php echo esc_html( ( $h['old_ip'] ?: 'شروع' ) . ' → ' . $h['new_ip'] ); ?></span>
                                        <span><?php echo esc_html( EMSLM_Calendar::format_dual( $h['changed_at'] ) ); ?> (<?php echo esc_html( $h['source'] ); ?>)</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>
                <?php
            }
        }
        ?>
        <script>
        function emslmScHealth(tid, btn) {
            btn.disabled = true; btn.innerText = 'در حال تست دوطرفه...';
            var fd = new FormData();
            fd.append('action', 'emslm_sc_customer_health');
            fd.append('nonce', '<?php echo esc_js( $nonce ); ?>');
            fd.append('tunnel_id', tid);
            fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    btn.disabled = false; btn.innerText = 'تست سلامت یک‌کلیک (Health Check)';
                    var box = document.getElementById('sc-health-box-' + tid);
                    if (!box) return;
                    box.style.display = 'block';
                    if (res && res.success && res.data) {
                        var html = '<strong>' + (res.data.ok ? '✅ اتصال کاملاً سالم است' : '⚠️ اختلال یا هشدار شناسایی شد') + '</strong><ul style="margin:6px 0;padding-right:18px;">';
                        var c = res.data.checks || {};
                        Object.keys(c).forEach(function(k){ html += '<li>' + (c[k].ok ? '🟢 ' : '🔴 ') + '<strong>' + c[k].label + ':</strong> ' + c[k].detail + '</li>'; });
                        html += '</ul>';
                        if (res.data.guidance && res.data.guidance.length) {
                            html += '<div style="background:#fffbeb;border:1px solid #fcd34d;padding:8px;border-radius:6px;"><strong>راهنمای رفع مشکل:</strong><br>' + res.data.guidance.join('<br>') + '</div>';
                        }
                        box.innerHTML = html;
                    } else {
                        box.innerText = 'خطا در اجرای تست سلامت.';
                    }
                }).catch(function(){ btn.disabled = false; btn.innerText = 'تست سلامت یک‌کلیک (Health Check)'; });
        }
        function emslmScSaveSettings(tid, togglePause, btn) {
            btn.disabled = true;
            var fd = new FormData();
            fd.append('action', 'emslm_sc_customer_update');
            fd.append('nonce', '<?php echo esc_js( $nonce ); ?>');
            fd.append('tunnel_id', tid);
            fd.append('internal_port', document.getElementById('sc-port-' + tid).value);
            fd.append('poll_interval_sec', document.getElementById('sc-poll-' + tid).value);
            var modeEl = document.getElementById('sc-mode-' + tid);
            if (modeEl && !modeEl.disabled) fd.append('routing_mode', modeEl.value);
            if (togglePause) fd.append('toggle_pause', togglePause);
            fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(res){ alert((res && res.data && res.data.message) ? res.data.message : 'ذخیره شد.'); location.reload(); })
                .catch(function(){ btn.disabled = false; });
        }
        function emslmStartScTrial(btn) {
            btn.disabled = true; btn.innerText = 'در حال فعال‌سازی...';
            var fd = new FormData();
            fd.append('action', 'emslm_sc_start_trial');
            fd.append('nonce', '<?php echo esc_js( $trial_nonce ); ?>');
            fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    alert((res && res.data && res.data.message) ? res.data.message : 'نتیجه دریافت شد.');
                    if (res && res.success) location.reload(); else { btn.disabled = false; btn.innerText = 'شروع دوره تست رایگان ۷ روزه'; }
                }).catch(function(){ btn.disabled = false; });
        }
        </script>
        <?php
        echo '</div>';
    }

    /* ---------------------------------------------------------------------
     * Dedicated Marketing & Product Showcase Page (`[emslm_smartconnect_showcase]`)
     * ------------------------------------------------------------------- */

    public static function render_marketing_showcase() {
        $plans       = EMSLM_SmartConnect::get_plans();
        $trial_nonce = wp_create_nonce( 'emslm_sc_trial' );
        $lead_nonce  = wp_create_nonce( 'emslm_sc_lead' );
        $ajax_url    = admin_url( 'admin-ajax.php' );
        $faq_schema  = array(
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array(
                array(
                    '@type'          => 'Question',
                    'name'           => 'آیا برای استفاده از Epic SmartConnect نیاز به خرید IP ثابت یا سرور VPS داریم؟',
                    'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'خیر. Epic SmartConnect روی اینترنت معمولی با IP پویا (غیرثابت) کار می‌کند و با پایش ۱۰ ثانیه‌ای هر بار که IP مودم تغییر کند، لینک اختصاصی شما روی yektap.ir را با SSL معتبر و بدون قطعی نشست کاربران به‌روزرسانی می‌کند.' ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'اگر اینترنت ما پشت CGNAT اپراتور باشد چه اتفاقی می‌افتد؟',
                    'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'سرویس Agent به‌صورت خودکار آی‌پی WAN مودم را از طریق UPnP با آی‌پی عمومی مقایسه کرده و در صورت قرار داشتن پشت CGNAT، هشدار دقیق و راهنمای دریافت آی‌پی عمومی پویا از ISP را نمایش می‌دهد.' ),
                ),
                array(
                    '@type'          => 'Question',
                    'name'           => 'آیا این سرویس فقط برای سیستم اپیک است یا برای سایر نرم‌افزارهای تحت وب هم کار می‌کند؟',
                    'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'علاوه بر یکپارچگی بومی داخل سرور اپیک (بدون نصب اضافه)، اسکریپت یک‌کلیک Agent ویندوز و لینوکس ارائه می‌شود تا هر نرم‌افزار تحت وب داخلی بتواند از دروازه امن SmartConnect استفاده کند.' ),
                ),
            ),
        );

        ob_start();
        ?>
        <script type="application/ld+json"><?php echo wp_json_encode( $faq_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
        <div class="emslm-sc-page" dir="rtl" style="font-family:Vazirmatn,IRANSans,Tahoma,sans-serif;color:#0f172a;max-width:1180px;margin:0 auto;padding:24px 16px;">
            <!-- HERO -->
            <section style="background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 60%,#0d9488 100%);color:#fff;border-radius:24px;padding:42px 32px;box-shadow:0 24px 60px rgba(15,23,42,0.25);">
                <div style="display:inline-block;padding:6px 14px;border-radius:999px;background:rgba(255,255,255,0.14);font-size:12px;font-weight:700;margin-bottom:14px;">ماژول امنیتی ویژه · Epic SmartConnect v<?php echo esc_html( EMSLM_VERSION ); ?></div>
                <h1 style="margin:0 0 14px;font-size:32px;line-height:1.45;color:#fff;">اتصال دائمی سرور داخلی با آی‌پی پویا و <span style="color:#5eead4;">SSL معتبر yektap.ir</span></h1>
                <p style="margin:0 0 24px;font-size:15.5px;line-height:1.9;color:#e2e8f0;max-width:780px;">
                    بدون هزینه خرید IP ثابت، بدون اجاره VPS و بدون قطعی نشست کاربران! با امضای رمزنگاری‌شده <strong>HMAC-SHA256</strong>، پایش ۱۰ ثانیه‌ای تغییر IP مودم (ویندوز و لینوکس) و پروکسی معکوس کامل HTTPS، پرسنل وب و اندروید شما همیشه به یک لینک ثابت و محرمانه (عدم ایندکس در گوگل) متصل می‌مانند.
                </p>
                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <a href="#sc-pricing" style="padding:13px 26px;border-radius:12px;background:#f97316;color:#fff;text-decoration:none;font-weight:800;">مشاهده پلن‌ها و خرید اشتراک</a>
                    <button type="button" onclick="emslmPublicStartTrial(this)" style="padding:13px 24px;border-radius:12px;background:rgba(255,255,255,0.16);color:#fff;border:1px solid rgba(255,255,255,0.35);cursor:pointer;font-weight:700;">فعال‌سازی تست رایگان ۷ روزه</button>
                    <a href="#sc-consult" style="padding:13px 22px;border-radius:12px;background:transparent;color:#fff;border:1px solid rgba(255,255,255,0.3);text-decoration:none;font-weight:600;">درخواست مشاوره فنی</a>
                </div>
            </section>

            <!-- INTERACTIVE ARCHITECTURE FLOW -->
            <section style="margin-top:34px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:20px;padding:28px;">
                <h2 style="margin:0 0 8px;font-size:22px;">معماری عملکرد هوشمند (کمتر از ۱۰ ثانیه تاخیر در تغییر IP)</h2>
                <p style="margin:0 0 20px;color:#475569;font-size:14px;">مسیر رمزنگاری‌شده ارتباط از مودم داخلی شرکت تا مرورگر و اپلیکیشن اندروید پرسنل:</p>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;align-items:stretch;">
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #0284c7;border-radius:14px;padding:16px;">
                        <div style="font-weight:800;font-size:14px;">۱. مودم دفتر (IP پویا)</div>
                        <p style="font-size:12.5px;color:#475569;margin:6px 0 0;line-height:1.7;">هر بار با ریستارت مودم یا تغییر IP مخابرات، آی‌پی جدید بدون دخالت دست شناسایی می‌شود.</p>
                    </div>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #0d9488;border-radius:14px;padding:16px;">
                        <div style="font-weight:800;font-size:14px;">۲. Agent پایش ۱۰ ثانیه‌ای</div>
                        <p style="font-size:12.5px;color:#475569;margin:6px 0 0;line-height:1.7;">کشف مستقیم UPnP مودم + اندپوینت داخلی yektap.ir + زنجیره پشتیبان با تشخیص خودکار CGNAT.</p>
                    </div>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #7c3aed;border-radius:14px;padding:16px;">
                        <div style="font-weight:800;font-size:14px;">۳. امضای HMAC-SHA256</div>
                        <p style="font-size:12.5px;color:#475569;margin:6px 0 0;line-height:1.7;">احراز هویت با کلید یکتا، Timestamp ±۱۲۰s، Nonce ضد Replay و پین‌کردن گواهی TLS داخلی.</p>
                    </div>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #2563eb;border-radius:14px;padding:16px;">
                        <div style="font-weight:800;font-size:14px;">۴. دروازه SSL yektap.ir</div>
                        <p style="font-size:12.5px;color:#475569;margin:6px 0 0;line-height:1.7;">پروکسی معکوس HTTPS با حفظ کامل کوکی‌ها، نشست‌ها، استریم فایل‌ها و هدر noindex.</p>
                    </div>
                    <div style="background:#fff;border:1px solid #cbd5e1;border-top:4px solid #059669;border-radius:14px;padding:16px;">
                        <div style="font-weight:800;font-size:14px;">۵. کاربران وب و اندروید</div>
                        <p style="font-size:12.5px;color:#475569;margin:6px 0 0;line-height:1.7;">دسترسی پیوسته روی لینک ثابت با قفل سبز SSL، فیلتر IP ایران و دکمه قطع اضطراری.</p>
                    </div>
                </div>
            </section>

            <!-- COST & ENGINEERING COMPARISON TABLE (307 vs HTTPS Proxy vs Static IP vs VPS) -->
            <section style="margin-top:34px;">
                <h2 style="margin:0 0 14px;font-size:22px;">مقایسه مهندسی و اقتصادی: اکونومی 307 در برابر پرو پروکسی HTTPS، آی‌پی ثابت و VPS</h2>
                <div style="overflow-x:auto;border:1px solid #e2e8f0;border-radius:16px;background:#fff;">
                    <table style="width:100%;border-collapse:collapse;font-size:13px;text-align:right;">
                        <thead>
                            <tr style="background:#0f172a;color:#fff;">
                                <th style="padding:13px;">شاخص فنی و مدیریتی</th>
                                <th style="padding:13px;background:#0d9488;">اکونومی: Instant 307 Redirect (۴۰۰ هزار ت/ماه)</th>
                                <th style="padding:13px;background:#1d4ed8;">پرو: HTTPS Reverse Proxy (۹۵۰ هزار ت/ماه)</th>
                                <th style="padding:13px;">خرید IP ثابت / اجاره VPS دستی</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:12px;font-weight:700;">حجم ترافیک ماهانه و سرعت</td><td style="padding:12px;color:#047857;font-weight:700;">✅ کاملاً نامحدود (اتصال مستقیم، ۰ مصرف هاست)</td><td style="padding:12px;color:#1d4ed8;font-weight:700;">✅ ۲۵۰ گیگ تا ۲ ترابایت/ماه + امکان سوییچ به 307</td><td style="padding:12px;">⚠️ محدود به پهنای باند VPS یا هزینه ثابت ISP</td></tr>
                            <tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:12px;font-weight:700;">WebSocket، تماس LiveKit و فایل حجیم</td><td style="padding:12px;color:#047857;font-weight:700;">✅ پشتیبانی ۱۰۰٪ بومی و بدون تاخیر</td><td style="padding:12px;">✅ HTTP Long-Polling خودکار + استریم فایل</td><td style="padding:12px;">⚠️ نیازمند کانفیگ دستی Nginx و فایروال</td></tr>
                            <tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:12px;font-weight:700;">گواهینامه SSL سبز در مرورگر</td><td style="padding:12px;">⚠️ با نصب یک‌بار Epic Root CA / TOFU اندروید یا DDNS</td><td style="padding:12px;color:#1d4ed8;font-weight:700;">✅ ۱۰۰٪ خودکار و سبز دائمی روی yektap.ir</td><td style="padding:12px;">❌ روی IP خام نامعتبر است</td></tr>
                            <tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:12px;font-weight:700;">مخفی‌ماندن IP واقعی دفتر</td><td style="padding:12px;">⚠️ آی‌پی پویا پس از ریدایرکت در آدرس‌بار دیده می‌شود</td><td style="padding:12px;color:#1d4ed8;font-weight:700;">✅ ۱۰۰٪ مخفی از مرورگر و مهاجمان</td><td style="padding:12px;">❌ روی IP ثابت کاملاً در معرض اسکن است</td></tr>
                            <tr><td style="padding:12px;font-weight:700;">حفظ نشست کاربر هنگام تغییر IP مودم</td><td style="padding:12px;color:#047857;font-weight:700;">✅ اتصال مجدد خودکار + تحویل نشست امضاشده (Signed Handoff)</td><td style="padding:12px;color:#1d4ed8;font-weight:700;">✅ کاملاً نامرئی برای کاربر روی یک Origin ثابت</td><td style="padding:12px;">❌ در تغییر خط یا قطعی، کاربر باید دستی آی‌پی بزند</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- PRICING CARDS (GROUPED: ECONOMY 307 + PRO HTTPS PROXY) -->
            <section id="sc-pricing" style="margin-top:36px;">
                <h2 style="margin:0 0 8px;font-size:22px;">پلن‌های شفاف اشتراک Epic SmartConnect (اکونومی 307 و پرو پروکسی HTTPS)</h2>
                <p style="margin:0 0 20px;color:#475569;font-size:14px;">تحویل آنی پس از پرداخت · ۳ روز مهلت ارفاقی در پایان دوره بدون حذف لینک اختصاصی شما · امکان شروع با تست رایگان ۷ روزه</p>

                <?php
                $groups = array(
                    'economy_307' => array(
                        'title' => 'رده اول: پلن‌های اکونومی — ریدایرکت لحظه‌ای HTTP 307 (ترافیک نامحدود · WebSocket و LiveKit بومی)',
                        'color' => '#0d9488',
                    ),
                    'pro_proxy' => array(
                        'title' => 'رده دوم: پلن‌های پرو — پروکسی معکوس HTTPS (SSL سبز دائمی yektap.ir + مخفی‌سازی IP + امکان سوییچ به 307)',
                        'color' => '#2563eb',
                    ),
                );
                foreach ( $groups as $gkey => $ginfo ) :
                ?>
                <h3 style="margin:22px 0 12px;font-size:16px;color:<?php echo esc_attr( $ginfo['color'] ); ?>;border-right:4px solid <?php echo esc_attr( $ginfo['color'] ); ?>;padding-right:10px;"><?php echo esc_html( $ginfo['title'] ); ?></h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(235px,1fr));gap:14px;">
                    <?php foreach ( $plans as $pk => $pv ) :
                        if ( ( $pv['tierGroup'] ?? '' ) !== $gkey ) {
                            continue;
                        }
                        $pid = self::get_wc_product_id_for_plan( $pk );
                        $buy_url = $pid > 0 ? add_query_arg( 'add-to-cart', $pid, wc_get_checkout_url() ) : '#sc-consult';
                        $highlight = in_array( $pk, array( 'redirect_quarterly', 'org_annual_std', 'org_annual' ), true );
                        $is_307 = ( ( $pv['routingMode'] ?? '' ) === 'instant_307' );
                    ?>
                    <div style="background:#fff;border:<?php echo $highlight ? '2px solid ' . $ginfo['color'] : '1px solid #cbd5e1'; ?>;border-radius:18px;padding:20px;display:flex;flex-direction:column;justify-content:space-between;box-shadow:<?php echo $highlight ? '0 14px 34px rgba(15,23,42,0.10)' : 'none'; ?>;">
                        <div>
                            <div style="display:inline-block;padding:4px 10px;border-radius:999px;background:<?php echo $is_307 ? '#ccfbf1' : '#dbeafe'; ?>;color:<?php echo $is_307 ? '#0f766e' : '#1d4ed8'; ?>;font-size:11.5px;font-weight:700;margin-bottom:10px;"><?php echo esc_html( $pv['badgeFa'] ); ?></div>
                            <h4 style="margin:0 0 8px;font-size:15.5px;color:#0f172a;"><?php echo esc_html( $pv['shortFa'] ); ?></h4>
                            <div style="font-size:22px;font-weight:900;color:#0f172a;margin:8px 0;">
                                <?php echo esc_html( EMSLM_Calendar::fa_digits( number_format( (int) $pv['priceToman'] ) ) . ' تومان' ); ?>
                            </div>
                            <ul style="margin:10px 0 14px;padding-right:18px;font-size:12.5px;color:#475569;line-height:1.9;">
                                <li>مدت اعتبار: <strong><?php echo esc_html( EMSLM_Calendar::fa_digits( (string) $pv['days'] ) ); ?> روز</strong></li>
                                <li>ترافیک ماهانه: <strong><?php echo $is_307 ? 'نامحدود (اتصال مستقیم)' : ( esc_html( EMSLM_Calendar::fa_digits( (string) $pv['quotaGb'] ) ) . ' گیگابایت' ); ?></strong></li>
                                <li><?php echo $is_307 ? 'پشتیبانی کامل WebSocket، LiveKit و فایل حجیم' : 'SSL سبز دائمی yektap.ir + مخفی‌سازی IP دفتر'; ?></li>
                                <li><?php echo $is_307 ? 'اتصال مجدد هوشمند + تحویل نشست امضاشده' : 'امکان سوییچ آزاد بین پروکسی HTTPS و 307'; ?></li>
                            </ul>
                        </div>
                        <a href="<?php echo esc_url( $buy_url ); ?>" style="display:block;text-align:center;padding:11px;border-radius:10px;background:<?php echo $highlight ? $ginfo['color'] : '#0f172a'; ?>;color:#fff;text-decoration:none;font-weight:700;">خرید و فعال‌سازی آنی</a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>

                <div style="margin-top:18px;padding:18px 22px;border-radius:16px;background:linear-gradient(135deg,#f0fdfa,#eff6ff);border:1px solid #99f6e4;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                    <div>
                        <strong style="font-size:15px;color:#0f172a;">هنوز مطمئن نیستید کدام حالت برای شبکه شما بهتر است؟</strong>
                        <div style="font-size:13px;color:#475569;margin-top:4px;">دوره آزمایشی رایگان ۷ روزه هر دو حالت (پروکسی HTTPS و ریدایرکت لحظه‌ای 307) را به‌صورت هم‌زمان در اختیار شما می‌گذارد.</div>
                    </div>
                    <button type="button" onclick="emslmPublicStartTrial(this)" style="padding:11px 22px;border-radius:10px;background:#0d9488;color:#fff;border:none;font-weight:800;cursor:pointer;">شروع تست رایگان ۷ روزه</button>
                </div>
            </section>

            <!-- TECHNICAL TRANSPARENCY & FAQ -->
            <section style="margin-top:36px;background:#fff;border:1px solid #e2e8f0;border-radius:20px;padding:28px;">
                <h2 style="margin:0 0 12px;font-size:21px;">شفافیت فنی و پیش‌نیازهای استقرار</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;font-size:13.5px;line-height:1.85;color:#334155;">
                    <div style="padding:16px;border-radius:12px;background:#f8fafc;border-right:4px solid #2563eb;">
                        <strong>۱. سازگاری کامل HTTP Long-Polling روی هاست اشتراکی</strong>
                        <p style="margin:6px 0 0;">درخواست‌های HTTP/HTTPS، فرم‌ها، API، کوکی‌ها و استریم فایل‌ها به‌صورت کامل پروکسی می‌شوند و سیستم اپیک هنگام اجرا زیر SmartConnect به‌طور خودکار چت زنده را به <code>HTTP Long-Polling</code> سوییچ می‌کند تا بدون نیاز به WebSocket روی هاست اشتراکی کاملاً پایدار بماند.</p>
                    </div>
                    <div style="padding:16px;border-radius:12px;background:#fffbeb;border-right:4px solid #d97706;">
                        <strong>۲. پیش‌نیاز آی‌پی عمومی پویا و تشخیص هوشمند CGNAT</strong>
                        <p style="margin:6px 0 0;">اینترنت دفتر مشتری باید دارای آی‌پی عمومی پویا (Routable Dynamic Public IP) و یک قانون ساده Port Forwarding روی مودم باشد. اگر اپراتور شما را پشت CGNAT گذاشته باشد، تست سلامت یک‌کلیک این موضوع را فوری گزارش می‌دهد و معماری آماده ارتقا به Relay اختصاصی نیز تعبیه شده است.</p>
                    </div>
                    <div style="padding:16px;border-radius:12px;background:#ecfdf5;border-right:4px solid #059669;">
                        <strong>۳. اجرای دائمی روی ویندوز و لینوکس</strong>
                        <p style="margin:6px 0 0;">در سرورهای سیستم مدیریتی اپیک، Agent به‌صورت داخلی تعبیه شده و فقط با وارد کردن یک کلید فعال می‌شود. برای سایر وب‌اپلیکیشن‌ها نیز نصاب یک‌کلیک Windows Service و Linux systemd ارائه می‌گردد.</p>
                    </div>
                </div>
            </section>

            <!-- CONSULTATION FORM -->
            <section id="sc-consult" style="margin-top:34px;background:linear-gradient(135deg,#f8fafc,#eff6ff);border:1px solid #bfdbfe;border-radius:20px;padding:28px;">
                <h2 style="margin:0 0 8px;font-size:21px;">درخواست مشاوره فنی و بررسی آمادگی شبکه شما</h2>
                <p style="margin:0 0 16px;font-size:13.5px;color:#475569;">اطلاعات خود را ثبت کنید تا کارشناسان فنی yektap.ir وضعیت مودم، Port Forwarding و بهترین پلن SmartConnect را برای شما بررسی کنند.</p>
                <form id="emslm-sc-lead-form" onsubmit="return emslmSubmitScLead(event)" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <input type="text" name="full_name" required placeholder="نام و نام خانوادگی *" style="padding:11px;border-radius:10px;border:1px solid #cbd5e1;">
                    <input type="text" name="organization" placeholder="نام شرکت / سازمان" style="padding:11px;border-radius:10px;border:1px solid #cbd5e1;">
                    <input type="tel" name="phone" required placeholder="شماره تماس / موبایل *" style="padding:11px;border-radius:10px;border:1px solid #cbd5e1;">
                    <input type="email" name="email" placeholder="ایمیل (اختیاری)" style="padding:11px;border-radius:10px;border:1px solid #cbd5e1;">
                    <input type="text" name="message" placeholder="توضیحات (مثلاً نوع اینترنت یا سیستم داخلی)" style="grid-column:1/-1;padding:11px;border-radius:10px;border:1px solid #cbd5e1;">
                    <div style="grid-column:1/-1;display:flex;align-items:center;gap:12px;">
                        <button type="submit" style="padding:12px 26px;border-radius:10px;background:#2563eb;color:#fff;border:none;font-weight:700;cursor:pointer;">ثبت درخواست مشاوره رایگان</button>
                        <span id="emslm-sc-lead-msg" style="font-size:13px;font-weight:700;"></span>
                    </div>
                </form>
            </section>
        </div>

        <script>
        function emslmPublicStartTrial(btn) {
            btn.disabled = true; var old = btn.innerText; btn.innerText = 'در حال بررسی و فعال‌سازی...';
            var fd = new FormData();
            fd.append('action', 'emslm_sc_start_trial');
            fd.append('nonce', '<?php echo esc_js( $trial_nonce ); ?>');
            fetch('<?php echo esc_url( $ajax_url ); ?>', { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    if (res && res.success) {
                        alert(res.data.message + '\nلینک اختصاصی شما: ' + res.data.tunnel_url);
                        if (res.data.dashboard) window.location.href = res.data.dashboard;
                    } else {
                        alert((res && res.data && res.data.message) ? res.data.message : 'لطفاً ابتدا وارد حساب کاربری خود شوید.');
                        btn.disabled = false; btn.innerText = old;
                    }
                }).catch(function(){ btn.disabled = false; btn.innerText = old; });
        }
        function emslmSubmitScLead(e) {
            e.preventDefault();
            var form = e.target;
            var msg = document.getElementById('emslm-sc-lead-msg');
            var fd = new FormData(form);
            fd.append('action', 'emslm_sc_submit_lead');
            fd.append('nonce', '<?php echo esc_js( $lead_nonce ); ?>');
            msg.innerText = 'در حال ثبت...';
            fetch('<?php echo esc_url( $ajax_url ); ?>', { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    msg.style.color = (res && res.success) ? '#047857' : '#b91c1c';
                    msg.innerText = (res && res.data && res.data.message) ? res.data.message : 'خطا در ثبت درخواست.';
                    if (res && res.success) form.reset();
                }).catch(function(){ msg.style.color = '#b91c1c'; msg.innerText = 'خطا در ارتباط با سرور.'; });
            return false;
        }
        </script>
        <?php
        return ob_get_clean();
    }

    public static function ajax_submit_consult_lead() {
        check_ajax_referer( 'emslm_sc_lead', 'nonce' );
        $name  = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
        $phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
        if ( $name === '' || $phone === '' ) {
            wp_send_json_error( array( 'message' => 'نام و شماره تماس الزامی است.' ), 400 );
        }
        global $wpdb;
        $wpdb->insert( EMSLM_DB::table( 'leads' ), array(
            'full_name'     => $name,
            'organization'  => sanitize_text_field( wp_unslash( $_POST['organization'] ?? '' ) ),
            'phone'         => $phone,
            'email'         => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
            'staff_count'   => '',
            'interest_slug' => 'smartconnect_proxy',
            'message'       => sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ),
            'source_page'   => '/epic-smartconnect/',
            'ip_address'    => EMSLM_SmartConnect::detect_client_ip(),
            'status'        => 'new',
            'created_at'    => current_time( 'mysql' ),
        ) );
        wp_send_json_success( array( 'message' => 'درخواست مشاوره فنی شما با موفقیت ثبت شد. به زودی با شما تماس می‌گیریم.' ) );
    }
}

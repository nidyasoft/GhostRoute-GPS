<?php
/**
 * EMSLM v5.0.0 Growth Engine:
 *  - Auto-provisions 3 authoritative Persian SEO Analytical Articles (idempotent by post_name).
 *  - Auto-provisions All-in-One Campaign Configurator Landing Page (/epic-campaign/, [emslm_campaign_landing]).
 *  - Auto-provisions Interactive Algorithmic Branching Diagnostic Advisor Wizard (/epic-advisor/, [emslm_diagnostic_wizard])
 *    for CEOs, Administrative Directors, and IT Managers (15–24 dynamic questions), persisting leads to wp_emslm_leads
 *    and firing `do_action('emslm_lead_created', $lead_id, $lead_row)` so ESS creates CRM consult + Ticket + SMS + Telegram!
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Growth {

    const NONCE_ACTION = 'emslm_advisor_submit_v5';

    public static function init() {
        add_shortcode( 'emslm_campaign_landing', array( __CLASS__, 'render_campaign_landing_shortcode' ) );
        add_shortcode( 'emslm_diagnostic_wizard', array( __CLASS__, 'render_diagnostic_wizard_shortcode' ) );

        add_action( 'wp_ajax_emslm_submit_advisor', array( __CLASS__, 'ajax_submit_advisor' ) );
        add_action( 'wp_ajax_nopriv_emslm_submit_advisor', array( __CLASS__, 'ajax_submit_advisor' ) );
    }

    /**
     * Idempotently creates/updates the 3 SEO Analytical Articles, Campaign Landing Page,
     * and Interactive Diagnostic Advisor Page without duplicating existing posts/pages.
     */
    public static function ensure_all_growth_content( $force = false ) {
        $summary = array(
            'articles' => array(),
            'pages'    => array(),
        );

        foreach ( self::get_seo_articles_definitions() as $art ) {
            $post_id = self::ensure_post_by_slug(
                'post',
                $art['slug'],
                $art['title'],
                $art['content'],
                $art['excerpt'],
                $art['asset_key'],
                $force
            );
            $summary['articles'][ $art['slug'] ] = $post_id;
        }

        $pages = array(
            array(
                'slug'      => 'epic-campaign',
                'title'     => 'پیشنهاد جامع و پیکربندی آنلاین سیستم مدیریتی اپیک ۵.۰',
                'content'   => '[emslm_campaign_landing]',
                'excerpt'   => 'پیکربندی آنلاین ۵ پله فروش و ۸ ماژول افزایشی سیستم جامع مدیریتی اپیک نسخه ۵.۰.۰ با محاسبه آنی سرمایه‌گذاری.',
                'asset_key' => 'campaign:hero',
            ),
            array(
                'slug'      => 'epic-advisor',
                'title'     => 'مشاور هوشمند نیازسنجی و انتخاب نسخه اتوماسیون سازمانی اپیک',
                'content'   => '[emslm_diagnostic_wizard]',
                'excerpt'   => 'ویزارد تعاملی نیازسنجی ۱۵ تا ۲۴ پرسشی ویژه مدیران عامل، اداری و IT برای انتخاب دقیق‌ترین پله و ماژول‌های اپیک ۵.۰.',
                'asset_key' => 'advisor:wizard',
            ),
        );

        foreach ( $pages as $pg ) {
            $page_id = self::ensure_post_by_slug(
                'page',
                $pg['slug'],
                $pg['title'],
                $pg['content'],
                $pg['excerpt'],
                $pg['asset_key'],
                $force
            );
            $summary['pages'][ $pg['slug'] ] = $page_id;
        }

        update_option( 'emslm_growth_provisioned_version', EMSLM_VERSION, false );
        return $summary;
    }

    private static function ensure_post_by_slug( $post_type, $slug, $title, $content, $excerpt, $asset_key, $force = false ) {
        $existing = get_posts( array(
            'post_type'      => $post_type,
            'name'           => $slug,
            'post_status'    => array( 'publish', 'draft', 'private' ),
            'posts_per_page' => 1,
            'fields'         => 'ids',
        ) );

        $post_id = ! empty( $existing ) ? (int) $existing[0] : 0;

        if ( $post_id > 0 ) {
            if ( $force ) {
                wp_update_post( array(
                    'ID'           => $post_id,
                    'post_title'   => $title,
                    'post_content' => $content,
                    'post_excerpt' => $excerpt,
                ) );
            }
        } else {
            $post_id = (int) wp_insert_post( array(
                'post_type'    => $post_type,
                'post_name'    => $slug,
                'post_title'   => $title,
                'post_content' => $content,
                'post_excerpt' => $excerpt,
                'post_status'  => 'publish',
            ) );
        }

        if ( $post_id > 0 ) {
            update_post_meta( $post_id, '_emslm_growth_managed', '1' );
            update_post_meta( $post_id, '_emslm_growth_version', EMSLM_VERSION );
            if ( class_exists( 'EMSLM_Catalog' ) && $asset_key !== '' ) {
                $attach_id = EMSLM_Catalog::import_bundled_asset_to_media( $asset_key );
                if ( $attach_id > 0 && ( $force || ! has_post_thumbnail( $post_id ) ) ) {
                    set_post_thumbnail( $post_id, $attach_id );
                }
            }
        }

        return $post_id;
    }

    /**
     * 3 SEO-optimized, authoritative Persian analytical articles for CEOs, Admin Directors, and IT Managers.
     */
    public static function get_seo_articles_definitions() {
        $advisor_url  = esc_url( home_url( '/epic-advisor/' ) );
        $campaign_url = esc_url( home_url( '/epic-campaign/' ) );

        return array(
            array(
                'slug'      => 'persian-enterprise-automation-roi-vs-legacy',
                'title'     => 'تحلیل ROI اتوماسیون سازمانی بومی در سال ۱۴۰۵: چرا جایگزینی سامانه‌های سنتی با اپیک ۵.۰ در کمتر از ۴ ماه سرمایه را برمی‌گرداند؟',
                'excerpt'   => 'بررسی عددی هزینه‌های پنهان پیام‌رسان‌های عمومی، کاغذبازی دبیرخانه و اتوماسیون‌های تک‌منظوره سنتی در مقایسه با پلتفرم یکپارچه اپیک ۵.۰.',
                'asset_key' => 'campaign:hero',
                'content'   => '<div dir="rtl" style="line-height:2;font-size:15px;">'
                    . '<p>مدیران عامل سازمان‌های ۵۰ تا ۵٬۰۰۰ نفره امروز با یک تناقض هزینه‌بر روبه‌رو هستند: از یک سو هزینه اشتراک ابزارهای پراکنده (پیام‌رسان، اتوماسیون اداری سنتی، نرم‌افزار پروژه، بایگانی اسناد و ردیابی ناوگان) سالانه صدها میلیون تومان است و از سوی دیگر بسیاری از مکاتبات حساس شرکت همچنان در پیام‌رسان‌های عمومی ردوبدل می‌شود.</p>'
                    . '<h2>۱. هزینه‌های پنهان اتوماسیون‌های سنتی و ابزارهای جزیره‌ای</h2>'
                    . '<ul><li><strong>اتلاف زمان امضای مدیران:</strong> نبود کارتابل مدرن موبایل، عدم تفکیک کارتابل دستیار و وابستگی به مرورگرهای قدیمی ویندوز باعث می‌شود چرخه تصویب یک نامه خرید یا تخفیف فروش ۳ تا ۵ روز طول بکشد.</li>'
                    . '<li><strong>ریسک خروج دانش سازمانی:</strong> در نبود «سمت سازمانی مستقل» و تحویل آرشیو سمت، با تغییر یک مدیر بخشی از مکاتبات و سابقه تصمیم‌ها در حساب شخصی او باقی می‌ماند.</li>'
                    . '<li><strong>وابستگی به اینترنت و تعرفه دلاری:</strong> ابزارهای ابری و سرویس‌های AI/OCR خارجی علاوه بر خروج اسناد محرمانه، در زمان اختلال اینترنت عملاً از کار می‌افتند.</li></ul>'
                    . '<h2>۲. مزیت اقتصادی سیستم جامع مدیریتی اپیک نسخه ۵.۰.۰</h2>'
                    . '<p>نسخه ۵.۰.۰ سیستم اپیک تمام نیازهای سازمان را روی یک سرور اختصاصی داخل شرکت (ویندوز سرور یا اوبونتو) یکپارچه می‌کند: پیام‌رسان رسمی و E2EE، دبیرخانه چندشرکتی، ۲۲ فرم استاندارد ویرایش‌پذیر، طراح فرآیند BPMS 2.0، موتور OCR فارسی و نامه‌یار ۱۰۰٪ آفلاین روی سرور، امضای PKI/USB و اتصال مستقیم به نرم‌افزارهای مالی همکاران سیستم (راهکاران و سپیدار).</p>'
                    . '<h2>۳. محاسبه سریع بازگشت سرمایه (ROI)</h2>'
                    . '<p>برای یک شرکت ۳۰۰ نفره، تجمیع پیام‌رسان + اتوماسیون جامع + ۲۲ فرم فرمول‌دار + OCR آفلاین در اپیک نسبت به خرید جداگانه سامانه‌های سنتی و پرداخت سالانه پشتیبانی و ماژول‌های دلاری، بین ۴۵٪ تا ۶۵٪ صرفه‌جویی در سال اول ایجاد کرده و زمان گردش نامه‌ها را تا ۶۰٪ کاهش می‌دهد.</p>'
                    . '<p><a href="' . $advisor_url . '" style="display:inline-block;padding:12px 22px;background:#0F294A;color:#fff;border-radius:10px;text-decoration:none;font-weight:700;">شروع آزمون نیازسنجی مدیران (۳ دقیقه) ←</a> '
                    . '<a href="' . $campaign_url . '" style="display:inline-block;padding:12px 22px;background:#F97316;color:#fff;border-radius:10px;text-decoration:none;font-weight:700;margin-right:8px;">پیکربندی و برآورد آنلاین قیمت ←</a></p>'
                    . '</div>',
            ),
            array(
                'slug'      => 'offline-persian-ocr-bpms-pki-architecture',
                'title'     => 'معماری فنی امضای دیجیتال PKI/USB، OCR فارسی ۱۰۰٪ آفلاین و BPMS 2.0 در شبکه‌های ایزوله سازمانی',
                'excerpt'   => 'راهنمای مهندسی مدیران IT برای پیاده‌سازی اتوماسیون اداری ضدنفوذ با OCR داخلی Tesseract 5، امضای Ed25519 + PKCS#11، محدودیت IP/ساعت کاری و بکاپ AES-256-GCM.',
                'asset_key' => 'addon:bpms_ece_pro',
                'content'   => '<div dir="rtl" style="line-height:2;font-size:15px;">'
                    . '<p>یکی از بزرگ‌ترین چالش‌های مدیران فناوری اطلاعات و حراست، ارائه قابلیت‌های مدرن مانند OCR اسناد فارسی، جستجوی معنایی آرشیو (RAG) و امضای معتبر دیجیتال بدون ارسال حتی یک کیلوبایت داده به سرویس‌های ابری خارجی است.</p>'
                    . '<h2>۱. خط لوله ۱۰۰٪ آفلاین OCR فارسی و جستجوی معنایی روی سرور</h2>'
                    . '<p>در اپیک ۵.۰.۰، تصاویر اسکن‌شده (از اسکنر TWAIN/WIA یا دوربین موبایل) و فایل‌های PDF چندصفحه‌ای مستقیماً داخل سرور سازمان با پیش‌پردازش Sharp (افزایش کنتراست، خاکستری‌سازی و نرمال‌سازی) و موتور محلی Tesseract 5 (مدل دقیق <code>fas_best</code>) استخراج و در آرشیو ایندکس می‌شوند. نامه‌یار، خلاصه‌گر و جستجوی معنایی BM25 نیز کاملاً آفلاین عمل می‌کنند و اتصال به AI Vision یا Whisper بیرونی صرفاً به‌صورت اختیاری و خاموش در حالت پیش‌فرض است.</p>'
                    . '<h2>۲. معماری امضای دولایه (Internal CA Ed25519 + USB PKCS#11)</h2>'
                    . '<p>مدیر سیستم می‌تواند سیاست امضا را در ۴ سطح (از نرم‌افزاری داخلی تا اجبار توکن سخت‌افزاری USB برای نامه‌های صادره و محرمانه) تنظیم کند. استعلام عمومی QR تنها اصالت امضا، شماره نامه و تاریخ را تایید می‌کند و هرگز متن یا پیوست نامه را نمایش نمی‌دهد.</p>'
                    . '<h2>۳. سخت‌افزار، محدودیت IP/ساعت کاری و بکاپ رمزنگاری‌شده</h2>'
                    . '<p>سیاست ورود بر اساس رنج IP/CIDR و ساعات کاری تهران (به‌صورت سراسری، گروهی یا فردی)، زنجیره ممیزی SHA-256، بکاپ رمزنگاری‌شده AES-256-GCM با کلید بازیابی سازمانی و لایسنس آفلاین Ed25519 تضمین می‌کنند سامانه در شبکه‌های Air-Gapped نیز بدون خطا اجرا شود.</p>'
                    . '<p><a href="' . $advisor_url . '" style="display:inline-block;padding:12px 22px;background:#0F294A;color:#fff;border-radius:10px;text-decoration:none;font-weight:700;">ارزیابی معماری فنی سازمان شما ←</a></p>'
                    . '</div>',
            ),
            array(
                'slug'      => 'holding-multi-company-distribution-erp-guide',
                'title'     => 'راهنمای تحول دیجیتال هلدینگ‌ها و شرکت‌های پخش: چنددبیرخانه‌ای، فرم‌های فرجه بدهی و اتصال به همکاران سیستم (راهکاران)',
                'excerpt'   => 'چگونه هلدینگ‌ها و شرکت‌های توزیع و پخش با فرم‌های فرمول‌دار (درخواست کالا، سقف چک، فرجه بدهی)، ردیابی GPS و وب‌هوک راهکاران خطای فروش و مالی را به صفر می‌رسانند.',
                'asset_key' => 'addon:multi_company_holding',
                'content'   => '<div dir="rtl" style="line-height:2;font-size:15px;">'
                    . '<p>هلدینگ‌ها و شرکت‌های پخش سراسری با سه گلوگاه همیشگی مواجه‌اند: تعدد دبیرخانه‌ها و سربرگ‌های شرکت‌های تابعه، تاییدیه‌های حساس فروش (تخفیف، افزایش سقف چک، فرجه بدهی مشتریان) و شکاف میان اتوماسیون اداری و سیستم مالی همکاران سیستم (راهکاران و سپیدار).</p>'
                    . '<h2>۱. هلدینگ چندشرکتی و سوییچر چندسمتی مدیران</h2>'
                    . '<p>در اپیک ۵.۰.۰ هر شرکت تابعه دارای دبیرخانه، سربرگ، مهر و اندیکاتور شماره‌گذاری مستقل است (و این قابلیت در پله‌های Enterprise و Premium+ کاملاً رایگان ارائه می‌شود). مدیرانی که هم‌زمان در چند شرکت عضو هیئت‌مدیره یا مدیرعامل هستند با یک کلیک در وب و موبایل بین سمت‌های خود جابه‌جا می‌شوند.</p>'
                    . '<h2>۲. ۲۲ فرم استاندارد ویرایش‌پذیر ویژه پخش، بازرگانی و صنعت</h2>'
                    . '<p>فرم‌های آماده شامل <strong>درخواست کالا از انبار</strong> (با جدول چندردیفه Master-Detail و جمع کل خودکار)، <strong>درخواست تخفیف فروش</strong>، <strong>افزایش سقف اعتبار/چک مشتری</strong> و <strong>درخواست فرجه بدهی پخش</strong> همگی با کنترل دقیق کدملی (Mod-11)، شماره شبا (Mod-97) و گردش کار تایید سلسله‌مراتبی BPMS آماده بهره‌برداری هستند.</p>'
                    . '<h2>۳. اتصال رسمی به همکاران سیستم (راهکاران و سپیدار)</h2>'
                    . '<p>به‌محض تایید نهایی هر فرم یا سند در BPMS، رویداد با امضای امن HMAC-SHA256 و قالب نگاشت رسمی (Payload Mapper) به وب‌سرویس راهکاران یا سپیدار ارسال می‌شود تا از ثبت تکراری و مغایرت مالی جلوگیری گردد.</p>'
                    . '<p><a href="' . $campaign_url . '" style="display:inline-block;padding:12px 22px;background:#F97316;color:#fff;border-radius:10px;text-decoration:none;font-weight:700;">ساخت بسته اختصاصی هلدینگ و پخش ←</a></p>'
                    . '</div>',
            ),
        );
    }

    /**
     * Shortcode: [emslm_campaign_landing]
     * Interactive All-in-One Campaign Configurator (5 Tiers + 8 Add-ons + Live Toman Estimator).
     */
    public static function render_campaign_landing_shortcode( $atts = array() ) {
        $manifest = EMSLM_Manifest::get_manifest();
        $tiers    = isset( $manifest['tiers'] ) && is_array( $manifest['tiers'] ) ? $manifest['tiers'] : array();
        $modules  = isset( $manifest['modules'] ) && is_array( $manifest['modules'] ) ? $manifest['modules'] : array();
        $addons   = array();
        foreach ( $modules as $mid => $m ) {
            if ( ! empty( $m['isPaidAddon'] ) ) {
                $addons[ $mid ] = $m;
            }
        }

        // Resolve live WooCommerce prices if products exist, fallback to suggested Toman prices
        $price_map = array();
        $url_map   = array();
        if ( class_exists( 'EMSLM_Catalog' ) ) {
            foreach ( EMSLM_Catalog::get_all_catalog_items() as $item ) {
                $slug = (string) ( $item['slug'] ?? '' );
                if ( $slug !== '' ) {
                    $p = isset( $item['price'] ) ? (float) $item['price'] : 0;
                    if ( $p > 0 ) {
                        $price_map[ $slug ] = (int) $p;
                    }
                    if ( ! empty( $item['wc_url'] ) ) {
                        $url_map[ $slug ] = (string) $item['wc_url'];
                    }
                }
            }
        }

        $hero_img = EMSLM_PLUGIN_URL . 'assets/images/campaign-hero.png';
        $advisor_url = home_url( '/epic-advisor/' );

        $tier_payload = array();
        foreach ( $tiers as $tid => $t ) {
            $tier_payload[] = array(
                'id'           => $tid,
                'name'         => (string) ( $t['nameFa'] ?? $tid ),
                'maxUsers'     => (int) ( $t['maxUsers'] ?? 100 ),
                'price'        => isset( $price_map[ $tid ] ) ? $price_map[ $tid ] : (int) ( $t['suggestedPriceIrr'] ?? 0 ),
                'entitlements' => isset( $t['defaultEntitlements'] ) ? array_values( (array) $t['defaultEntitlements'] ) : array(),
                'url'          => isset( $url_map[ $tid ] ) ? $url_map[ $tid ] : home_url( '/shop/' ),
            );
        }
        $addon_payload = array();
        foreach ( $addons as $aid => $a ) {
            $addon_payload[] = array(
                'id'    => $aid,
                'name'  => (string) ( $a['nameFa'] ?? $aid ),
                'desc'  => (string) ( $a['descriptionFa'] ?? '' ),
                'price' => isset( $price_map[ $aid ] ) ? $price_map[ $aid ] : (int) ( $a['suggestedPriceIrr'] ?? 0 ),
                'url'   => isset( $url_map[ $aid ] ) ? $url_map[ $aid ] : home_url( '/shop/' ),
            );
        }

        ob_start();
        ?>
        <section class="emslm-campaign-v5" dir="rtl" style="font-family:inherit;max-width:1180px;margin:24px auto;padding:0 16px;color:#0F172A;">
            <div style="background:linear-gradient(135deg,#0B1F3A 0%,#133A63 100%);color:#fff;border-radius:22px;overflow:hidden;display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));align-items:center;box-shadow:0 18px 44px rgba(11,31,58,0.22);">
                <div style="padding:34px 32px;">
                    <span style="display:inline-block;background:#F97316;color:#fff;padding:5px 14px;border-radius:999px;font-size:12px;font-weight:700;margin-bottom:12px;">نسخه ۵.۰.۰ // اتوماسیون تراز اول + BPMS + OCR آفلاین</span>
                    <h1 style="margin:0 0 12px;font-size:28px;line-height:1.45;color:#fff;">بسته اختصاصی سازمان خود را در ۶۰ ثانیه پیکربندی کنید</h1>
                    <p style="margin:0 0 20px;font-size:14.5px;line-height:1.9;color:#CBD5E1;">پله کاربری و ماژول‌های مورد نیازتان را انتخاب کنید تا جمع سرمایه‌گذاری تومانی، ماژول‌های رایگان درون هر پله (مانند هلدینگ چندشرکتی رایگان در Enterprise و Premium+) و مسیر استقرار شما در لحظه محاسبه شود.</p>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;">
                        <a href="#emslm-cfg-box" style="background:#F97316;color:#fff;padding:12px 22px;border-radius:12px;font-weight:700;text-decoration:none;">شروع پیکربندی آنلاین ↓</a>
                        <a href="<?php echo esc_url( $advisor_url ); ?>" style="background:rgba(255,255,255,0.12);color:#fff;border:1px solid rgba(255,255,255,0.28);padding:12px 22px;border-radius:12px;font-weight:700;text-decoration:none;">نیازسنجی هوشمند ۱۵ تا ۲۴ پرسشی ←</a>
                    </div>
                </div>
                <div style="padding:18px;">
                    <img src="<?php echo esc_url( $hero_img ); ?>" alt="کمپین سیستم جامع مدیریتی اپیک ۵.۰" style="width:100%;height:auto;border-radius:16px;display:block;box-shadow:0 12px 28px rgba(0,0,0,0.35);">
                </div>
            </div>

            <div id="emslm-cfg-box" style="margin-top:28px;background:#fff;border:1px solid #E2E8F0;border-radius:20px;padding:28px;box-shadow:0 10px 30px rgba(15,41,74,0.06);">
                <h2 style="margin:0 0 6px;font-size:21px;color:#0F294A;">۱. انتخاب پله اصلی سازمان (۵ پله شفاف)</h2>
                <p style="margin:0 0 18px;font-size:13.5px;color:#475569;">ماژول‌هایی که از پیش در پله انتخابی فعال و رایگان هستند به‌صورت خودکار علامت‌گذاری می‌شوند.</p>
                <div id="emslm-cfg-tiers" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:12px;margin-bottom:26px;"></div>

                <h2 style="margin:0 0 6px;font-size:21px;color:#0F294A;">۲. انتخاب ماژول‌های افزایشی تخصصی (۸ ماژول)</h2>
                <p style="margin:0 0 18px;font-size:13.5px;color:#475569;">همگی با توکن امضاشده Ed25519 بدون نصب مجدد در سرور سازمان شما فعال می‌شوند.</p>
                <div id="emslm-cfg-addons" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:12px;margin-bottom:26px;"></div>

                <div style="background:#F8FAFC;border:2px solid #0F294A;border-radius:16px;padding:20px 24px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;">
                    <div>
                        <div style="font-size:13px;color:#475569;">برآورد شفاف سرمایه‌گذاری بسته انتخابی شما:</div>
                        <div id="emslm-cfg-total" style="font-size:26px;font-weight:800;color:#0F294A;margin-top:4px;">—</div>
                        <div id="emslm-cfg-note" style="font-size:12.5px;color:#059669;margin-top:4px;"></div>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;">
                        <a id="emslm-cfg-buy" href="<?php echo esc_url( home_url( '/shop/' ) ); ?>" style="background:#0F294A;color:#fff;padding:13px 24px;border-radius:12px;font-weight:700;text-decoration:none;">مشاهده و سفارش پله انتخابی ←</a>
                        <a href="<?php echo esc_url( $advisor_url ); ?>" style="background:#F97316;color:#fff;padding:13px 22px;border-radius:12px;font-weight:700;text-decoration:none;">دریافت پیش‌فاکتور و مشاوره تخصصی</a>
                    </div>
                </div>
            </div>
        </section>

        <script>
        (function(){
            var tiers = <?php echo wp_json_encode( $tier_payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?>;
            var addons = <?php echo wp_json_encode( $addon_payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?>;
            var selectedTier = tiers.length > 2 ? tiers[2].id : (tiers[0] ? tiers[0].id : 'engineering');
            var selectedAddons = {};
            var fmt = function(n){ return Number(n||0).toLocaleString('fa-IR') + ' تومان'; };

            function render(){
                var tWrap = document.getElementById('emslm-cfg-tiers');
                var aWrap = document.getElementById('emslm-cfg-addons');
                if(!tWrap || !aWrap) return;
                var activeTier = tiers.find(function(x){ return x.id === selectedTier; }) || tiers[0];
                if(!activeTier) return;

                tWrap.innerHTML = '';
                tiers.forEach(function(t){
                    var on = t.id === activeTier.id;
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.style.cssText = 'text-align:right;cursor:pointer;padding:16px;border-radius:14px;border:2px solid '+(on?'#F97316':'#E2E8F0')+';background:'+(on?'#FFF7ED':'#FFFFFF')+';';
                    btn.innerHTML = '<div style="font-weight:800;font-size:15px;color:#0F294A;">'+t.name+'</div>'
                        + '<div style="font-size:12px;color:#64748B;margin:4px 0;">تا '+Number(t.maxUsers).toLocaleString('fa-IR')+' کاربر فعال</div>'
                        + '<div style="font-weight:800;font-size:14px;color:#F97316;margin-top:8px;">'+fmt(t.price)+'</div>';
                    btn.onclick = function(){ selectedTier = t.id; render(); };
                    tWrap.appendChild(btn);
                });

                aWrap.innerHTML = '';
                var total = Number(activeTier.price || 0);
                var includedCount = 0;
                addons.forEach(function(a){
                    var isInc = (activeTier.entitlements || []).indexOf(a.id) !== -1;
                    if(isInc) includedCount++;
                    var checked = isInc || !!selectedAddons[a.id];
                    if(!isInc && checked) total += Number(a.price || 0);
                    var lbl = document.createElement('label');
                    lbl.style.cssText = 'display:block;cursor:'+(isInc?'default':'pointer')+';padding:14px;border-radius:14px;border:1.5px solid '+(isInc?'#10B981':(checked?'#0F294A':'#E2E8F0'))+';background:'+(isInc?'#ECFDF5':(checked?'#F8FAFC':'#FFFFFF'))+';';
                    lbl.innerHTML = '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">'
                        + '<span style="font-weight:700;font-size:13.5px;color:#0F294A;"><input type="checkbox" '+(checked?'checked':'')+' '+(isInc?'disabled':'')+' style="margin-left:8px;">'+a.name+'</span>'
                        + '<span style="font-size:11.5px;font-weight:700;color:'+(isInc?'#059669':'#F97316')+';">'+(isInc?'رایگان در این پله':fmt(a.price))+'</span>'
                        + '</div>'
                        + '<div style="font-size:12px;color:#64748B;margin-top:6px;line-height:1.6;">'+a.desc+'</div>';
                    var cb = lbl.querySelector('input');
                    if(cb && !isInc){
                        cb.onchange = function(){ selectedAddons[a.id] = cb.checked; render(); };
                    }
                    aWrap.appendChild(lbl);
                });

                document.getElementById('emslm-cfg-total').textContent = fmt(total);
                document.getElementById('emslm-cfg-note').textContent = 'شامل ' + includedCount + ' ماژول فعال رایگان در پله ' + activeTier.name + ' · نصب ۱۰۰٪ روی سرور اختصاصی سازمان شما';
                document.getElementById('emslm-cfg-buy').href = activeTier.url || '#';
            }
            render();
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: [emslm_diagnostic_wizard]
     * Interactive 15–24 Question Algorithmic Branching Diagnostic Advisor Wizard for CEOs, Admin Directors & IT Managers.
     */
    public static function render_diagnostic_wizard_shortcode( $atts = array() ) {
        $wizard_img = EMSLM_PLUGIN_URL . 'assets/images/advisor-wizard.png';
        $ajax_url   = admin_url( 'admin-ajax.php' );
        $nonce      = wp_create_nonce( self::NONCE_ACTION );

        $questions = self::get_advisor_questions();

        ob_start();
        ?>
        <section class="emslm-advisor-v5" dir="rtl" style="font-family:inherit;max-width:980px;margin:24px auto;padding:0 16px;color:#0F172A;">
            <div style="background:linear-gradient(135deg,#0B1F3A 0%,#163B66 100%);color:#fff;border-radius:22px;overflow:hidden;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));align-items:center;box-shadow:0 16px 40px rgba(11,31,58,0.2);">
                <div style="padding:30px;">
                    <span style="display:inline-block;background:#F97316;color:#fff;padding:5px 14px;border-radius:999px;font-size:12px;font-weight:700;margin-bottom:10px;">مشاور هوشمند الگوریتمی نسخه ۵.۰</span>
                    <h1 style="margin:0 0 10px;font-size:25px;line-height:1.45;color:#fff;">نیازسنجی تخصصی اتوماسیون سازمانی برای مدیران عامل، اداری و IT</h1>
                    <p style="margin:0;font-size:14px;line-height:1.85;color:#CBD5E1;">با پاسخ به ۱۵ تا ۲۴ پرسش شاخه‌ای هوشمند (متناسب با نقش و ساختار سازمان شما)، سیستم دقیق‌ترین پله فروش، ماژول‌های ضروری، سخت‌افزار پیشنهادی و برآورد شفاف تومانی را تولید کرده و در صورت تمایل مستقیم به واحد مهندسی فروش (CRM + تیکت + پیامک) ارسال می‌کند.</p>
                </div>
                <div style="padding:16px;">
                    <img src="<?php echo esc_url( $wizard_img ); ?>" alt="ویزارد مشاور هوشمند اپیک ۵.۰" style="width:100%;height:auto;border-radius:14px;display:block;">
                </div>
            </div>

            <div id="emslm-adv-card" style="margin-top:24px;background:#fff;border:1px solid #E2E8F0;border-radius:20px;padding:28px;box-shadow:0 10px 30px rgba(15,41,74,0.06);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <span id="emslm-adv-step-lbl" style="font-size:13px;font-weight:700;color:#0F294A;">پرسش ۱</span>
                    <span id="emslm-adv-pct" style="font-size:12.5px;color:#64748B;">۰٪</span>
                </div>
                <div style="height:8px;background:#E2E8F0;border-radius:999px;overflow:hidden;margin-bottom:24px;">
                    <div id="emslm-adv-bar" style="height:100%;width:5%;background:linear-gradient(90deg,#0F294A,#F97316);transition:width .25s ease;"></div>
                </div>

                <div id="emslm-adv-stage"></div>

                <div id="emslm-adv-nav" style="display:flex;justify-content:space-between;margin-top:24px;padding-top:16px;border-top:1px solid #F1F5F9;">
                    <button type="button" id="emslm-adv-prev" style="padding:10px 18px;border-radius:10px;border:1px solid #CBD5E1;background:#fff;color:#334155;font-weight:700;cursor:pointer;">→ پرسش قبلی</button>
                    <button type="button" id="emslm-adv-next" style="padding:10px 24px;border-radius:10px;border:none;background:#0F294A;color:#fff;font-weight:700;cursor:pointer;">ادامه ←</button>
                </div>
            </div>
        </section>

        <script>
        (function(){
            var ALL_Q = <?php echo wp_json_encode( $questions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?>;
            var AJAX_URL = <?php echo wp_json_encode( $ajax_url ); ?>;
            var NONCE = <?php echo wp_json_encode( $nonce ); ?>;
            var answers = {};
            var idx = 0;

            function getVisibleQuestions(){
                return ALL_Q.filter(function(q){
                    if(!q.showIf) return true;
                    var val = answers[q.showIf.key];
                    if(!val) return false;
                    if(Array.isArray(q.showIf.in)) return q.showIf.in.indexOf(val) !== -1;
                    return val === q.showIf.equals;
                });
            }

            function computeRecommendation(){
                var staff = answers.staff_count || '100_300';
                var companies = answers.companies_count || '1';
                var tier = 'basic';
                if(staff === 'under_100') tier = 'basic';
                else if(staff === '100_300') tier = 'economic';
                else if(staff === '300_1000') tier = 'engineering';
                else if(staff === '1000_5000') tier = 'enterprise';
                else tier = 'premium_plus';

                if((answers.office_need === 'full_dms' || answers.bpms_forms === 'yes') && (tier === 'basic' || tier === 'economic')) {
                    tier = 'engineering';
                }
                if(answers.ad_siem_dlp === 'required' && (staff === '1000_5000' || staff === 'over_5000')) {
                    tier = 'premium_plus';
                }

                var addons = [];
                if(answers.bpms_forms === 'yes' || answers.offline_ocr === 'yes' || answers.pki_usb === 'yes' || answers.erp_link === 'rahkaran' || answers.erp_link === 'sepidar' || answers.ece_mail === 'yes') {
                    if(tier !== 'premium_plus') addons.push('bpms_ece_pro');
                }
                if(companies !== '1' && tier !== 'enterprise' && tier !== 'premium_plus') {
                    addons.push('multi_company_holding');
                }
                if(answers.field_gps === 'yes' && tier !== 'enterprise' && tier !== 'premium_plus') {
                    addons.push('tracking_antispoof');
                }
                if(answers.ptt_calls === 'yes' && tier !== 'enterprise' && tier !== 'premium_plus') {
                    addons.push('livekit_ptt');
                }
                if(answers.ai_rag === 'yes' && tier !== 'enterprise' && tier !== 'premium_plus') {
                    addons.push('ai_gateway');
                }
                if(answers.ad_siem_dlp === 'required' && tier !== 'premium_plus') {
                    addons.push('enterprise_iam_siem_dlp');
                }
                if(answers.static_ip === 'no') {
                    addons.push('smartconnect_proxy');
                }

                var tierNames = {
                    basic: 'پله پایه (Basic — تا ۱۰۰ نفر)',
                    economic: 'پله اقتصادی (Economic — تا ۳۰۰ نفر)',
                    engineering: 'پله مهندسی (Engineering — تا ۱٬۰۰۰ نفر)',
                    enterprise: 'پله سازمانی (Enterprise — تا ۵٬۰۰۰ نفر · هلدینگ رایگان)',
                    premium_plus: 'پله پریمیوم پلاس (Premium+ — تا ۱۰۰٬۰۰۰ نفر · همه ۸ ماژول)'
                };
                var addonNames = {
                    office_full: 'اتوماسیون اداری جامع و DMS',
                    bpms_ece_pro: 'BPMS 2.0، ۲۲ فرم، OCR آفلاین، PKI/USB، ECE و ERP راهکاران (بسته جامع)',
                    bpms_workflow_engine: 'موتور BPMS 2.0 و ۲۲ فرم فرمول‌دار',
                    ai_ocr_speech_pack: 'بسته OCR فارسی آفلاین و گفتار/تایپ صوتی (Piper/Vosk)',
                    pki_usb_token_pack: 'امضای چندنفره PKI، توکن USB و QR امن',
                    ece_erp_connector: 'تبادل ملی ECE، دروازه ایمیل و ERP راهکاران/سپیدار',
                    bulk_migration_suite: 'درون‌ریزی جامع CSV/XLSX و آرشیو سیستم قبلی',
                    multi_company_holding: 'هلدینگ چندشرکتی و چنددبیرخانه‌ای',
                    ai_gateway: 'درگاه هوش مصنوعی و RAG دبیرخانه',
                    tracking_antispoof: 'ردیابی میدانی GPS و نقشه رایگان ایران',
                    livekit_ptt: 'تماس گروهی HD و بی‌سیم واکی‌تاکی PTT',
                    enterprise_iam_siem_dlp: 'امنیت پیشرفته AD/SIEM/DLP',
                    smartconnect_proxy: 'دروازه اتصال بدون آی‌پی ثابت SmartConnect',
                    sayad_cheque_pro: 'استعلام چک صیادی اپیک / Epic Sayad Cheque Pro (ماژول تجاری مستقل)'
                };
                var tierPrice = { basic: 29000000, economic: 59000000, engineering: 115000000, enterprise: 245000000, premium_plus: 490000000 };
                var addonPrice = { office_full: 35000000, bpms_ece_pro: 48000000, bpms_workflow_engine: 22000000, ai_ocr_speech_pack: 18000000, pki_usb_token_pack: 14000000, ece_erp_connector: 16000000, bulk_migration_suite: 12000000, multi_company_holding: 24000000, ai_gateway: 29000000, tracking_antispoof: 39000000, livekit_ptt: 32000000, enterprise_iam_siem_dlp: 55000000, smartconnect_proxy: 10000000, sayad_cheque_pro: 40000000 };

                var total = tierPrice[tier] || 0;
                addons.forEach(function(a){ total += (addonPrice[a] || 0); });

                return {
                    tier: tier,
                    tierName: tierNames[tier] || tier,
                    addons: addons,
                    addonLabels: addons.map(function(a){ return addonNames[a] || a; }),
                    estimatedTotalToman: total,
                    deploymentDays: (tier === 'basic' || tier === 'economic') ? '۱ تا ۲ روز کاری' : '۲ تا ۴ روز کاری'
                };
            }

            function renderStage(){
                var list = getVisibleQuestions();
                var stage = document.getElementById('emslm-adv-stage');
                var prevBtn = document.getElementById('emslm-adv-prev');
                var nextBtn = document.getElementById('emslm-adv-next');
                var lbl = document.getElementById('emslm-adv-step-lbl');
                var pct = document.getElementById('emslm-adv-pct');
                var bar = document.getElementById('emslm-adv-bar');

                if(idx >= list.length){
                    var rec = computeRecommendation();
                    lbl.textContent = 'گزارش نهایی مشاور هوشمند و ثبت درخواست';
                    pct.textContent = '۱۰۰٪';
                    bar.style.width = '100%';
                    nextBtn.style.display = 'none';
                    prevBtn.style.display = 'inline-block';

                    stage.innerHTML = '<div style="background:#F8FAFC;border:2px solid #0F294A;border-radius:16px;padding:20px;margin-bottom:20px;">'
                        + '<div style="font-size:12.5px;color:#F97316;font-weight:800;">نتیجه تحلیل الگوریتمی ('+list.length+' معیار بررسی شد)</div>'
                        + '<h2 style="margin:6px 0 8px;color:#0F294A;font-size:21px;">پیشنهاد دقیق: '+rec.tierName+'</h2>'
                        + '<div style="font-size:13.5px;color:#334155;margin-bottom:10px;"><strong>ماژول‌های افزایشی پیشنهادی:</strong> ' + (rec.addonLabels.length ? rec.addonLabels.join(' ، ') : 'تمامی نیازهای شما در پله انتخابی پوشش داده شده است.') + '</div>'
                        + '<div style="display:flex;flex-wrap:wrap;gap:16px;font-size:14px;">'
                        + '<div><span>برآورد سرمایه‌گذاری سال اول: </span><strong style="color:#0F294A;">'+Number(rec.estimatedTotalToman).toLocaleString('fa-IR')+' تومان</strong></div>'
                        + '<div><span>زمان استقرار تخمینی: </span><strong style="color:#059669;">'+rec.deploymentDays+'</strong></div>'
                        + '</div></div>'
                        + '<form id="emslm-adv-lead-form" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">'
                        + '<input name="full_name" required placeholder="نام و نام خانوادگی مدیر *" style="padding:12px;border:1px solid #CBD5E1;border-radius:10px;">'
                        + '<input name="organization" required placeholder="نام سازمان / هلدینگ *" style="padding:12px;border:1px solid #CBD5E1;border-radius:10px;">'
                        + '<input name="phone" required placeholder="شماره موبایل (مثال 0912...) *" dir="ltr" style="padding:12px;border:1px solid #CBD5E1;border-radius:10px;text-align:left;">'
                        + '<input name="email" type="email" placeholder="ایمیل سازمانی (اختیاری)" dir="ltr" style="padding:12px;border:1px solid #CBD5E1;border-radius:10px;text-align:left;">'
                        + '<textarea name="notes" rows="2" placeholder="توضیحات تکمیلی یا زمان مناسب تماس (اختیاری)" style="grid-column:1/-1;padding:12px;border:1px solid #CBD5E1;border-radius:10px;"></textarea>'
                        + '<div style="grid-column:1/-1;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">'
                        + '<button type="submit" style="background:#F97316;color:#fff;border:none;padding:13px 26px;border-radius:12px;font-weight:800;cursor:pointer;">ثبت درخواست مشاوره و دریافت پیش‌فاکتور رسمی ←</button>'
                        + '<span id="emslm-adv-status" style="font-size:13px;font-weight:700;"></span>'
                        + '</div></form>';

                    var form = document.getElementById('emslm-adv-lead-form');
                    form.onsubmit = function(e){
                        e.preventDefault();
                        var st = document.getElementById('emslm-adv-status');
                        st.style.color = '#0F294A';
                        st.textContent = 'در حال ثبت در CRM و ارسال کد پیگیری...';
                        var fd = new FormData(form);
                        fd.append('action', 'emslm_submit_advisor');
                        fd.append('nonce', NONCE);
                        fd.append('recommendation_json', JSON.stringify(rec));
                        fd.append('answers_json', JSON.stringify(answers));
                        fetch(AJAX_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
                            .then(function(r){ return r.json(); })
                            .then(function(res){
                                if(res && res.success){
                                    st.style.color = '#059669';
                                    st.textContent = (res.data && res.data.message) ? res.data.message : 'درخواست شما با موفقیت ثبت شد.';
                                    form.querySelector('button[type="submit"]').disabled = true;
                                } else {
                                    st.style.color = '#DC2626';
                                    st.textContent = (res && res.data && res.data.message) ? res.data.message : 'خطا در ثبت اطلاعات؛ لطفاً دوباره تلاش کنید.';
                                }
                            })
                            .catch(function(){
                                st.style.color = '#DC2626';
                                st.textContent = 'خطای ارتباط با سرور.';
                            });
                    };
                    return;
                }

                var q = list[idx];
                var p = Math.round(((idx + 1) / list.length) * 100);
                lbl.textContent = 'پرسش ' + (idx + 1) + ' از ' + list.length + ' · ' + q.section;
                pct.textContent = p + '٪';
                bar.style.width = p + '%';
                prevBtn.style.display = idx === 0 ? 'none' : 'inline-block';
                nextBtn.style.display = 'inline-block';
                nextBtn.textContent = (idx === list.length - 1) ? 'محاسبه پیشنهاد هوشمند ←' : 'پرسش بعدی ←';

                var html = '<h2 style="margin:0 0 8px;font-size:19px;color:#0F294A;">' + q.title + '</h2>';
                if(q.hint) html += '<p style="margin:0 0 16px;font-size:13px;color:#64748B;">' + q.hint + '</p>';
                html += '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;">';
                q.options.forEach(function(opt){
                    var sel = answers[q.key] === opt.value;
                    html += '<button type="button" data-val="'+opt.value+'" class="emslm-adv-opt" style="text-align:right;cursor:pointer;padding:14px 16px;border-radius:12px;border:2px solid '+(sel?'#F97316':'#E2E8F0')+';background:'+(sel?'#FFF7ED':'#FFFFFF')+';color:#0F172A;font-size:13.5px;font-weight:700;">'
                        + opt.label
                        + (opt.desc ? '<div style="font-size:11.5px;font-weight:400;color:#64748B;margin-top:4px;">'+opt.desc+'</div>' : '')
                        + '</button>';
                });
                html += '</div>';
                stage.innerHTML = html;

                stage.querySelectorAll('.emslm-adv-opt').forEach(function(b){
                    b.onclick = function(){
                        answers[q.key] = b.getAttribute('data-val');
                        idx++;
                        renderStage();
                    };
                });
            }

            document.getElementById('emslm-adv-prev').onclick = function(){ if(idx > 0){ idx--; renderStage(); } };
            document.getElementById('emslm-adv-next').onclick = function(){
                var list = getVisibleQuestions();
                if(idx < list.length && !answers[list[idx].key]) {
                    answers[list[idx].key] = list[idx].options[0].value;
                }
                idx++;
                renderStage();
            };
            renderStage();
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    /**
     * 20 branching questions (yields 15–20 tailored questions depending on role and company complexity).
     */
    public static function get_advisor_questions() {
        return array(
            array(
                'key' => 'role', 'section' => 'شناخت نقش تصمیم‌گیر',
                'title' => 'جایگاه شما در سازمان کدام است؟',
                'hint' => 'پرسش‌های بعدی متناسب با دیدگاه مدیریتی، اداری یا فنی شما تنظیم می‌شوند.',
                'options' => array(
                    array( 'value' => 'ceo', 'label' => 'مدیرعامل / عضو هیئت‌مدیره', 'desc' => 'تمرکز بر ROI، شفافیت گزارش‌ها، کارتابل موبایل و کنترل هلدینگ' ),
                    array( 'value' => 'admin', 'label' => 'مدیر اداری / دبیرخانه / عملیات', 'desc' => 'تمرکز بر گردش کار، فرم‌ها، کارتابل دستیار و آرشیو اسناد' ),
                    array( 'value' => 'it', 'label' => 'مدیر IT / امنیت اطلاعات', 'desc' => 'تمرکز بر معماری سرور، شبکه ایزوله، PKI/USB، ERP و بکاپ' ),
                ),
            ),
            array(
                'key' => 'staff_count', 'section' => 'مقیاس سازمان',
                'title' => 'تعداد کل پرسنل فعال سازمان (یا گروه شرکت‌ها) چقدر است؟',
                'options' => array(
                    array( 'value' => 'under_100', 'label' => 'کمتر از ۱۰۰ نفر' ),
                    array( 'value' => '100_300', 'label' => 'بین ۱۰۰ تا ۳۰۰ نفر' ),
                    array( 'value' => '300_1000', 'label' => 'بین ۳۰۰ تا ۱٬۰۰۰ نفر' ),
                    array( 'value' => '1000_5000', 'label' => 'بین ۱٬۰۰۰ تا ۵٬۰۰۰ نفر' ),
                    array( 'value' => 'over_5000', 'label' => 'بالای ۵٬۰۰۰ نفر (مقیاس هلدینگ ملی)' ),
                ),
            ),
            array(
                'key' => 'companies_count', 'section' => 'ساختار حقوقی',
                'title' => 'چند شرکت تابعه یا دبیرخانه مستقل با سربرگ و مهر جداگانه دارید؟',
                'options' => array(
                    array( 'value' => '1', 'label' => 'فقط ۱ شرکت (تک‌دبیرخانه‌ای)' ),
                    array( 'value' => '2_5', 'label' => '۲ تا ۵ شرکت تابعه (هلدینگ متوسط)' ),
                    array( 'value' => 'over_5', 'label' => 'بیش از ۵ شرکت تابعه (هلدینگ بزرگ)' ),
                ),
            ),
            array(
                'key' => 'industry', 'section' => 'حوزه فعالیت',
                'title' => 'صنعت اصلی سازمان شما کدام است؟',
                'options' => array(
                    array( 'value' => 'distribution', 'label' => 'پخش سراسری، بازرگانی و فروش' ),
                    array( 'value' => 'manufacturing', 'label' => 'کارخانه، تولید و مجتمع صنعتی' ),
                    array( 'value' => 'engineering', 'label' => 'مهندسی، پیمانکاری و پروژه‌محور' ),
                    array( 'value' => 'services', 'label' => 'خدمات، درمان، مالی یا دفتر مرکزی' ),
                ),
            ),
            array(
                'key' => 'office_need', 'section' => 'اتوماسیون اداری',
                'title' => 'سطح نیاز شما به دبیرخانه، پروژه و بایگانی اسناد چیست؟',
                'options' => array(
                    array( 'value' => 'chat_only', 'label' => 'فقط پیام‌رسان امن داخلی و فایل' ),
                    array( 'value' => 'basic_office', 'label' => 'دبیرخانه پایه، کارتابل و امضای دیجیتال' ),
                    array( 'value' => 'full_dms', 'label' => 'اتوماسیون جامع، سمت مستقل، کانبان و بایگانی DMS' ),
                ),
            ),
            array(
                'key' => 'executive_assistant', 'section' => 'مدیریت دفتر مدیرعامل',
                'title' => 'آیا مدیرعامل یا معاونان نیاز به «کارتابل دستیار / رئیس دفتر» (بدون حق امضا و با عبور خودکار نامه‌های محرمانه) دارند؟',
                'options' => array(
                    array( 'value' => 'yes', 'label' => 'بله، تفکیک نامه‌های عادی و محرمانه ضروری است' ),
                    array( 'value' => 'no', 'label' => 'خیر، کارتابل مستقیم کافی است' ),
                ),
            ),
            array(
                'key' => 'bpms_forms', 'section' => 'فرآیندها و فرم‌ساز',
                'title' => 'آیا نیاز به طراح فرآیند BPMS 2.0 و فرم‌های فرمول‌دار (درخواست کالا، تخفیف، افزایش سقف چک، فرجه بدهی) دارید؟',
                'options' => array(
                    array( 'value' => 'yes', 'label' => 'بله، فرآیندهای شرطی و فرم‌های استاندارد نیاز داریم' ),
                    array( 'value' => 'no', 'label' => 'فعلاً فرم‌های ساده کافی است' ),
                ),
            ),
            array(
                'key' => 'distribution_forms', 'section' => 'فرآیندهای تخصصی فروش و پخش',
                'showIf' => array( 'key' => 'industry', 'in' => array( 'distribution', 'manufacturing' ) ),
                'title' => 'کدام فرم‌های عملیاتی در سازمان شما بیشترین حجم روزانه را دارند؟',
                'options' => array(
                    array( 'value' => 'credit_debt', 'label' => 'تخفیف فروش، افزایش سقف چک و فرجه بدهی پخش' ),
                    array( 'value' => 'warehouse', 'label' => 'درخواست کالا از انبار (چندردیفه) و خرید' ),
                    array( 'value' => 'both', 'label' => 'هر دو مجموعه (فروش + انبار و تدارکات)' ),
                ),
            ),
            array(
                'key' => 'offline_ocr', 'section' => 'OCR و هوشمندسازی آفلاین',
                'title' => 'آیا تبدیل نامه‌های اسکن‌شده و PDF فارسی به متن جستجوپذیر (OCR ۱۰۰٪ آفلاین روی سرور) برای شما مهم است؟',
                'options' => array(
                    array( 'value' => 'yes', 'label' => 'بله، OCR فارسی آفلاین روی سرور نیاز داریم' ),
                    array( 'value' => 'no', 'label' => 'خیر، فعلاً اولویت نیست' ),
                ),
            ),
            array(
                'key' => 'voice_tools', 'section' => 'بهره‌وری مدیران',
                'title' => 'آیا تایپ صوتی فارسی در ادیتور و خوانش صوتی نامه‌ها (Voice Reader) در وب و موبایل مورد نیاز است؟',
                'options' => array(
                    array( 'value' => 'yes', 'label' => 'بله، برای سرعت پاسخ‌دهی مدیران بسیار مفید است' ),
                    array( 'value' => 'no', 'label' => 'فعلاً نیاز نیست' ),
                ),
            ),
            array(
                'key' => 'pki_usb', 'section' => 'امضای دیجیتال و اصالت',
                'title' => 'سطح مورد نیاز برای امضای دیجیتال نامه‌ها و قراردادها کدام است؟',
                'options' => array(
                    array( 'value' => 'internal_only', 'label' => 'امضای دیجیتال داخلی Ed25519 + استعلام QR' ),
                    array( 'value' => 'yes', 'label' => 'امضای چندنفره + توکن سخت‌افزاری USB (PKCS#11) + ۵ سطح محرمانگی' ),
                ),
            ),
            array(
                'key' => 'ece_mail', 'section' => 'تبادل مکاتبات برون‌سازمانی',
                'title' => 'آیا با سایر سازمان‌ها از طریق استاندارد ECE XML، ایمیل دبیرخانه یا اسکنر رومیزی (TWAIN/WIA) مکاتبه دارید؟',
                'options' => array(
                    array( 'value' => 'yes', 'label' => 'بله، تبادل ECE، ایمیل دبیرخانه و اسکنر نیاز داریم' ),
                    array( 'value' => 'no', 'label' => 'خیر، مکاتبات عمدتاً داخلی است' ),
                ),
            ),
            array(
                'key' => 'erp_link', 'section' => 'اتصال به نرم‌افزار مالی و ERP',
                'title' => 'سازمان شما از کدام نرم‌افزار مالی/ERP استفاده می‌کند؟',
                'options' => array(
                    array( 'value' => 'rahkaran', 'label' => 'همکاران سیستم — راهکاران (Rahkaran)' ),
                    array( 'value' => 'sepidar', 'label' => 'همکاران سیستم — سپیدار (Sepidar)' ),
                    array( 'value' => 'custom_api', 'label' => 'سایر ERPها (نیاز به REST API و وب‌هوک HMAC)' ),
                    array( 'value' => 'none', 'label' => 'فعلاً نیاز به اتصال ERP نداریم' ),
                ),
            ),
            array(
                'key' => 'ai_rag', 'section' => 'دستیار هوشمند آرشیو',
                'title' => 'آیا خلاصه‌سازی نامه‌ها و جستجوی معنایی (RAG) روی بخشنامه‌ها و آرشیو را نیاز دارید؟',
                'options' => array(
                    array( 'value' => 'yes', 'label' => 'بله، به‌صورت کاملاً آفلاین روی سرور (+ گزینه مکمل)' ),
                    array( 'value' => 'no', 'label' => 'فعلاً نیاز نیست' ),
                ),
            ),
            array(
                'key' => 'field_gps', 'section' => 'نیروهای میدانی و ناوگان',
                'title' => 'آیا تیم ویزیتور، تکنسین میدانی یا ناوگان دارید که نیاز به ردیابی GPS ضدتقلب و نقشه رایگان ایران داشته باشد؟',
                'options' => array(
                    array( 'value' => 'yes', 'label' => 'بله، ردیابی ضدتقلب ۶ لایه و ثبت ویزیت با عکس لازم است' ),
                    array( 'value' => 'no', 'label' => 'خیر، نیروهای ما صرفاً دفتری هستند' ),
                ),
            ),
            array(
                'key' => 'ptt_calls', 'section' => 'تماس و بی‌سیم عملیاتی',
                'title' => 'آیا به جلسات ویدئویی HD داخلی یا بی‌سیم واکی‌تاکی گروهی (PTT) نیاز دارید؟',
                'options' => array(
                    array( 'value' => 'yes', 'label' => 'بله، کنفرانس اختصاصی و بی‌سیم PTT می‌خواهیم' ),
                    array( 'value' => 'no', 'label' => 'خیر' ),
                ),
            ),
            array(
                'key' => 'ad_siem_dlp', 'section' => 'حاکمیت امنیت و حراست',
                'title' => 'الزامات امنیتی سازمان شما (Active Directory، SIEM، DLP و پاکسازی از راه دور) چگونه است؟',
                'options' => array(
                    array( 'value' => 'standard', 'label' => 'امنیت استاندارد (2FA، سیاست رمز قوی، محدودیت IP/ساعت و بکاپ AES-256)' ),
                    array( 'value' => 'required', 'label' => 'امنیت حراستی کامل (AD/LDAPS/OIDC + ارسال لاگ SIEM + ضدنشت DLP)' ),
                ),
            ),
            array(
                'key' => 'network_isolation', 'section' => 'معماری شبکه (ویژه IT)',
                'showIf' => array( 'key' => 'role', 'in' => array( 'it', 'ceo' ) ),
                'title' => 'وضعیت دسترسی سرور داخلی شما به اینترنت چگونه است؟',
                'options' => array(
                    array( 'value' => 'hybrid', 'label' => 'اینترانت داخلی + دسترسی امن پرسنل از بیرون' ),
                    array( 'value' => 'airgapped', 'label' => 'شبکه کاملاً بسته (Air-Gapped) بدون اینترنت' ),
                ),
            ),
            array(
                'key' => 'static_ip', 'section' => 'اتصال از بیرون بدون آی‌پی ثابت',
                'showIf' => array( 'key' => 'network_isolation', 'equals' => 'hybrid' ),
                'title' => 'آیا سرور داخلی شما آی‌پی استاتیک (Static IP) و دامنه با SSL معتبر دارد؟',
                'options' => array(
                    array( 'value' => 'yes', 'label' => 'بله، آی‌پی ثابت و دامنه اختصاصی داریم' ),
                    array( 'value' => 'no', 'label' => 'خیر، روی اینترنت معمولی مودم هستیم (پیشنهاد Epic SmartConnect)' ),
                ),
            ),
            array(
                'key' => 'timeline', 'section' => 'برنامه زمانی استقرار',
                'title' => 'زمان‌بندی مدنظر شما برای استقرار و بهره‌برداری چه زمانی است؟',
                'options' => array(
                    array( 'value' => 'immediate', 'label' => 'فوری (طی ۲ هفته آینده)' ),
                    array( 'value' => 'this_quarter', 'label' => 'فصل جاری (۱ تا ۳ ماه آینده)' ),
                    array( 'value' => 'research', 'label' => 'بررسی بودجه و مقایسه فنی' ),
                ),
            ),
        );
    }

    /**
     * Nonce-protected AJAX handler for the Diagnostic Advisor Wizard.
     * Saves lead into wp_emslm_leads and fires `emslm_lead_created` so ESS creates
     * a CRM consult + Sales Ticket + RayganSMS + Telegram admin alert.
     */
    public static function ajax_submit_advisor() {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );

        $full_name    = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
        $organization = sanitize_text_field( wp_unslash( $_POST['organization'] ?? '' ) );
        $phone        = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
        $email        = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        $notes        = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
        $rec_raw      = wp_unslash( $_POST['recommendation_json'] ?? '{}' );
        $ans_raw      = wp_unslash( $_POST['answers_json'] ?? '{}' );

        if ( $full_name === '' || $phone === '' ) {
            wp_send_json_error( array( 'message' => 'نام و شماره موبایل الزامی است.' ), 400 );
        }

        $rec = json_decode( (string) $rec_raw, true );
        if ( ! is_array( $rec ) ) {
            $rec = array();
        }
        $ans = json_decode( (string) $ans_raw, true );
        if ( ! is_array( $ans ) ) {
            $ans = array();
        }

        $tier_slug    = sanitize_key( (string) ( $rec['tier'] ?? 'engineering' ) );
        $tier_name    = sanitize_text_field( (string) ( $rec['tierName'] ?? $tier_slug ) );
        $addon_labels = isset( $rec['addonLabels'] ) && is_array( $rec['addonLabels'] )
            ? array_map( 'sanitize_text_field', $rec['addonLabels'] )
            : array();
        $est_toman    = isset( $rec['estimatedTotalToman'] ) ? (int) $rec['estimatedTotalToman'] : 0;
        $staff_count  = sanitize_text_field( (string) ( $ans['staff_count'] ?? '' ) );

        $summary_lines = array(
            'نتیجه ویزارد مشاور هوشمند نسخه ۵.۰:',
            'پله پیشنهادی: ' . $tier_name,
            'ماژول‌های پیشنهادی: ' . ( ! empty( $addon_labels ) ? implode( '، ', $addon_labels ) : 'ندارد (کامل در پله)' ),
            'برآورد سرمایه‌گذاری: ' . number_format( $est_toman ) . ' تومان',
            'نقش پاسخ‌دهنده: ' . sanitize_text_field( (string) ( $ans['role'] ?? 'ceo' ) ),
            'ERP فعلی: ' . sanitize_text_field( (string) ( $ans['erp_link'] ?? 'none' ) ),
        );
        if ( $notes !== '' ) {
            $summary_lines[] = 'یادداشت کاربر: ' . $notes;
        }
        $message_body = implode( "\n", $summary_lines );

        global $wpdb;
        $table = $wpdb->prefix . 'emslm_leads';
        $now   = current_time( 'mysql', true );
        $ip    = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );

        $lead_row = array(
            'full_name'     => $full_name,
            'organization'  => $organization,
            'phone'         => $phone,
            'email'         => $email,
            'staff_count'   => $staff_count,
            'interest_slug' => $tier_slug,
            'message'       => $message_body,
            'source_page'   => 'epic-advisor-v5',
            'ip_address'    => $ip,
            'status'        => 'new',
            'created_at'    => $now,
        );

        $lead_id = 0;
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
            $wpdb->insert( $table, $lead_row );
            $lead_id = (int) $wpdb->insert_id;
        }

        // Attach rich metadata for ESS bridge (CRM consult + Linked Ticket + RayganSMS + Telegram)
        $lead_row['advisor_recommendation'] = $rec;
        $lead_row['advisor_answers']        = $ans;
        $lead_row['create_ess_ticket']      = true;

        do_action( 'emslm_lead_created', $lead_id, $lead_row );

        wp_send_json_success( array(
            'lead_id' => $lead_id,
            'message' => 'درخواست مشاوره و نتیجه نیازسنجی شما با موفقیت در سیستم CRM و تیکتینگ یکتاپ ثبت شد. کارشناسان مهندسی فروش به‌زودی با شما تماس می‌گیرند.',
        ) );
    }
}

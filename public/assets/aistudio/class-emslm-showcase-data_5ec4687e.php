<?php
/**
 * Rich Showcase Content, Rennsport Editorial Copy, Radial Benefits, Schematic Profiles,
 * Bespoke PNG Asset Mapping & 90 Per-Product Executive FAQs (9 per product across 5 Tiers + 5 Add-ons).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class EMSLM_Showcase_Data {

    const DEFAULT_LOGO_URL = 'https://yektap.ir/wp-content/uploads/2026/12/NEW-yektap-logo-dark.svg';
    const PRIMARY_COLOR    = '#0F294A';
    const ACCENT_COLOR     = '#F97316';

    public static function get_brand_settings() {
        return array(
            'logo_url'         => (string) get_option( 'emslm_brand_logo_url', self::DEFAULT_LOGO_URL ) ?: self::DEFAULT_LOGO_URL,
            'primary_color'    => sanitize_hex_color( (string) get_option( 'emslm_brand_primary', self::PRIMARY_COLOR ) ) ?: self::PRIMARY_COLOR,
            'accent_color'     => sanitize_hex_color( (string) get_option( 'emslm_brand_accent', self::ACCENT_COLOR ) ) ?: self::ACCENT_COLOR,
            'consult_whatsapp' => (string) get_option( 'emslm_consult_whatsapp', 'https://wa.me/989120000000' ),
            'consult_phone'    => (string) get_option( 'emslm_consult_phone', '021-00000000' ),
            'consult_cta_text' => (string) get_option( 'emslm_consult_cta_text', 'درخواست دمو و مشاوره اختصاصی' ),
        );
    }

    public static function get_asset_map() {
        return array(
            'tier:basic'                    => array( 'file' => 'tier-basic.png', 'title' => 'Epic Managing System — Basic Edition (100 Seats)' ),
            'tier:economic'                 => array( 'file' => 'tier-economic.png', 'title' => 'Epic Managing System — Economic Edition (300 Seats)' ),
            'tier:engineering'              => array( 'file' => 'tier-engineering.png', 'title' => 'Epic Managing System — Engineering Edition (1,000 Seats)' ),
            'tier:enterprise'               => array( 'file' => 'tier-enterprise.png', 'title' => 'Epic Managing System — Enterprise Edition (5,000 Seats)' ),
            'tier:premium_plus'             => array( 'file' => 'tier-premium-plus.png', 'title' => 'Epic Managing System — Premium+ Cluster (100K Seats)' ),
            'addon:office_full'             => array( 'file' => 'addon-office-full.png', 'title' => 'Epic Add-on — Office Full, Kanban & DMS Vault' ),
            'addon:ai_gateway'              => array( 'file' => 'addon-ai-gateway.png', 'title' => 'Epic Add-on — AI Gateway & Secretariat RAG' ),
            'addon:tracking_antispoof'      => array( 'file' => 'addon-tracking-antispoof.png', 'title' => 'Epic Add-on — Field GPS Anti-Spoof Telemetry' ),
            'addon:livekit_ptt'             => array( 'file' => 'addon-livekit-ptt.png', 'title' => 'Epic Add-on — LiveKit Group Conferencing & PTT' ),
            'addon:enterprise_iam_siem_dlp' => array( 'file' => 'addon-enterprise-iam.png', 'title' => 'Epic Add-on — Enterprise IAM, SIEM & DLP Shield' ),
            'addon:smartconnect_proxy'      => array( 'file' => 'executive-hero.png', 'title' => 'Epic Add-on — SmartConnect Dynamic-IP Gateway (307 & HTTPS Proxy)' ),
            'addon:bpms_ece_pro'            => array( 'file' => 'addon-bpms-ece.png', 'title' => 'Epic Add-on — BPMS 2.0, 22 Forms, Offline Persian OCR, PKI/USB & Rahkaran ERP' ),
            'addon:multi_company_holding'   => array( 'file' => 'addon-multi-company.png', 'title' => 'Epic Add-on — Multi-Company & Multi-Secretariat Holding Suite' ),
            'addon:sayad_cheque_pro'        => array( 'file' => 'addon-sayad-cheque-pro.png', 'title' => 'Epic Add-on — Epic Sayad Cheque Inquiry Pro (19689 · 24090 · Pichak 22036)' ),
            'addon:bpms_workflow_engine'    => array( 'file' => 'addon-bpms-ece.png', 'title' => 'Epic Add-on — BPMS 2.0 Workflow Engine & 22 Editable Forms' ),
            'addon:ai_ocr_speech_pack'      => array( 'file' => 'addon-ai-gateway.png', 'title' => 'Epic Add-on — Offline Persian OCR, Piper/Vosk Speech & Summarizer' ),
            'addon:pki_usb_token_pack'      => array( 'file' => 'addon-enterprise-iam.png', 'title' => 'Epic Add-on — Multi-Signer PKI, USB Token & Secure QR' ),
            'addon:ece_erp_connector'       => array( 'file' => 'addon-bpms-ece.png', 'title' => 'Epic Add-on — ECE XML 1.1, Email Gateway & Rahkaran/Sepidar ERP' ),
            'addon:bulk_migration_suite'    => array( 'file' => 'addon-office-full.png', 'title' => 'Epic Add-on — Comprehensive CSV/XLSX Migration & Legacy Archive' ),
            'campaign:hero'                 => array( 'file' => 'campaign-hero.png', 'title' => 'Epic Managing System v5.2.0 — Sovereign Enterprise Campaign' ),
            'advisor:wizard'                => array( 'file' => 'advisor-wizard.png', 'title' => 'Epic Managing System v5.0.0 — Interactive Diagnostic Advisor Wizard' ),
            'executive:hero'                => array( 'file' => 'executive-hero.png', 'title' => 'Epic Managing System — Sovereign Enterprise Platform' ),
        );
    }

    public static function get_item_showcase( $kind, $slug ) {
        $all = self::get_all_item_showcases();
        $key = $kind . ':' . $slug;
        return isset( $all[ $key ] ) ? $all[ $key ] : null;
    }

    public static function get_all_item_showcases() {
        return array(
            'tier:basic' => array(
                'hero_eyebrow'      => 'EDITION 01 // ارتباطات امن اختصاصی تا ۱۰۰ نفر',
                'hero_headline'     => 'ارتباطات داخلی شرکت، تماماً در مالکیت و سرور خودتان',
                'hero_subheadline'  => 'پایان وابستگی به پیام‌رسان‌های عمومی و ناامن؛ محیط گفت‌وگوی سازمانی سریع، قابل ممیزی و آماده اجرا در شبکه داخلی یا اینترنت.',
                'en_tagline'        => 'BASIC EDITION · SOVEREIGN MESSAGING CORE',
                'kpis'              => array(
                    array( 'label' => 'ظرفیت کاربران فعال', 'value' => 'تا ۱۰۰ نفر' ),
                    array( 'label' => 'زمان استقرار کامل', 'value' => 'کمتر از ۱ روز' ),
                    array( 'label' => 'تداوم در قطع اینترنت', 'value' => '۱۰۰٪ شبکه داخلی' ),
                    array( 'label' => 'انتقال سخت‌افزار', 'value' => '۲ بار استاندارد' ),
                ),
                'editorial_quote'   => 'وقتی اطلاعات، فایل‌ها و تصمیم‌های تیم در سرور خود سازمان می‌ماند، امنیت دیگر یک دغدغه نیست — یک استاندارد همیشگی است.',
                'editorial_story'   => 'نسخه پایه (Basic) برای شرکت‌های چابک، دفاتر مهندسی و تیم‌های حرفه‌ای تا ۱۰۰ نفر طراحی شده است. بدون پرداخت اشتراک ماهانه دلاری، تمام گفت‌وگوها، گروه‌های کاری، تبادل فایل‌های پرحجم و اعلان‌های فوری روی سرور داخلی ویندوز یا اوبونتو شما اجرا می‌شوند و پرسنل از طریق اپلیکیشن اندروید و مرورگر وب متصل خواهند بود.',
                'radial_benefits'   => array(
                    array( 'title' => 'مالکیت مطلق داده‌ها', 'icon' => 'shield', 'color' => '#0F294A', 'bullets' => array( 'ذخیره ۱۰۰٪ پیام‌ها و فایل‌ها در سرور شرکت', 'تفکیک چت سازمانی قابل ممیزی از چت خصوصی رمزشده', 'حذف دائمی واقعی پیام و فایل در تمام دستگاه‌ها' ) ),
                    array( 'title' => 'سرعت و نظم ارتباطی', 'icon' => 'bolt', 'color' => '#F97316', 'bullets' => array( 'دسته‌بندی گفتگوها در پوشه‌های کاری و کانال‌ها', 'تایید خوانده‌شدن اجباری برای دستورات مهم مدیریتی', 'ارسال هشدار توجه فوری (BUZZ) در مواقع حساس' ) ),
                    array( 'title' => 'صرفه‌جویی اقتصادی واقعی', 'icon' => 'chart', 'color' => '#0F294A', 'bullets' => array( 'حذف هزینه‌های ارزی و اشتراک‌های تکراری خارجی', 'اجرا روی یک سرور سبک اقتصادی (۴ هسته و ۸ گیگ رم)', 'ارتقای آسان به پله‌های بالاتر بدون نصب مجدد' ) ),
                    array( 'title' => 'پایداری بدون نیاز به ابر', 'icon' => 'server', 'color' => '#F97316', 'bullets' => array( 'عملکرد کامل روی شبکه داخلی (LAN) در زمان قطع اینترنت', 'بکاپ خودکار زمان‌بندی‌شده با تایید سلامت فایل', 'ورود دومرحله‌ای آفلاین و قفل بیومتریک موبایل' ) ),
                ),
                'schematic_title'   => 'BASIC ON-PREMISE ARCHITECTURE',
                'schematic_subtitle'=> 'معماری استقرار نسخه پایه — پیام‌رسان اختصاصی و لایه امنیت دولایه',
                'schematic_caption' => 'تمام ترافیک میان موبایل پرسنل و مرورگر وب به‌صورت مستقیم و رمزنگاری‌شده به سرور داخلی سازمان شما متصل می‌شود و هیچ واسطه ابری خارجی در مسیر وجود ندارد.',
                'active_layers'     => array( 'clients', 'gateway', 'core_messenger', 'vault' ),
                'companion_addons'  => array( 'office_full', 'bpms_ece_pro', 'multi_company_holding', 'smartconnect_proxy', 'ai_gateway', 'livekit_ptt' ),
                'faqs'              => self::build_tier_faqs( 'پایه (Basic)', '۱۰۰', '۴ هسته پردازنده و ۸ گیگابایت رم', 'پیام‌رسان سازمانی امن، ماتریس دسترسی ۱۶ ماژولی، سیاست رمز قوی و امنیت دولایه', 'basic' ),
            ),

            'tier:economic' => array(
                'hero_eyebrow'      => 'EDITION 02 // پیام‌رسان + دبیرخانه و اتوماسیون پایه تا ۳۰۰ نفر',
                'hero_headline'     => 'پیام‌رسان و دبیرخانه رسمی در یک محیط واحد، بدون کاغذبازی',
                'hero_subheadline'  => 'نامه‌های وارده، صادره و داخلی را شماره‌گذاری، پاراف و با امضای دیجیتال ارجاع دهید و هم‌زمان گفتگوهای تیمی را در کنار آن مدیریت کنید.',
                'en_tagline'        => 'ECONOMIC EDITION · MESSENGER + SECRETARIAT',
                'kpis'              => array(
                    array( 'label' => 'ظرفیت کاربران فعال', 'value' => 'تا ۳۰۰ نفر' ),
                    array( 'label' => 'دبیرخانه فارسی', 'value' => 'شماره‌گذاری خودکار' ),
                    array( 'label' => 'امضا و مهر دیجیتال', 'value' => 'رسم لمسی + تصویر' ),
                    array( 'label' => 'تقویم و یادآور', 'value' => 'شمسی یکپارچه' ),
                ),
                'editorial_quote'   => 'جایی که گفتگوی روزمره و نامه رسمی اداری کنار هم قرار می‌گیرند، هیچ درخواستی میان ایمیل و پیام‌رسان گم نمی‌شود.',
                'editorial_story'   => 'نسخه اقتصادی (Economic) انتخاب هوشمندانه شرکت‌های در حال رشد تا ۳۰۰ پرسنل است. در کنار هسته کامل پیام‌رسان امن، ماژول دبیرخانه و اتوماسیون پایه به‌صورت آماده فعال است تا ثبت نامه، کارتابل ورودی و خروجی، درخت ارجاعات، پاراف، مهر سازمانی و تقویم شمسی را با کمترین هزینه زیرساخت در اختیار داشته باشید.',
                'radial_benefits'   => array(
                    array( 'title' => 'دبیرخانه یکپارچه و سریع', 'icon' => 'doc', 'color' => '#0F294A', 'bullets' => array( 'ثبت و شماره‌گذاری خودکار نامه‌های داخلی، وارده و صادره', 'پیگیری شفاف درخت ارجاعات و تاریخچه پاراف‌ها', 'کاهش چشمگیر مصرف کاغذ و زمان گردش نامه' ) ),
                    array( 'title' => 'امضای دیجیتال در دسترس مدیر', 'icon' => 'shield', 'color' => '#F97316', 'bullets' => array( 'امضای نامه‌ها از روی گوشی موبایل یا مرورگر', 'درج مهر رسمی شرکت و سربرگ استاندارد روی خروجی', 'خلاصه صبحگاهی کارتابل برای تصمیم‌گیری سریع مدیرعامل' ) ),
                    array( 'title' => 'هم‌افزایی تیم تا ۳۰۰ نفر', 'icon' => 'users', 'color' => '#0F294A', 'bullets' => array( 'پشتیبانی روان از واحدهای مالی، اداری، فروش و فنی', 'جستجوی یکسان فارسی روی پیام‌ها و مکاتبات', 'تقویم شمسی سازمانی برای جلسات و سررسیدها' ) ),
                    array( 'title' => 'آماده برای رشد آینده', 'icon' => 'chart', 'color' => '#F97316', 'bullets' => array( 'امکان افزودن کانبان، AI یا GPS در هر زمان بدون نصب مجدد', 'قابل اجرا روی سرور میان‌رده (۶ هسته و ۱۲ گیگ رم)', 'انتقال آسان به پله مهندسی با حفظ تمام سوابق' ) ),
                ),
                'schematic_title'   => 'ECONOMIC SECRETARIAT ARCHITECTURE',
                'schematic_subtitle'=> 'معماری نسخه اقتصادی — همگرایی پیام‌رسان اختصاصی و دبیرخانه فارسی',
                'schematic_caption' => 'کارتابل مکاتبات، پیوست نامه‌ها، مهر دیجیتال و تقویم شمسی همگی در کنار پیام‌رسان داخل پایگاه داده اختصاصی سازمان شما نگهداری و بکاپ‌گیری می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'core_messenger', 'office_basic', 'vault' ),
                'companion_addons'  => array( 'office_full', 'bpms_ece_pro', 'multi_company_holding', 'smartconnect_proxy', 'ai_gateway', 'tracking_antispoof' ),
                'faqs'              => self::build_tier_faqs( 'اقتصادی (Economic)', '۳۰۰', '۶ هسته پردازنده و ۱۲ گیگابایت رم', 'پیام‌رسان سازمانی + دبیرخانه فارسی، ماتریس دسترسی ۱۶ ماژولی، کارتابل مدرن با پیش‌نمایش PDF و امضای دیجیتال', 'economic' ),
            ),

            'tier:engineering' => array(
                'hero_eyebrow'      => 'EDITION 03 // محبوب‌ترین انتخاب · اتوماسیون جامع تا ۱٬۰۰۰ نفر',
                'hero_headline'     => 'اتاق فرمان کامل سازمان؛ از مکاتبه و پروژه تا فرم‌ساز و بایگانی اسناد',
                'hero_subheadline'  => 'پرفروش‌ترین نسخه برای هلدینگ‌ها، شرکت‌های مهندسی و کارخانه‌ها؛ تمام فرآیندهای اداری، وظایف تیمی و آرشیو اسناد در یک پلتفرم یکپارچه.',
                'en_tagline'        => 'ENGINEERING EDITION · FULL AUTOMATION & DMS',
                'kpis'              => array(
                    array( 'label' => 'ظرفیت کاربران فعال', 'value' => 'تا ۱٬۰۰۰ نفر' ),
                    array( 'label' => 'اتوماسیون و DMS', 'value' => 'نسخه جامع کامل' ),
                    array( 'label' => 'مدیریت پروژه', 'value' => 'برد کانبان داخلی' ),
                    array( 'label' => 'فرم‌ساز پویا', 'value' => 'تایید سلسله‌مراتبی' ),
                ),
                'editorial_quote'   => 'مهندسی مدیریت یعنی مدیرعامل در یک نگاه بداند کدام نامه منتظر امضاست، کدام پروژه عقب افتاده و کدام فرم تایید شده است.',
                'editorial_story'   => 'نسخه مهندسی (Engineering) نقطه تعادل طلایی امکانات و هزینه برای سازمان‌های تا ۱٬۰۰۰ کاربر است. علاوه بر پیام‌رسان و دبیرخانه، اتوماسیون اداری جامع، برد کانبان مدیریت پروژه‌ها، فرم‌ساز پویا (مرخصی، ماموریت، تنخواه، گزارش کارگاه) و بایگانی الکترونیک متمرکز اسناد (DMS) به‌صورت پیش‌فرض و کامل در این نسخه فعال هستند.',
                'radial_benefits'   => array(
                    array( 'title' => 'اتوماسیون جامع و گردش کار', 'icon' => 'doc', 'color' => '#0F294A', 'bullets' => array( 'گردش کار چندمرحله‌ای، رونوشت مخفی و سربرگ‌سازی پویا', 'فرم‌های آماده مرخصی، ماموریت، تنخواه و گزارش روزانه', 'حذف کامل پیگیری‌های شفاهی و تاخیرهای اداری' ) ),
                    array( 'title' => 'کنترل پروژه‌ها با برد کانبان', 'icon' => 'kanban', 'color' => '#F97316', 'bullets' => array( 'تخصیص مسئول، سررسید و اولویت برای هر وظیفه', 'مشاهده لحظه‌ای پیشرفت تیم‌های مهندسی و اجرایی', 'اتصال مستقیم گفتگوها و فایل‌ها به کارت‌های پروژه' ) ),
                    array( 'title' => 'بایگانی امن و جستجوپذیر (DMS)', 'icon' => 'vault', 'color' => '#0F294A', 'bullets' => array( 'آرشیو متمرکز قراردادها و اسناد با دسترسی بر اساس چارت', 'جستجوی سریع فارسی/عربی در کل آرشیو در کسری از ثانیه', 'اسکن ضدویروس پیوست‌ها و کنترل تاریخچه دسترسی' ) ),
                    array( 'title' => 'زیرساخت آماده مقیاس ۱٬۰۰۰ نفر', 'icon' => 'server', 'color' => '#F97316', 'bullets' => array( 'تنظیم بهینه دیتابیس برای بار کاری سنگین اداری', 'قابلیت اضافه کردن هوش مصنوعی یا GPS با یک توکن آنی', 'بکاپ هوشمند با بررسی سلامت و بازیابی مطمئن' ) ),
                ),
                'schematic_title'   => 'ENGINEERING FULL-AUTOMATION ARCHITECTURE',
                'schematic_subtitle'=> 'معماری نسخه مهندسی — پیام‌رسان + اتوماسیون جامع + کانبان + بایگانی اسناد',
                'schematic_caption' => 'تمام فرآیندهای دبیرخانه، فرم‌های سازمانی، بردهای پروژه و آرشیو اسناد (DMS) بر پایه چارت سازمانی و مجوزهای تفکیکی در سرور داخلی شما یکپارچه شده‌اند.',
                'active_layers'     => array( 'clients', 'gateway', 'core_messenger', 'office_basic', 'office_full', 'vault' ),
                'companion_addons'  => array( 'bpms_ece_pro', 'multi_company_holding', 'smartconnect_proxy', 'ai_gateway', 'tracking_antispoof', 'livekit_ptt' ),
                'faqs'              => self::build_tier_faqs( 'مهندسی (Engineering)', '۱٬۰۰۰', '۸ هسته پردازنده، ۲۴ گیگابایت رم و ۵۰۰ گیگابایت NVMe', 'پیام‌رسان + دبیرخانه + اتوماسیون جامع، سمت سازمانی مستقل، کارتابل دستیار، برد کانبان، فرم‌ساز پویا، بایگانی DMS و ماتریس دسترسی ۱۶ ماژولی', 'engineering' ),
            ),

            'tier:enterprise' => array(
                'hero_eyebrow'      => 'EDITION 04 // بسته هوشمند سازمانی تا ۵٬۰۰۰ نفر · AI + GPS + PTT',
                'hero_headline'     => 'هوش مصنوعی دبیرخانه، ردیابی ضدتقلب میدانی و بی‌سیم گروهی در یک پلتفرم',
                'hero_subheadline'  => 'ویژه سازمان‌های بزرگ، شرکت‌های پخش و پیمانکاری‌های گسترده تا ۵٬۰۰۰ پرسنل؛ ترکیب کامل اتوماسیون اداری با سه ماژول هوشمند عملیاتی.',
                'en_tagline'        => 'ENTERPRISE EDITION · AI + GPS + LIVEKIT SUITE',
                'kpis'              => array(
                    array( 'label' => 'ظرفیت کاربران فعال', 'value' => 'تا ۵٬۰۰۰ نفر' ),
                    array( 'label' => 'هوش مصنوعی دبیرخانه', 'value' => 'خلاصه‌ساز + RAG' ),
                    array( 'label' => 'ردیابی میدانی GPS', 'value' => 'ضدتقلب ۶ لایه' ),
                    array( 'label' => 'تماس و بی‌سیم PTT', 'value' => 'اتاق‌های HD گروهی' ),
                ),
                'editorial_quote'   => 'از دفتر مرکزی تا دورترین کارگاه و ویزیتور میدانی؛ کل سازمان زیر چتر یک سامانه هوشمند، دقیق و غیرقابل دورزدن مدیریت می‌شود.',
                'editorial_story'   => 'نسخه سازمانی (Enterprise) تمامی ابزارهای کلیدی تحول دیجیتال را یکجا در اختیار سازمان‌های تا ۵٬۰۰۰ نفر می‌گذارد: پیام‌رسان، اتوماسیون جامع، درگاه هوش مصنوعی دبیرخانه (پشتیبانی از مدل ابری و کاملاً آفلاین)، سیستم ردیابی میدانی با دفاع ۶ لایه در برابر موقعیت جعلی و نقشه آفلاین، و سرویس تماس گروهی و بی‌سیم واکی‌تاکی (PTT).',
                'radial_benefits'   => array(
                    array( 'title' => 'دستیار هوشمند مدیران (AI)', 'icon' => 'ai', 'color' => '#0F294A', 'bullets' => array( 'خلاصه‌سازی فوری نامه‌های طولانی و صورت‌جلسات', 'جستجوی هوشمند روی بخشنامه‌ها و پرونده‌های مجاز', 'قابل اجرا با مدل کاملاً آفلاین داخل سرور بدون خروج داده' ) ),
                    array( 'title' => 'شفافیت کامل تیم‌های میدانی', 'icon' => 'gps', 'color' => '#F97316', 'bullets' => array( 'تشخیص خودکار GPS جعلی، روت و شبیه‌ساز در ۶ لایه', 'ثبت ویزیت با تصویر و نقشه کاملاً آفلاین بدون اینترنت', 'پخش مجدد مسیر حرکت و دکمه هشدار اضطراری' ) ),
                    array( 'title' => 'فرماندهی صوتی و بی‌سیم فوری', 'icon' => 'ptt', 'color' => '#0F294A', 'bullets' => array( 'بی‌سیم گروهی Push-to-Talk با تاخیر ناچیز برای عملیات', 'اتاق‌های کنفرانس صوتی و تصویری چندنفره اختصاصی', 'مدیریت کامل میکروفون و اشتراک صفحه توسط مدیر جلسه' ) ),
                    array( 'title' => 'قدرت یکپارچه تا ۵٬۰۰۰ کاربر', 'icon' => 'server', 'color' => '#F97316', 'bullets' => array( 'کاهش چشمگیر هزینه در مقایسه با خرید جداگانه ماژول‌ها', 'پشتیبانی از معماری چندسروری (جدا کردن سرور تماس/AI)', 'پشتیبانی فنی اولویت‌دار و همراهی در استقرار' ) ),
                ),
                'schematic_title'   => 'ENTERPRISE INTELLIGENT OPERATIONS ARCHITECTURE',
                'schematic_subtitle'=> 'معماری نسخه سازمانی — یکپارچگی اتوماسیون، هوش مصنوعی، ردیابی میدانی و کنفرانس صوتی',
                'schematic_caption' => 'در نسخه Enterprise سرویس‌های AI Gateway، موتور تله‌متری GPS ضدتقلب و سرور کنفرانس LiveKit/PTT در کنار هسته اتوماسیون آماده بهره‌برداری هستند.',
                'active_layers'     => array( 'clients', 'gateway', 'core_messenger', 'office_basic', 'office_full', 'multi_company_holding', 'ai_gateway', 'tracking_antispoof', 'livekit_ptt', 'vault' ),
                'companion_addons'  => array( 'bpms_ece_pro', 'smartconnect_proxy', 'enterprise_iam_siem_dlp' ),
                'faqs'              => self::build_tier_faqs( 'سازمانی (Enterprise)', '۵٬۰۰۰', '۱۶ هسته پردازنده، ۴۸ گیگابایت رم و ۱ ترابایت NVMe', 'کل مجموعه پیام‌رسان، اتوماسیون جامع، هلدینگ چندشرکتی و چنددبیرخانه‌ای رایگان، هوش مصنوعی، ردیابی GPS با ۴ لایه نقشه ۱۰۰٪ رایگان + نقشه آفلاین ایران (MBTiles) و تماس/بی‌سیم PTT', 'enterprise' ),
            ),

            'tier:premium_plus' => array(
                'hero_eyebrow'      => 'EDITION 05 // پرچمدار حاکمیتی و هلدینگ‌های ملی تا ۱۰۰٬۰۰۰ نفر',
                'hero_headline'     => 'حاکمیت مطلق داده، کلاستر پایداری ۹۹.۹٪ و سپر کامل پیشگیری از نشت اطلاعات',
                'hero_subheadline'  => 'بالاترین سطح معماری سازمانی با تمام ۷ ماژول فعال، اتصال یکپارچه Active Directory، ارسال لحظه‌ای لاگ به SIEM و پاکسازی از راه دور.',
                'en_tagline'        => 'PREMIUM+ CLUSTER · SOVEREIGN HA & DLP',
                'kpis'              => array(
                    array( 'label' => 'ظرفیت کاربران فعال', 'value' => 'تا ۱۰۰٬۰۰۰ نفر' ),
                    array( 'label' => 'ماژول‌های فعال', 'value' => 'همه ۷ ماژول کامل' ),
                    array( 'label' => 'امنیت و ممیزی', 'value' => 'AD + SIEM + DLP' ),
                    array( 'label' => 'معماری استقرار', 'value' => 'کلاستر High-Availability' ),
                ),
                'editorial_quote'   => 'برای سازمان‌هایی که یک دقیقه توقف یا یک سند درزکرده برایشان غیرقابل قبول است، Premium+ استاندارد طلایی حاکمیت دیجیتال است.',
                'editorial_story'   => 'نسخه پریمیوم پلاس (Premium+) کامل‌ترین بسته سیستم جامع مدیریتی اپیک برای هلدینگ‌های بزرگ، بانک‌ها، نهادها و صنایع مادر تا ۱۰۰٬۰۰۰ کاربر است. تمام ماژول‌های پیام‌رسان، اتوماسیون جامع، AI، ردیابی میدانی، تماس گروهی و سپر امنیتی IAM/SIEM/DLP (اتصال به Active Directory، جلوگیری از ارسال شماره کارت/کدملی، واترمارک صفحه و Remote Wipe) در آن فعال است.',
                'radial_benefits'   => array(
                    array( 'title' => 'احراز هویت یکپارچه سازمانی', 'icon' => 'shield', 'color' => '#0F294A', 'bullets' => array( 'اتصال مستقیم به Active Directory / LDAPS و SSO (OIDC)', 'همگام‌سازی خودکار کاربران و ساختار سازمانی', 'لغو فوری دسترسی کارمندان جداشده از یک نقطه مرکزی' ) ),
                    array( 'title' => 'سپر جلوگیری از نشت داده (DLP)', 'icon' => 'vault', 'color' => '#F97316', 'bullets' => array( 'شناسایی و مسدودسازی ارسال کد ملی، کارت بانکی و اسناد حساس', 'درج واترمارک نام کاربر روی صفحه برای جلوگیری از عکس‌برداری', 'پاکسازی فوری اطلاعات اپلیکیشن از راه دور (Remote Wipe)' ) ),
                    array( 'title' => 'ممیزی تراز بانکی (SIEM)', 'icon' => 'chart', 'color' => '#0F294A', 'bullets' => array( 'زنجیره لاگ غیرقابل دستکاری با هش زنجیره‌ای SHA-256', 'ارسال زنده رویدادهای امنیتی به سامانه‌های SIEM سازمانی', 'گزارش‌های آماده ممیزی برای واحد حراست و بازرسی' ) ),
                    array( 'title' => 'پایداری کلاستری در مقیاس ملی', 'icon' => 'server', 'color' => '#F97316', 'bullets' => array( 'پشتیبانی از Load Balancer، دیتابیس Primary/Replica و Redis', 'عملکرد بدون وقفه تا ۱۰۰٬۰۰۰ کاربر هم‌زمان', 'پشتیبانی اختصاصی مهندسی (Dedicated SLA) و آموزش حضوری' ) ),
                ),
                'schematic_title'   => 'PREMIUM+ HIGH-AVAILABILITY & DLP ARCHITECTURE',
                'schematic_subtitle'=> 'معماری پرچمدار پریمیوم پلاس — کلاستر چندگره‌ای، Active Directory، SIEM و DLP',
                'schematic_caption' => 'تمامی ۷ ماژول سامانه به‌همراه دروازه احراز هویت AD/OIDC، موتور ضدنشت داده DLP و خروجی استاندارد SIEM روی معماری کلاستری بدون نقطه شکست تکی اجرا می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'core_messenger', 'office_basic', 'office_full', 'bpms_ece_pro', 'multi_company_holding', 'ai_gateway', 'tracking_antispoof', 'livekit_ptt', 'enterprise_iam_siem_dlp', 'vault' ),
                'companion_addons'  => array( 'smartconnect_proxy' ),
                'faqs'              => self::build_tier_faqs( 'پریمیوم پلاس (Premium+)', '۱۰۰٬۰۰۰', 'کلاستر High-Availability (۶۴+ هسته و ۱۲۸+ گیگابایت رم)', 'تمامی ماژول‌های عملیاتی، BPMS/ECE/OCR/PKI/ERP راهکاران، هلدینگ چندشرکتی و حراستی شامل AD/LDAPS/OIDC، SIEM، DLP، نقشه آفلاین ایران و پاکسازی از راه دور', 'premium_plus' ),
            ),

            'addon:office_full' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 01 // فعال‌سازی آنی با توکن EPIC-MOD-V1',
                'hero_headline'     => 'اتوماسیون اداری جامع، برد کانبان، فرم‌ساز پویا و بایگانی اسناد (DMS)',
                'hero_subheadline'  => 'با فعال‌سازی این ماژول روی پله پایه یا اقتصادی، کل دبیرخانه پایه و اتوماسیون جامع بدون نصب مجدد در همان لحظه باز می‌شود.',
                'en_tagline'        => 'MODULE 01 · OFFICE FULL + KANBAN + DMS',
                'kpis'              => array(
                    array( 'label' => 'فعال‌سازی در سرور', 'value' => 'آنی با توکن' ),
                    array( 'label' => 'شامل دبیرخانه پایه', 'value' => 'خودکار و رایگان' ),
                    array( 'label' => 'برد پروژه و فرم‌ساز', 'value' => 'نامحدود داخلی' ),
                    array( 'label' => 'سربار سخت‌افزاری', 'value' => '+۱ هسته | +۲ GB رم' ),
                ),
                'editorial_quote'   => 'به‌جای خرید سه نرم‌افزار جداگانه برای نامه، پروژه و آرشیو، تمام جریان کار اداری سازمان را در همان محیط آشنای تیم فعال کنید.',
                'editorial_story'   => 'ماژول اتوماسیون اداری جامع (Office Full) تمام نیازهای مکاتباتی و فرآیندی سازمان را پوشش می‌دهد: از شماره‌گذاری دبیرخانه، رونوشت مخفی و گردش کار چندمرحله‌ای تا برد کانبان مدیریت وظایف، فرم‌ساز پویا با تایید سلسله‌مراتبی و بایگانی الکترونیک متمرکز اسناد (DMS). با خرید این ماژول، امکانات دبیرخانه پایه نیز به‌صورت خودکار باز می‌شود.',
                'radial_benefits'   => array(
                    array( 'title' => 'دبیرخانه و گردش کار کامل', 'icon' => 'doc', 'color' => '#0F294A', 'bullets' => array( 'فعال‌سازی خودکار دبیرخانه پایه و پیشرفته هم‌زمان', 'رونوشت مخفی، سربرگ‌سازی پویا و مهر دیجیتال', 'ارجاع چندمرحله‌ای با گزارش زمان پاسخگویی هر واحد' ) ),
                    array( 'title' => 'مدیریت وظایف کانبان', 'icon' => 'kanban', 'color' => '#F97316', 'bullets' => array( 'ستون‌های قابل تنظیم برای پروژه‌ها و واحدها', 'تعیین مسئول، اولویت، چک‌لیست و سررسید دقیق', 'اعلان خودکار در پیام‌رسان هنگام تغییر وضعیت کار' ) ),
                    array( 'title' => 'فرم‌ساز پویا و بدون کدنویسی', 'icon' => 'bolt', 'color' => '#0F294A', 'bullets' => array( 'ساخت فرم مرخصی، ماموریت، تنخواه و درخواست کالا', 'قوانین شرطی و تایید خودکار توسط سرپرست و مدیر', 'گزارش‌گیری منظم و حذف فرم‌های کاغذی' ) ),
                    array( 'title' => 'بایگانی اسناد (DMS)', 'icon' => 'vault', 'color' => '#F97316', 'bullets' => array( 'آرشیو ساخت‌یافته قراردادها و پرونده‌های پرسنلی', 'جستجوی یکسان فارسی/عربی روی عنوان و متن اسناد', 'کنترل دسترسی دقیق بر اساس جایگاه در چارت سازمانی' ) ),
                ),
                'schematic_title'   => 'OFFICE FULL & DMS MODULE ARCHITECTURE',
                'schematic_subtitle'=> 'نحوه اتصال ماژول اتوماسیون جامع، کانبان و DMS به هسته سامانه اپیک',
                'schematic_caption' => 'به‌محض وارد کردن توکن EPIC-MOD-V1 در پنل سوپرادمین، لایه اتوماسیون جامع، موتور فرم‌ساز، کانبان و بایگانی اسناد بدون ری‌استارت روی سرور شما باز می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'office_basic', 'office_full', 'vault' ),
                'companion_addons'  => array( 'ai_gateway' ),
                'faqs'              => self::build_addon_faqs( 'اتوماسیون اداری جامع (Office Full)', 'پله‌های پایه (Basic) و اقتصادی (Economic)', 'مهندسی، سازمانی و پریمیوم پلاس', '+۱ هسته پردازنده و +۲ گیگابایت رم', 'office_full' ),
            ),

            'addon:ai_gateway' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 02 // پیشنهادی · دستیار هوشمند و RAG دبیرخانه',
                'hero_headline'     => 'نامه‌های ۱۰ صفحه‌ای را در ۵ ثانیه خلاصه کنید و از آرشیو سازمان پاسخ بگیرید',
                'hero_subheadline'  => 'هوش مصنوعی اختصاصی سازمانی با احترام کامل به محرمانگی؛ قابل اتصال هم به مدل‌های ابری و هم به مدل‌های ۱۰۰٪ آفلاین داخلی.',
                'en_tagline'        => 'MODULE 02 · ENTERPRISE AI GATEWAY & RAG',
                'kpis'              => array(
                    array( 'label' => 'حالت اجرا', 'value' => 'ابری + آفلاین محلی' ),
                    array( 'label' => 'ایزوله‌سازی چت E2EE', 'value' => '۱۰۰٪ غیرقابل دسترسی' ),
                    array( 'label' => 'کنترل دسترسی اسناد', 'value' => 'بر اساس سطح RBAC' ),
                    array( 'label' => 'فعال‌سازی', 'value' => 'آنی با توکن ماژول' ),
                ),
                'editorial_quote'   => 'هوش مصنوعی زمانی در سازمان قابل اعتماد است که فقط به اسناد مجاز هر فرد دسترسی داشته باشد و هرگز به چت‌های محرمانه ورود نکند.',
                'editorial_story'   => 'درگاه هوش مصنوعی اپیک (AI Gateway & RAG) مانند یک دستیار اجرایی تمام‌وقت کنار مدیرعامل و کارشناسان می‌ایستد: نامه‌ها و صورت‌جلسات طولانی را خلاصه می‌کند، پاسخ رسمی اداری پیشنهاد می‌دهد و پرسش‌های شما را مستقیماً از روی بخشنامه‌ها و پرونده‌های مجاز سازمان جواب می‌دهد — با پشتیبانی کامل از اجرای کاملاً آفلاین روی سرور داخلی.',
                'radial_benefits'   => array(
                    array( 'title' => 'صرفه‌جویی در زمان مدیرعامل', 'icon' => 'ai', 'color' => '#0F294A', 'bullets' => array( 'خلاصه‌سازی فوری نامه‌های طولانی و رشته‌پیام‌ها', 'استخراج مصوبات، مسئولان و سررسیدها از صورت‌جلسات', 'پیشنهاد پیش‌نویس پاسخ رسمی با لحن اداری فارسی' ) ),
                    array( 'title' => 'جستجوی معنایی در آرشیو (RAG)', 'icon' => 'doc', 'color' => '#F97316', 'bullets' => array( 'پرسش به زبان ساده از بخشنامه‌ها و آیین‌نامه‌ها', 'ارجاع دقیق به شماره نامه و سند منبع در پاسخ', 'پاسخ‌گویی فقط از اسنادی که کاربر مجاز به دیدن آن است' ) ),
                    array( 'title' => 'محرمانگی مطلق و حالت آفلاین', 'icon' => 'shield', 'color' => '#0F294A', 'bullets' => array( 'ایزوله‌سازی ۱۰۰٪ چت‌های خصوصی رمزنگاری‌شده', 'پشتیبانی کامل از مدل‌های محلی (Ollama/vLLM) بدون اینترنت', 'ثبت گزارش مصرف و کنترل سهمیه برای هر واحد' ) ),
                    array( 'title' => 'انعطاف در انتخاب مدل', 'icon' => 'bolt', 'color' => '#F97316', 'bullets' => array( 'قابل استفاده با مدل‌های ابری با حداقل سخت‌افزار (+۱ گیگ رم)', 'ارتقای آسان به سرور GPU محلی برای سازمان‌های فوق‌محرمانه', 'نصب و فعال‌سازی آنی روی هر نسخه اپیک' ) ),
                ),
                'schematic_title'   => 'ENTERPRISE AI GATEWAY & RAG ARCHITECTURE',
                'schematic_subtitle'=> 'معماری امن درگاه هوش مصنوعی — جستجوی معنایی با رعایت سطح دسترسی و ایزوله E2EE',
                'schematic_caption' => 'درخواست کاربر پس از بررسی سطح دسترسی سازمانی (RBAC) به موتور RAG و مدل انتخابی (ابری یا محلی آفلاین) ارسال می‌شود و چت‌های خصوصی کاملاً از این مسیر جدا هستند.',
                'active_layers'     => array( 'clients', 'gateway', 'ai_gateway', 'vault' ),
                'companion_addons'  => array( 'office_full' ),
                'faqs'              => self::build_addon_faqs( 'درگاه هوش مصنوعی و جستجوی معنایی (AI Gateway)', 'پله‌های پایه، اقتصادی و مهندسی', 'سازمانی (Enterprise) و پریمیوم پلاس', 'حالت ابری: +۱ گیگ رم | حالت آفلاین محلی: +۲۴ گیگ رم و کارت گرافیک ۱۶ تا ۲۴ گیگ', 'ai_gateway' ),
            ),

            'addon:tracking_antispoof' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 03 // پیشنهادی · مدیریت ناوگان و نیروهای میدانی',
                'hero_headline'     => 'ردیابی دقیق نیروهای میدانی با دفاع ۶ لایه در برابر موقعیت جعلی',
                'hero_subheadline'  => 'ویزیتورها، تکنسین‌ها و تیم‌های توزیع را روی نقشه زنده و آفلاین پایش کنید، ویزیت با عکس ثبت کنید و مسیر روزانه را بازپخش نمایید.',
                'en_tagline'        => 'MODULE 03 · 6-LAYER ANTI-SPOOF GPS',
                'kpis'              => array(
                    array( 'label' => 'موتور ضدتقلب', 'value' => '۶ لایه هوشمند' ),
                    array( 'label' => 'لایه‌های نقشه رایگان', 'value' => '۴ لایه بدون کلید API' ),
                    array( 'label' => 'نقشه آفلاین ایران', 'value' => 'پشتیبانی بومی MBTiles' ),
                    array( 'label' => 'تحلیل و پایش', 'value' => 'هیت‌مپ + بازپخش مسیر' ),
                ),
                'editorial_quote'   => 'شفافیت در عملیات میدانی یعنی اعتماد به گزارش‌های واقعی، حذف مسیرهای ساختگی و استقلال ۱۰۰٪ از هزینه‌های ارزی نقشه.',
                'editorial_story'   => 'ماژول ردیابی میدانی و ضدتقلب اپیک در نسخه ۴.۶.۱ به موتور نقشه ۴ لایه ۱۰۰٪ رایگان (خیابان OSM، ماهواره Esri، عوارض زمین OpenTopoMap، روشن OSM HOT) به‌همراه خواننده بومی فایل آفلاین کل ایران (MBTiles)، کش خودکار سرور، خوشه‌بندی (Clustering) و نقشه حرارتی (Heatmap) مجهز شده است؛ هرگونه Fake GPS، روت یا دستکاری ساعت در ۶ لایه شناسایی می‌شود.',
                'radial_benefits'   => array(
                    array( 'title' => '۴ لایه نقشه ۱۰۰٪ رایگان + ایران آفلاین', 'icon' => 'gps', 'color' => '#0F294A', 'bullets' => array( 'خیابان OSM، ماهواره Esri، عوارض OpenTopoMap و روشن بدون کلید API', 'پشتیبانی کامل از بسته نقشه کاملاً آفلاین ایران (.mbtiles) در شبکه بسته', 'سوییچ خودکار سرورهای رایگان + کش دیسک هنگام کندی اینترنت' ) ),
                    array( 'title' => 'دفاع ۶ لایه ضدتقلب موقعیت', 'icon' => 'shield', 'color' => '#F97316', 'bullets' => array( 'تشخیص نرم‌افزارهای Mock GPS و موقعیت جعلی در موبایل', 'شناسایی جهش غیرفیزیکی سرعت، روت و شبیه‌ساز', 'کنترل دستکاری ساعت گوشی و ناهنجاری دکل/Wi-Fi' ) ),
                    array( 'title' => 'هیت‌مپ، خوشه‌بندی و مستندسازی ویزیت', 'icon' => 'doc', 'color' => '#0F294A', 'bullets' => array( 'ثبت حضور در محل مشتری همراه با عکس و زمان واقعی', 'خوشه‌بندی هوشمند، نقشه حرارتی و فیلتر شهر/واحد/باتری زیر ۳۰٪', 'پخش مجدد مسیر حرکت (Route Playback) و دکمه هشدار اضطراری' ) ),
                    array( 'title' => 'پایدار در نقاط کور و بدون ردیاب سخت‌افزاری', 'icon' => 'chart', 'color' => '#F97316', 'bullets' => array( 'صف آفلاین موبایل و همگام‌سازی خودکار پس از بازگشت آنتن', 'حذف هزینه خرید و سیم‌کارت ردیاب سخت‌افزاری جداگانه', 'تحلیل دقیق عملیات میدانی و کاهش چشمگیر هزینه سوخت و تردد' ) ),
                ),
                'schematic_title'   => 'FIELD GPS · 4-LAYER FREE MAPS & MBTILES ARCHITECTURE',
                'schematic_subtitle'=> 'معماری تله‌متری میدانی — سرویس اندروید، موتور ۶لایه ضدتقلب، ۴ لایه نقشه رایگان و MBTiles ایران',
                'schematic_caption' => 'داده‌های موقعیت و مدارک ویزیت پس از عبور از موتور راستی‌آزمایی ۶ لایه، روی ۴ لایه نقشه رایگان با کش خودکار یا بسته آفلاین ایران (.mbtiles) نمایش داده می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'tracking_antispoof', 'vault' ),
                'companion_addons'  => array( 'smartconnect_proxy', 'livekit_ptt' ),
                'faqs'              => self::build_addon_faqs( 'ردیابی میدانی GPS، نقشه ۴ لایه رایگان ایران و ضدتقلب ۶ لایه', 'پله‌های پایه، اقتصادی و مهندسی', 'سازمانی (Enterprise) و پریمیوم پلاس', 'به‌ازای هر ۱٬۰۰۰ کاربر ردیابی فعال: +۲ هسته پردازنده و +۲ گیگابایت رم', 'tracking_antispoof' ),
            ),

            'addon:livekit_ptt' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 04 // پیشنهادی · تماس گروهی HD و بی‌سیم واکی‌تاکی',
                'hero_headline'     => 'جلسات تصویری اختصاصی و بی‌سیم فوری گروهی روی سرور خود سازمان',
                'hero_subheadline'  => 'با فشردن یک دکمه (Push-to-Talk) با کل تیم عملیاتی یا حراست صحبت کنید و جلسات ویدئویی محرمانه را بدون سرویس خارجی برگزار نمایید.',
                'en_tagline'        => 'MODULE 04 · LIVEKIT SFU & TACTICAL PTT',
                'kpis'              => array(
                    array( 'label' => 'بی‌سیم گروهی PTT', 'value' => 'تاخیر فوق‌العاده کم' ),
                    array( 'label' => 'کنفرانس صوتی/تصویری', 'value' => 'کیفیت HD چندنفره' ),
                    array( 'label' => 'عبور از فایروال/NAT', 'value' => 'رله Coturn اختصاصی' ),
                    array( 'label' => 'کنترل مدیر جلسه', 'value' => 'میکروفون + اشتراک صفحه' ),
                ),
                'editorial_quote'   => 'در لحظه‌های حساس عملیاتی، یک ثانیه تاخیر در برقراری تماس می‌تواند پرهزینه باشد؛ بی‌سیم و کنفرانس اختصاصی همیشه آماده فرمان است.',
                'editorial_story'   => 'ماژول LiveKit & PTT نیاز سازمان به نرم‌افزارهای کنفرانس خارجی و دستگاه‌های بی‌سیم پرهزینه را برطرف می‌کند. پرسنل در شبکه داخلی یا اینترنت می‌توانند جلسات صوتی و تصویری چندنفره HD با اشتراک صفحه برگزار کنند و تیم‌های حراست، کارخانه یا عملیات از کانال‌های بی‌سیم فوری Push-to-Talk بهره ببرند.',
                'radial_benefits'   => array(
                    array( 'title' => 'بی‌سیم فوری (Walkie-Talkie PTT)', 'icon' => 'ptt', 'color' => '#0F294A', 'bullets' => array( 'صحبت آنی گروهی با نگه‌داشتن یک دکمه در موبایل و وب', 'بدون محدودیت برد رادیویی در کل شعب و کارگاه‌ها', 'ایده‌آل برای حراست، لجستیک، انبار و تیم‌های بحران' ) ),
                    array( 'title' => 'اتاق‌های کنفرانس اختصاصی HD', 'icon' => 'users', 'color' => '#F97316', 'bullets' => array( 'تماس‌های صوتی و تصویری چندنفره روی سرور خودتان', 'اشتراک‌گذاری صفحه نمایش برای جلسات مهندسی و مدیریتی', 'مدیریت دسترسی صحبت و میکروفون توسط میزبان جلسه' ) ),
                    array( 'title' => 'امنیت کامل جلسات هیئت‌مدیره', 'icon' => 'shield', 'color' => '#0F294A', 'bullets' => array( 'عدم عبور صدا و تصویر جلسات از سرورهای ابری خارجی', 'رمزنگاری کامل جریان رسانه در طول انتقال', 'پایداری بالا با رله اختصاصی در شبکه‌های دارای فایروال' ) ),
                    array( 'title' => 'صرفه‌جویی در هزینه تجهیزات', 'icon' => 'chart', 'color' => '#F97316', 'bullets' => array( 'حذف خرید و نگهداری بی‌سیم‌های فیزیکی و اشتراک زوم/تیمز', 'مقیاس‌پذیری روان با افزایش تعداد جلسات هم‌زمان', 'قابل اجرا روی همان سرور یا یک سرور رسانه مجزا' ) ),
                ),
                'schematic_title'   => 'LIVEKIT SFU & PUSH-TO-TALK ARCHITECTURE',
                'schematic_subtitle'=> 'معماری سرویس کنفرانس و بی‌سیم — مسیریابی هوشمند رسانه SFU و رله Coturn',
                'schematic_caption' => 'جریان صدا، تصویر و پیام‌های بی‌سیم PTT مستقیماً از طریق سرور رسانه LiveKit و رله Coturn داخلی سازمان با کمترین تاخیر میان اعضا توزیع می‌شود.',
                'active_layers'     => array( 'clients', 'gateway', 'livekit_ptt', 'vault' ),
                'companion_addons'  => array( 'tracking_antispoof' ),
                'faqs'              => self::build_addon_faqs( 'تماس گروهی LiveKit و بی‌سیم واکی‌تاکی (PTT)', 'پله‌های پایه، اقتصادی و مهندسی', 'سازمانی (Enterprise) و پریمیوم پلاس', 'به‌ازای هر ۱۵۰ کاربر هم‌زمان در تماس: +۲ هسته پردازنده و +۲ گیگابایت رم', 'livekit_ptt' ),
            ),

            'addon:enterprise_iam_siem_dlp' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 05 // حاکمیت امنیت سازمانی، AD و ضدنشت داده',
                'hero_headline'     => 'اتصال به Active Directory، ممیزی SIEM و جلوگیری هوشمند از نشت اسناد',
                'hero_subheadline'  => 'امنیت تراز بانکی را به هر پله از سیستم اپیک اضافه کنید؛ از ورود یکپارچه سازمانی تا واترمارک صفحه و پاکسازی از راه دور.',
                'en_tagline'        => 'MODULE 05 · IAM · SIEM · DLP SHIELD',
                'kpis'              => array(
                    array( 'label' => 'ورود یکپارچه SSO', 'value' => 'AD / LDAPS / OIDC' ),
                    array( 'label' => 'پیشگیری از نشت داده', 'value' => 'موتور DLP هوشمند' ),
                    array( 'label' => 'ارسال لاگ امنیتی', 'value' => 'استاندارد SIEM (CEF)' ),
                    array( 'label' => 'حفاظت موبایل', 'value' => 'واترمارک + Remote Wipe' ),
                ),
                'editorial_quote'   => 'وقتی هر سند حساس پیش از خروج کنترل می‌شود و هر رویداد با امضای زنجیره‌ای ثبت می‌گردد، آرامش خاطر حراست و هیئت‌مدیره تضمین است.',
                'editorial_story'   => 'ماژول امنیت پیشرفته (IAM / SIEM / DLP) برای سازمان‌هایی طراحی شده که الزامات سخت‌گیرانه ممیزی و امنیت اطلاعات دارند. کاربران با نام کاربری دامنه (Active Directory) وارد می‌شوند، ارسال اطلاعات حساس مانند کدملی، شماره کارت یا کلیدواژه‌های محرمانه کنترل و مسدود می‌شود، و تمامی رخدادها به سامانه SIEM ارسال می‌گردند.',
                'radial_benefits'   => array(
                    array( 'title' => 'اتصال یکپارچه Active Directory', 'icon' => 'users', 'color' => '#0F294A', 'bullets' => array( 'احراز هویت مستقیم از طریق LDAPS و استاندارد OIDC', 'همگام‌سازی خودکار پرسنل و چارت سازمانی بدون دوباره‌کاری', 'قطع آنی دسترسی در کل سامانه با غیرفعال شدن اکانت دامنه' ) ),
                    array( 'title' => 'سپر ضدنشت اطلاعات (DLP)', 'icon' => 'shield', 'color' => '#F97316', 'bullets' => array( 'تشخیص و مسدودسازی ارسال کدملی، شماره کارت، شبا و کلیدواژه محرمانه', 'درج واترمارک پویا شامل نام کاربر روی صفحه نمایش', 'پاکسازی کامل داده‌های اپلیکیشن در صورت سرقت گوشی (Remote Wipe)' ) ),
                    array( 'title' => 'ممیزی تراز بانکی و SIEM', 'icon' => 'chart', 'color' => '#0F294A', 'bullets' => array( 'ارسال لحظه‌ای لاگ‌ها در قالب CEF/JSON به سرور SIEM سازمان', 'زنجیره لاگ غیرقابل دستکاری با هش زنجیره‌ای SHA-256', 'گزارش‌های شفاف آماده ارائه به تیم امنیت و بازرسی' ) ),
                    array( 'title' => 'نصب بدون وقفه روی پله فعلی', 'icon' => 'bolt', 'color' => '#F97316', 'bullets' => array( 'قابل افزودن به پله‌های پایه، اقتصادی، مهندسی و سازمانی', 'سربار سخت‌افزاری بسیار سبک (+۱ هسته و +۱ گیگ رم)', 'فعال‌سازی فوری بدون نیاز به مهاجرت یا تغییر دیتابیس' ) ),
                ),
                'schematic_title'   => 'ENTERPRISE IAM · SIEM · DLP ARCHITECTURE',
                'schematic_subtitle'=> 'معماری لایه امنیت پیشرفته — دروازه AD/OIDC، موتور بازرسی DLP و خروجی زنده SIEM',
                'schematic_caption' => 'هر درخواست ورود از Active Directory/OIDC اعتبارسنجی می‌شود، محتوای خروجی توسط فیلتر DLP بررسی شده و تمام رویدادها با زنجیره SHA-256 به SIEM ارسال می‌گردند.',
                'active_layers'     => array( 'clients', 'gateway', 'enterprise_iam_siem_dlp', 'vault' ),
                'companion_addons'  => array( 'smartconnect_proxy', 'ai_gateway' ),
                'faqs'              => self::build_addon_faqs( 'امنیت سازمانی پیشرفته (IAM / SIEM / DLP)', 'پله‌های پایه، اقتصادی، مهندسی و سازمانی', 'پریمیوم پلاس (Premium+)', '+۱ هسته پردازنده، +۱ گیگابایت رم و ۴۰ گیگابایت فضای لاگ ممیزی', 'enterprise_iam_siem_dlp' ),
            ),

            'addon:smartconnect_proxy' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 06 // دروازه اتصال هوشمند بدون نیاز به آی‌پی ثابت (307 + HTTPS Proxy)',
                'hero_headline'     => 'اتصال دائمی به سرور داخلی شرکت روی اینترنت معمولی مودم؛ بدون آی‌پی استاتیک و دردسر SSL',
                'hero_subheadline'  => 'دو مسیر هوشمند در یک ماژول: پلن اکونومی ریدایرکت لحظه‌ای 307 با ترافیک ۱۰۰٪ نامحدود (۴۰۰ هزار تومان/ماه) و پلن پرو پروکسی HTTPS بدون هشدار SSL (۹۵۰ هزار تومان/ماه) با اتصال مجدد خودکار هنگام تغییر آی‌پی مودم.',
                'en_tagline'        => 'MODULE 06 · SMARTCONNECT 307 & HTTPS GATEWAY',
                'kpis'              => array(
                    array( 'label' => 'پلن اکونومی 307', 'value' => '۴۰۰ هزار/ماه · نامحدود' ),
                    array( 'label' => 'پلن پرو پروکسی HTTPS', 'value' => '۹۵۰ هزار/ماه · ۱۰م سالانه' ),
                    array( 'label' => 'کشف تغییر آی‌پی مودم', 'value' => 'خودکار هر ۱۰ ثانیه' ),
                    array( 'label' => 'آزمایش رایگان اولیه', 'value' => '۷ روز کامل رایگان' ),
                ),
                'editorial_quote'   => 'با یک آدرس دائمی روی yektap.ir، حتی وقتی برق دفتر می‌رود و آی‌پی مودم عوض می‌شود، اتصال کاربران وب و اندروید به‌صورت خودکار و بدون خروج از حساب ادامه پیدا می‌کند.',
                'editorial_story'   => 'بسیاری از شرکت‌ها سرور داخلی اپیک را روی اینترنت معمولی (ADSL، VDSL، TD-LTE یا فیبر نوری بدون آی‌پی ثابت) راه‌اندازی می‌کنند. ماژول Epic SmartConnect این دغدغه را به‌طور کامل حل می‌کند: در پلن اکونومی (Instant 307 Redirect) ترافیک ۱۰۰٪ مستقیم به مودم شرکت شما می‌رود (حجم نامحدود و WebSocket بومی) و هنگام تغییر آی‌پی مودم، مکانیزم Smart Auto-Reconnect + کد تحویل نشست یک‌بارمصرف کاربر را بدون لاگین مجدد به آی‌پی جدید منتقل می‌کند؛ در پلن پرو (HTTPS Reverse Proxy) ترافیک با SSL معتبر yektap.ir و بدون هیچ هشدار مرورگر عبور می‌کند و امکان جابه‌جایی بین هر دو حالت در پنل کاربری وجود دارد.',
                'radial_benefits'   => array(
                    array( 'title' => 'پلن اکونومی ریدایرکت 307 (نامحدود)', 'icon' => 'bolt', 'color' => '#0F294A', 'bullets' => array( 'ماهانه ۴۰۰ هزار | سه‌ماهه ۱ میلیون | سالانه ۳٫۶ میلیون تومان', 'ترافیک ۱۰۰٪ نامحدود و مستقیم با WebSocket بومی پرسرعت', 'اتصال مجدد خودکار هنگام ری‌استارت مودم + تحویل امن نشست' ) ),
                    array( 'title' => 'پلن پرو پروکسی معکوس HTTPS', 'icon' => 'shield', 'color' => '#F97316', 'bullets' => array( 'ماهانه ۹۵۰ هزار | سالانه ۱۰ میلیون | ۳ماهه ۳٫۵م | ۶ماهه ۶م | سالانه پرترافیک ۱۶م | سازمانی ۸م/ماه', 'گواهی SSL معتبر yektap.ir بدون هشدار مرورگر و بدون فاش شدن آی‌پی سرور', 'قابلیت سوییچ آنی بین حالت پروکسی HTTPS و ریدایرکت 307 در پنل' ) ),
                    array( 'title' => 'عامل هوشمند ۱۰ ثانیه‌ای + ضدتکرار', 'icon' => 'server', 'color' => '#0F294A', 'bullets' => array( 'کشف سه‌لایه آی‌پی (UPnP/SSDP مودم + yektap.ir + پشتیبان)', 'امضای امنیتی HMAC-SHA256 با محافظت از حمله Replay و تشخیص CGNAT', 'راه‌اندازی یک‌کلیک در تب SmartConnect پنل سوپرادمین (ویندوز و اوبونتو)' ) ),
                    array( 'title' => 'حریم خصوصی، Geo-IP ایران و تست رایگان', 'icon' => 'chart', 'color' => '#F97316', 'bullets' => array( 'محدودسازی ترافیک به آی‌پی ایران + عدم ایندکس گوگل (noindex) + پین TLS', '۷ روز دوره تست کاملاً رایگان + ۳ روز مهلت تمدید بدون قطع ناگهانی', 'مدیریت کامل، تمدید و تغییر حالت از صفحه حساب کاربری yektap.ir' ) ),
                ),
                'schematic_title'   => 'EPIC SMARTCONNECT DUAL-MODE GATEWAY (307 + HTTPS PROXY)',
                'schematic_subtitle'=> 'معماری دوحالته دروازه اتصال هوشمند — ریدایرکت لحظه‌ای 307 نامحدود و پروکسی HTTPS بدون نیاز به آی‌پی ثابت',
                'schematic_caption' => 'عامل داخلی سرور اپیک هر ۱۰ ثانیه آی‌پی مودم را با امضای HMAC-SHA256 به دروازه yektap.ir اعلام می‌کند؛ کاربران با یک نشانی ثابت در حالت ریدایرکت 307 نامحدود یا پروکسی HTTPS متصل شده و هنگام تغییر آی‌پی به‌صورت خودکار بازیابی می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'smartconnect_proxy', 'vault' ),
                'companion_addons'  => array( 'tracking_antispoof', 'office_full', 'bpms_ece_pro' ),
                'faqs'              => self::build_addon_faqs( 'دروازه اتصال هوشمند بدون آی‌پی ثابت (Epic SmartConnect)', 'تمامی پله‌های پایه، اقتصادی، مهندسی، سازمانی و پریمیوم پلاس', 'سرویس اشتراکی مستقل با ۷ روز تست رایگان برای همه پله‌ها', 'بدون نیاز به سخت‌افزار اضافی روی سرور شما (فقط ۱ خط تنظیم در پنل سوپرادمین)', 'smartconnect_proxy' ),
            ),

            'addon:bpms_ece_pro' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 07 // جدید نسخه ۵.۰ · BPMS 2.0، ۲۲ فرم فرمول‌دار، OCR آفلاین، PKI/USB و ERP راهکاران',
                'hero_headline'     => 'اتوماسیون تراز اول سازمانی: طراحی فرآیند BPMN 2.0، ۲۲ فرم استاندارد، OCR فارسی ۱۰۰٪ آفلاین و اتصال به راهکاران',
                'hero_subheadline'  => 'بدون وابستگی به اینترنت و بدون هزینه دلاری؛ امضای چندنفره PKI/USB، تبادل ملی ECE، دروازه ایمیل، اسکنر رومیزی، تایپ صوتی و وب‌هوک رسمی همکاران سیستم (راهکاران و سپیدار).',
                'en_tagline'        => 'MODULE 07 · BPMS 2.0 · OFFLINE OCR · PKI/USB · ECE · RAHKARAN ERP',
                'kpis'              => array(
                    array( 'label' => 'قالب فرم استاندارد', 'value' => '۲۲ فرم ویرایش‌پذیر' ),
                    array( 'label' => 'موتور OCR و AI فارسی', 'value' => '۱۰۰٪ آفلاین روی سرور' ),
                    array( 'label' => 'امضای دیجیتال', 'value' => 'چندنفره + PKI + USB' ),
                    array( 'label' => 'اتصال نرم‌افزار مالی', 'value' => 'راهکاران + سپیدار + API' ),
                ),
                'editorial_quote'   => 'وقتی درخواست کالا، سقف چک مشتری، فرجه بدهی پخش و گردش کار خرید در یک موتور BPMS بومی بدون وابستگی به اینترنت به راهکاران وصل می‌شوند، سازمان با سرعت موشک تصمیم می‌گیرد.',
                'editorial_story'   => 'ماژول تخصصی BPMS، OCR آفلاین، امضای PKI/USB، تبادل ECE و ERP نسخه ۵.۰.۰ سیستم اپیک را در سطح کامل‌ترین اتوماسیون‌های سازمانی کشور قرار می‌دهد: طراح گرافیکی BPMN 2.0 با شبیه‌ساز مسیر و ارجاع خودکار SLA، ۲۲ فرم استاندارد کاملاً قابل ویرایش (از درخواست کالا با جدول چندردیفه و محاسبه خودکار تا تخفیف فروش، افزایش سقف چک و فرجه بدهی پخش با کنترل کدملی و شبا)، موتور OCR فارسی ۱۰۰٪ آفلاین روی سرور (Sharp + Tesseract fas_best + PDF)، نامه‌یار/خلاصه‌گر و جستجوی معنایی آفلاین، تایپ و خوانش صوتی فارسی، اسناد مشارکتی آنلاین، تبادل رسمی ECE XML، دروازه ایمیل دوطرفه، پل اسکنر TWAIN/WIA، بارکد دبیرخانه فیزیکی و مپینگ رسمی وب‌هوک همکاران سیستم (راهکاران و سپیدار).',
                'radial_benefits'   => array(
                    array( 'title' => 'طراح BPMS 2.0 و ۲۲ فرم ویرایش‌پذیر', 'icon' => 'kanban', 'color' => '#0F294A', 'bullets' => array( '۲۲ فرم آماده با جداول Master-Detail و فرمول امن بدون eval', 'فرم درخواست کالا، تخفیف فروش، افزایش سقف چک و فرجه بدهی پخش', 'اعتبارسنجی خودکار کدملی (Mod-11) و شبا (Mod-97) + هشدار SLA' ) ),
                    array( 'title' => 'OCR فارسی، نامه‌یار و RAG ۱۰۰٪ آفلاین', 'icon' => 'ai', 'color' => '#F97316', 'bullets' => array( 'تبدیل اسکن و PDF به متن جستجوپذیر داخل خود سرور بدون اینترنت', 'نامه‌یار، خلاصه‌گر، جستجوی معنایی آرشیو و تایپ/خوانش صوتی فارسی', 'اتصال به AI Vision یا Whisper بیرونی صرفاً به صورت اختیاری و مکمل' ) ),
                    array( 'title' => 'امضای چندنفره PKI، توکن USB و QR امن', 'icon' => 'shield', 'color' => '#0F294A', 'bullets' => array( 'امضای ترتیبی و موازی چند مدیر + امضای دیجیتال داخلی Ed25519', 'پشتیبانی از توکن سخت‌افزاری USB (PKCS#11) با سیاست ۴ سطحی ادمین', 'استعلام عمومی QR بدون نمایش متن نامه + واترمارک چاپ و ۵ سطح محرمانگی' ) ),
                    array( 'title' => 'ECE ملی، ایمیل، اسکنر و ERP راهکاران', 'icon' => 'server', 'color' => '#F97316', 'bullets' => array( 'ارسال و دریافت استاندارد ECE XML 1.0/1.1 + دروازه ایمیل IMAP/SMTP', 'اتصال مستقیم اسکنر رومیزی (TWAIN/WIA) + رسید بارکدی دبیرخانه فیزیکی', 'وب‌هوک HMAC و API رسمی سازگار با همکاران سیستم (راهکاران و سپیدار)' ) ),
                ),
                'schematic_title'   => 'BPMS 2.0 · OFFLINE OCR · PKI/USB · ECE & RAHKARAN ERP ARCHITECTURE',
                'schematic_subtitle'=> 'معماری ماژول حرفه‌ای نسخه ۵.۰ — پردازش ۱۰۰٪ آفلاین روی سرور + اتصال دوطرفه به ERP و ECE',
                'schematic_caption' => 'موتور BPMS 2.0، خط لوله آفلاین OCR/RAG، امضای PKI/USB، پل ECE و وب‌هوک راهکاران همگی داخل سرور داخلی سازمان اجرا می‌شوند و هیچ داده محرمانه‌ای را به بیرون ارسال نمی‌کنند.',
                'active_layers'     => array( 'clients', 'gateway', 'office_full', 'bpms_ece_pro', 'vault' ),
                'companion_addons'  => array( 'multi_company_holding', 'office_full', 'enterprise_iam_siem_dlp' ),
                'faqs'              => self::build_addon_faqs( 'BPMS گرافیکی، ۲۲ فرم، OCR آفلاین، PKI/USB، ECE و ERP راهکاران', 'پله‌های پایه، اقتصادی، مهندسی و سازمانی', 'پریمیوم پلاس (Premium+)', '+۲ هسته پردازنده و +۴ گیگابایت رم (برای صف OCR آفلاین و BPMS)', 'bpms_ece_pro' ),
            ),

            'addon:multi_company_holding' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 08 // جدید نسخه ۵.۰ · هلدینگ چندشرکتی و چنددبیرخانه‌ای (رایگان در Enterprise و Premium+)',
                'hero_headline'     => 'مدیریت چندین شرکت، سربرگ، مهر و دبیرخانه مستقل روی یک سرور متمرکز',
                'hero_subheadline'  => 'ویژه هلدینگ‌ها و گروه‌های تجاری؛ ایزوله‌سازی کامل مکاتبات هر شرکت تابعه، شماره‌گذاری مجزای هر دبیرخانه و جابه‌جایی آنی سمت مدیران بین شرکت‌ها.',
                'en_tagline'        => 'MODULE 08 · MULTI-COMPANY & MULTI-SECRETARIAT HOLDING',
                'kpis'              => array(
                    array( 'label' => 'در پله Enterprise / Premium+', 'value' => '۱۰۰٪ رایگان و فعال' ),
                    array( 'label' => 'سقف در پله‌های پایین‌تر', 'value' => '۱ شرکت (بدون ماژول)' ),
                    array( 'label' => 'دبیرخانه و سربرگ', 'value' => 'نامحدود به ازای هر شرکت' ),
                    array( 'label' => 'سوییچر چندسمتی مدیر', 'value' => 'آنی در وب و موبایل' ),
                ),
                'editorial_quote'   => 'مدیرعامل یک هلدینگ نباید برای امضای نامه‌های پنج شرکت تابعه، پنج بار از سامانه خارج و وارد شود؛ همه دبیرخانه‌ها با ایزوله مطلق در یک نگاه آماده فرمان‌اند.',
                'editorial_story'   => 'ماژول هلدینگ چندشرکتی و چنددبیرخانه‌ای (Multi-Company Holding) به گروه‌های شرکتی امکان می‌دهد روی یک زیرساخت واحد، چندین شخصیت حقوقی با سربرگ، مهر دیجیتال، الگوی شماره‌گذاری نامه و چارت سازمانی کاملاً ایزوله تعریف کنند. در پله‌های سازمانی (Enterprise) و پریمیوم پلاس (Premium+) این قابلیت به‌صورت رایگان و پیش‌فرض فعال است و در پله‌های پایه، اقتصادی و مهندسی به‌صورت ماژول افزایشی قابل فعال‌سازی است.',
                'radial_benefits'   => array(
                    array( 'title' => 'چند شرکت و دبیرخانه کاملاً ایزوله', 'icon' => 'users', 'color' => '#0F294A', 'bullets' => array( 'سربرگ، لوگو، مهر دیجیتال و اندیکاتور شماره‌گذاری مجزا برای هر شرکت', 'جداسازی دقیق نامه‌ها و آرشیو شرکت‌های تابعه بدون تداخل دسترسی', 'ارجاع رسمی بین‌شرکتی داخل هلدینگ با حفظ تاریخچه کامل' ) ),
                    array( 'title' => 'سمت سازمانی مستقل و تحویل سمت', 'icon' => 'shield', 'color' => '#F97316', 'bullets' => array( 'تعریف چند سمت در چند شرکت برای یک فرد (مثلاً مدیرعامل دو شرکت)', 'تحویل کامل آرشیو سمت به مدیر جدید با حفظ نام امضاکننده قبلی', 'کارتابل تفکیکی دستیار/رئیس دفتر بدون حق امضا و عبور خودکار محرمانه‌ها' ) ),
                    array( 'title' => 'سیاست تجاری شفاف و منصفانه', 'icon' => 'chart', 'color' => '#0F294A', 'bullets' => array( 'رایگان و فعال از پیش روی پله‌های سازمانی (Enterprise) و پریمیوم پلاس', 'قابل افزودن فوری با توکن EPIC-MOD-V1 روی پله‌های پایه، اقتصادی و مهندسی', 'حذف هزینه خرید لایسنس و سرور جداگانه برای هر شرکت تابعه' ) ),
                    array( 'title' => 'گزارش تجمیعی هیئت‌مدیره هلدینگ', 'icon' => 'server', 'color' => '#F97316', 'bullets' => array( 'پایش عملکرد، SLA و حجم مکاتبات تمام شرکت‌های تابعه در یک پنل', 'پشتیبانی کامل از اپلیکیشن اندروید با سوییچر سریع سمت و شرکت', 'بکاپ رمزنگاری‌شده AES-256-GCM سراسری برای کل هلدینگ' ) ),
                ),
                'schematic_title'   => 'MULTI-COMPANY & MULTI-SECRETARIAT HOLDING ARCHITECTURE',
                'schematic_subtitle'=> 'معماری هلدینگی — ایزوله‌سازی شرکت‌های تابعه، چنددبیرخانه‌ای و سوییچر چندسمتی',
                'schematic_caption' => 'هر شرکت تابعه دارای شناسه سازمانی، دبیرخانه، مهر و اندیکاتور اختصاصی است و مدیران با یک کلیک بین سمت‌های خود در شرکت‌های مختلف جابه‌جا می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'office_full', 'multi_company_holding', 'vault' ),
                'companion_addons'  => array( 'bpms_ece_pro', 'office_full', 'smartconnect_proxy' ),
                'faqs'              => self::build_addon_faqs( 'هلدینگ چندشرکتی و چنددبیرخانه‌ای (Multi-Company Holding)', 'پله‌های پایه (Basic)، اقتصادی (Economic) و مهندسی (Engineering)', 'سازمانی (Enterprise) و پریمیوم پلاس (رایگان و فعال)', 'بدون نیاز به سخت‌افزار اضافه (صرفاً در همان پایگاه داده PostgreSQL سازمان)', 'multi_company_holding' ),
            ),

            'addon:sayad_cheque_pro' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 09 // ماژول تجاری مستقل نسخه ۵.۲.۳ · استعلام چک صیادی اپیک (خارج از تمامی ۵ پله)',
                'hero_headline'     => 'استعلام هوشمند چک صیادی اپیک (۱۹۶۸۹، ۲۴۰۹۰ و پیچک ۲۲۰۳۶) با اسکن چندجهته QR، پرسپکتیو و ضدتقلب دارنده',
                'hero_subheadline'  => 'ماژول تجاری کاملاً مستقل با منوی اختصاصی در وب و اندروید؛ رمزگشایی ترکیبی QR در تمام جهات، جداسازی ۴نقطه‌ای لاشه چک بدون خطای فاکتور زیرین، صف دسته‌ای تا ۳۰ چک، کنترل مغایرت دارندگان پیچک و دریافت پویای سلکتورهای بانک مرکزی.',
                'en_tagline'        => 'MODULE 09 · STANDALONE EPIC SAYAD CHEQUE INQUIRY PRO',
                'kpis'              => array(
                    array( 'label' => 'تعرفه پایه مستقل', 'value' => '۴۰٬۰۰۰٬۰۰۰ تومان (قابل ویرایش)' ),
                    array( 'label' => 'وضعیت در ۵ پله', 'value' => 'کاملاً مستقل (خارج از پله‌ها)' ),
                    array( 'label' => 'درگاه‌های بانک مرکزی', 'value' => '۱۹۶۸۹ · ۲۴۰۹۰ · پیچک ۲۲۰۳۶' ),
                    array( 'label' => 'تحلیل تصویر و QR', 'value' => 'ZXing WASM آفلاین + ۴نقطه پرسپکتیو' ),
                ),
                'editorial_quote'   => 'یک چک با مغایرت دارنده، تاریخ یا مبلغ بین لاشه و سامانه پیچک می‌تواند کل نقدینگی شرکت را قفل کند؛ استعلام چک صیادی اپیک تمام ریسک را پیش از قفل بانکی آشکار می‌کند.',
                'editorial_story'   => 'ماژول تجاری «استعلام چک صیادی اپیک» (sayad_cheque_pro) به‌صورت کاملاً مستقل از تمامی ۵ پله فروش (حتی Enterprise و Premium+) عرضه می‌شود و با فعال‌سازی لایسنس، یک منوی سطح بالای مجزا در وب و اپلیکیشن اندروید با کنترل دسترسی فردی، صف پردازش دسته‌ای تا ۳۰ برگه چک و ابزار صاف‌کردن پرسپکتیو در اختیار واحد مالی قرار می‌دهد.',
                'radial_benefits'   => array(
                    array( 'title' => 'تحلیل آفلاین چندجهته، پرسپکتیو و صف ۳۰ چک', 'icon' => 'shield', 'color' => '#0F294A', 'bullets' => array( 'رمزگشایی آفلاین QR در ۴ جهت (۰/۹۰/۱۸۰/۲۷۰°) با ZXing WASM و حذف خودکار بارکد فاکتور', 'صاف‌کردن ۴نقطه‌ای پرسپکتیو و برش کانتور ۲:۱ برگه چک با نادیده‌گرفتن کامل متون حاشیه', 'صف آپلود دسته‌ای تا ۳۰ چک، کالیبراسیون اختصاصی هر بانک و ویرایش ارقام پیش از قفل دائمی' ) ),
                    array( 'title' => 'استعلام پایدار بانک مرکزی و ضدتقلب پیچک', 'icon' => 'chart', 'color' => '#F97316', 'bullets' => array( 'پشتیبانی کامل از ۱۹۶۸۹، ۲۴۰۹۰ و پیچک ۲۲۰۳۶ با پذیرش شخص حقوقی/شرکتی و تایپ ویرگول مبلغ', 'استخراج کل جدول دارندگان پیچک و هشدار قرمز مغایرت با پروفایل مادر، کنترل ۱۰ برابری و سقف اعتبار', 'اکستنشن ۵.۲.۳ با فالبک خودکار تب مرورگر، دریافت پویای سلکتورها و تله‌متری سلامت DOM بدون هیچ داده شخصی' ) ),
                    array( 'title' => 'پروفایل مادر، صادرکنندگان و دفترچه مشتریان', 'icon' => 'users', 'color' => '#0F294A', 'bullets' => array( 'تعریف پروفایل مادر در ۴ نوع هویت (حقیقی/حقوقی ایرانی و اتباع)', 'تفکیک خودکار سابقه صادرکنندگان چک و نمایش وضعیت رنگ اعتباری (سفید تا قرمز)', 'دفترچه مشتریان اختیاری با فیلدهای نامحدود و صدور رسید رسمی PDF/تصویر/متن با نشان تطابق' ) ),
                    array( 'title' => 'کاملاً مستقل با اشتراک‌گذاری کنترل‌شده', 'icon' => 'server', 'color' => '#F97316', 'bullets' => array( 'خارج از تمام پله‌ها (فروش مستقل با قیمت پایه ۴۰ میلیون تومان، قابل ویرایش دستی در ووکامرس)', 'ذخیره‌سازی سریع روی دیسک احرازهویت‌شده و ماتریس مجوز فردی در سوپرادمین', 'ارسال اختیاری رسید به نامه رسمی اتوماسیون صرفاً با مجوز صریح مدیر کل' ) ),
                ),
                'schematic_title'   => 'STANDALONE EPIC SAYAD CHEQUE INQUIRY PRO ARCHITECTURE',
                'schematic_subtitle'=> 'معماری مستقل صیاد اپیک ۵.۲.۳ — تحلیل آفلاین چندجهته QR، پرسپکتیو، صف دسته‌ای، ضدتقلب پیچک و سلکتور پویا',
                'schematic_caption' => 'تمام تصاویر چک، QR و آرشیو استعلام‌ها روی سرور اختصاصی سازمان ذخیره می‌شود؛ پس از تایید (و رفع هرگونه هشدار مغایرت دارنده) خروجی بانک مرکزی قفل دائمی می‌گردد و تله‌متری فنی سلکتورها بدون هیچ داده هویتی یا مالی ثبت می‌شود.',
                'active_layers'     => array( 'clients', 'gateway', 'sayad_cheque_pro', 'vault' ),
                'companion_addons'  => array( 'office_full', 'bpms_ece_pro', 'smartconnect_proxy' ),
                'faqs'              => self::build_addon_faqs( 'استعلام چک صیادی اپیک / Epic Sayad Cheque Pro', 'تمامی ۵ پله فروش (به‌صورت ماژول تجاری کاملاً مستقل)', 'هیچ‌یک از پله‌ها (فروش صرفاً مستقل و مجزا)', '+۱ گیگابایت رم برای خط لوله آفلاین Sharp + ZXing WASM + jsQR + OCR تصویر چک', 'sayad_cheque_pro' ),
            ),

            'addon:bpms_workflow_engine' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 10 // زیرمجموعه ماژولار · موتور BPMS 2.0 و ۲۲ فرم فرمول‌دار',
                'hero_headline'     => 'اتوماسیون فرآیندها با طراح گرافیکی BPMN 2.0 و ۲۲ فرم آماده رسمی متصل به کارتابل',
                'hero_subheadline'  => 'بدون نیاز به خرید کل بسته جامع ECE/PKI؛ فرآیندهای خرید، درخواست کالا، تخفیف فروش و فرجه پخش را مستقیم به نامه‌های رسمی متصل کنید.',
                'en_tagline'        => 'MODULE 10 · BPMS 2.0 WORKFLOW ENGINE & 22 EDITABLE FORMS',
                'kpis'              => array(
                    array( 'label' => 'تعرفه پایه ماژول', 'value' => '۲۲٬۰۰۰٬۰۰۰ تومان' ),
                    array( 'label' => 'فرم‌های استاندارد', 'value' => '۲۲ فرم ویرایش‌پذیر' ),
                    array( 'label' => 'تایید و ارجاع', 'value' => 'پاراف/تایید/رد/اصلاح' ),
                    array( 'label' => 'پشتیبانی فرمول', 'value' => 'بدون eval و کاملاً ایمن' ),
                ),
                'editorial_quote'   => 'وقتی هر فرم فروش یا درخواست کالا به‌طور خودکار تبدیل به نامه رسمی دارای تاریخچه پاراف می‌شود، هیچ تقاضایی میان پیام‌ها گم نخواهد شد.',
                'editorial_story'   => 'بسته ماژولار موتور BPMS 2.0 و ۲۲ فرم استاندارد به سازمان‌هایی که می‌خواهند فرآیندهای گردش کار و فرم‌های مالی/فروش/انبار را بدون خرید یکجای پکیج کامل ECE و توکن USB فعال کنند، امکان می‌دهد دقیقاً همین قابلیت را به شکل مستقل اضافه نمایند.',
                'radial_benefits'   => array(
                    array( 'title' => 'طراح BPMN 2.0 و شبیه‌ساز مسیر', 'icon' => 'kanban', 'color' => '#0F294A', 'bullets' => array( 'گره‌های تایید ترتیبی و موازی با گیت‌وی‌های شرطی', 'شبیه‌ساز گرافیکی پیش از انتشار فرآیند', 'هشدار تاخیر SLA و ارجاع خودکار به جانشین' ) ),
                    array( 'title' => '۲۲ فرم رسمی و فرم‌ساز ادمین', 'icon' => 'doc', 'color' => '#F97316', 'bullets' => array( 'تولید مستقیم نامه رسمی در کارتابل با پاراف و تایید/رد/اصلاح', 'شروط نمایش پویا visibleIf و جداول چندردیفه محاسباتی', 'اعتبارسنجی خودکار کدملی (Mod-11) و شبا (Mod-97)' ) ),
                ),
                'schematic_title'   => 'MODULAR BPMS 2.0 & 22 FORMS ENGINE',
                'schematic_subtitle'=> 'معماری ماژولار BPMS و تولید نامه رسمی از ۲۲ فرم استاندارد',
                'schematic_caption' => 'تمام فرم‌های ثبت‌شده به‌صورت خودکار نامه رسمی قابل ممیزی در کارتابل ایجاد می‌کنند و با خرید بسته جامع bpms_ece_pro نیز این ماژول به‌طور خودکار فعال است.',
                'active_layers'     => array( 'clients', 'gateway', 'office_full', 'bpms_ece_pro', 'vault' ),
                'companion_addons'  => array( 'ai_ocr_speech_pack', 'pki_usb_token_pack', 'ece_erp_connector' ),
                'faqs'              => self::build_addon_faqs( 'موتور BPMS 2.0 و ۲۲ فرم فرمول‌دار', 'تمامی پله‌های پایه، اقتصادی، مهندسی و سازمانی', 'پریمیوم پلاس (Premium+) و بسته جامع bpms_ece_pro', '+۱ هسته پردازنده و +۱ گیگابایت رم', 'bpms_workflow_engine' ),
            ),

            'addon:ai_ocr_speech_pack' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 11 // زیرمجموعه ماژولار · OCR فارسی آفلاین، گفتار/تایپ صوتی و خلاصه‌ساز',
                'hero_headline'     => 'اسکن PDF به متن، خوانش صوتی فارسی آفلاین (Piper) و تایپ صوتی (Vosk) روی سرور خودتان',
                'hero_subheadline'  => 'حذف کامل دانلود ۷۴۸ مگابایتی از مرورگر کاربران؛ تمام پردازش‌های OCR و صوتی روی سرور داخلی و با صفر هزینه ارزی اجرا می‌شوند.',
                'en_tagline'        => 'MODULE 11 · OFFLINE PERSIAN OCR & PIPER/VOSK SPEECH PACK',
                'kpis'              => array(
                    array( 'label' => 'تعرفه پایه ماژول', 'value' => '۱۸٬۰۰۰٬۰۰۰ تومان' ),
                    array( 'label' => 'گوینده‌های آفلاین', 'value' => 'amir · gyro · ganji_adabi' ),
                    array( 'label' => 'تایپ صوتی آفلاین', 'value' => 'Vosk + whisper.cpp' ),
                    array( 'label' => 'OCR و تبدیل PDF', 'value' => 'WASM Tesseract 5 داخلی' ),
                ),
                'editorial_quote'   => 'مدیران می‌توانند در خودرو یا میان جلسات نامه‌های رسمی را با صدای طبیعی فارسی بشنوند و پاسخ را با گفتار فارسی تایپ کنند.',
                'editorial_story'   => 'این ماژول تمام زیرساخت هوش متنی و صوتی آفلاین اپیک را یکجا فعال می‌کند: تبدیل فایل‌های اسکن‌شده و PDF چندصفحه‌ای به متن قابل جستجو و ارسال مستقیم به پیش‌نویس نامه، خلاصه‌ساز نامه و خوانش/تایپ صوتی فارسی ۱۰۰٪ آفلاین روی سرور.',
                'radial_benefits'   => array(
                    array( 'title' => 'OCR فارسی و PDF چندصفحه‌ای آفلاین', 'icon' => 'ai', 'color' => '#0F294A', 'bullets' => array( 'تبدیل اسکن و PDF به متن و ارسال یک‌کلیک به نامه', 'بهینه‌سازی تصویر خودکار با Sharp قبل از استخراج متن', 'بدون ارسال اسناد محرمانه به اینترنت یا سرویس‌های ابری' ) ),
                    array( 'title' => 'گفتار و تایپ صوتی ۱۰۰٪ سرورمحور', 'icon' => 'bolt', 'color' => '#F97316', 'bullets' => array( 'موتور Piper با انتخاب چند صدای فارسی و تست زنده در پنل ادمین', 'موتور Vosk و whisper.cpp برای دیکته فارسی بدون وابستگی به گوگل', 'حذف دانلود سنگین از مرورگر کاربران و اجرای فوری در وب و اندروید' ) ),
                ),
                'schematic_title'   => 'OFFLINE PERSIAN OCR & PIPER/VOSK SPEECH PIPELINE',
                'schematic_subtitle'=> 'معماری خط لوله آفلاین OCR فارسی و تبدیل متن/گفتار سمت سرور',
                'schematic_caption' => 'تمام پردازش‌های Tesseract WASM، Piper ONNX و Vosk STT در سرور داخلی شما انجام می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'bpms_ece_pro', 'vault' ),
                'companion_addons'  => array( 'bpms_workflow_engine', 'ai_gateway', 'office_full' ),
                'faqs'              => self::build_addon_faqs( 'بسته OCR فارسی آفلاین و گفتار/تایپ صوتی (Piper/Vosk)', 'تمامی پله‌های پایه، اقتصادی، مهندسی و سازمانی', 'پریمیوم پلاس (Premium+) و بسته جامع bpms_ece_pro', '+۱ هسته پردازنده و +۲ گیگابایت رم', 'ai_ocr_speech_pack' ),
            ),

            'addon:pki_usb_token_pack' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 12 // زیرمجموعه ماژولار · امضای چندنفره PKI، توکن USB و QR امن',
                'hero_headline'     => 'امضای دیجیتال چندنفره، پل توکن سخت‌افزاری USB (PKCS#11) و تصدیق اصالت QR',
                'hero_subheadline'  => 'سیاست ۴ سطحی ادمین برای اجبار توکن USB در نامه‌های حساس به‌همراه استعلام عمومی QR بدون نمایش متن محرمانه نامه.',
                'en_tagline'        => 'MODULE 12 · MULTI-SIGNER PKI, USB TOKEN & SECURE QR',
                'kpis'              => array(
                    array( 'label' => 'تعرفه پایه ماژول', 'value' => '۱۴٬۰۰۰٬۰۰۰ تومان' ),
                    array( 'label' => 'توکن سخت‌افزاری', 'value' => 'PKCS#11 USB (۴ سطحی)' ),
                    array( 'label' => 'الگوریتم رمزنگاری', 'value' => 'Ed25519 + SHA-256' ),
                    array( 'label' => 'تایید اصالت عمومی', 'value' => 'QR بدون افشای متن' ),
                ),
                'editorial_quote'   => 'اصالت یک قرارداد یا ابلاغیه رسمی باید حتی بیرون از شرکت با اسکن یک QR ساده قابل استعلام باشد بدون آنکه کلمه‌ای از متن آن لو برود.',
                'editorial_story'   => 'بسته تخصصی PKI و توکن USB برای سازمان‌هایی طراحی شده که الزامات حقوقی امضای ترتیبی/موازی چند مدیر، توکن سخت‌افزاری USB و چاپ با واترمارک امنیتی ۵ سطحی را به شکل مجزا نیاز دارند.',
                'radial_benefits'   => array(
                    array( 'title' => 'امضای چندنفره و سیاست ۴ سطحی USB', 'icon' => 'shield', 'color' => '#0F294A', 'bullets' => array( 'امضای ترتیبی یا موازی مدیران و معاونین روی یک نامه', 'پشتیبانی پل PKCS#11 برای توکن‌های سخت‌افزاری متداول ایران', 'اجبار یا اختیار سطح توکن به تفکیک شرکت و سمت سازمانی' ) ),
                    array( 'title' => 'چاپ امن با واترمارک و QR', 'icon' => 'doc', 'color' => '#F97316', 'bullets' => array( 'تایید صحت نامه از بیرون با کد QR بدون افشای متن داخلی', 'واترمارک پنج‌سطحی محرمانگی و مشخصات چاپ‌کننده روی PDF' ) ),
                ),
                'schematic_title'   => 'PKI MULTI-SIGNER & PKCS#11 USB TOKEN ARCHITECTURE',
                'schematic_subtitle'=> 'معماری امضای حقوقی چندنفره، توکن سخت‌افزاری و تصدیق اصالت QR',
                'schematic_caption' => 'کلیدهای امضا و زنجیره گواهی با لاگ کامل ممیزی روی سرور سازمان نگهداری و تایید می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'bpms_ece_pro', 'vault' ),
                'companion_addons'  => array( 'bpms_workflow_engine', 'ece_erp_connector', 'enterprise_iam_siem_dlp' ),
                'faqs'              => self::build_addon_faqs( 'امضای چندنفره PKI، توکن سخت‌افزاری USB و QR امن', 'تمامی پله‌های پایه، اقتصادی، مهندسی و سازمانی', 'پریمیوم پلاس (Premium+) و بسته جامع bpms_ece_pro', 'بدون نیاز به سخت‌افزار اضافه', 'pki_usb_token_pack' ),
            ),

            'addon:ece_erp_connector' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 13 // زیرمجموعه ماژولار · تبادل ملی ECE XML، ایمیل و ERP راهکاران/سپیدار',
                'hero_headline'     => 'اتصال رسمی به همکاران سیستم (راهکاران و سپیدار)، تبادل ECE XML و دروازه ایمیل',
                'hero_subheadline'  => 'ارسال و دریافت نامه‌های بین‌سازمانی در استاندارد ملی ECE 1.0/1.1، پل اسکنر رومیزی و وب‌هوک امضاشده نرم‌افزارهای مالی.',
                'en_tagline'        => 'MODULE 13 · ECE XML 1.1, EMAIL GATEWAY & RAHKARAN ERP',
                'kpis'              => array(
                    array( 'label' => 'تعرفه پایه ماژول', 'value' => '۱۶٬۰۰۰٬۰۰۰ تومان' ),
                    array( 'label' => 'پروتکل ملی نامه', 'value' => 'ECE XML 1.0 / 1.1' ),
                    array( 'label' => 'نرم‌افزار مالی', 'value' => 'راهکاران + سپیدار' ),
                    array( 'label' => 'امنیت وب‌هوک', 'value' => 'HMAC-SHA256 + Anti-XXE' ),
                ),
                'editorial_quote'   => 'حذف ورود تکراری اسناد مالی و بازرگانی میان اتوماسیون اداری و راهکاران، خطای انسانی حسابداری را به صفر نزدیک می‌کند.',
                'editorial_story'   => 'این ماژول تمام پل‌های ارتباطی دبیرخانه با دنیای بیرون را فراهم می‌سازد: پروتکل ملی ECE XML 1.1 ضد XXE، دروازه ایمیل IMAP/SMTP دبیرخانه، اتصال اسکنر رومیزی TWAIN/WIA و وب‌هوک‌های رسمی همکاران سیستم.',
                'radial_benefits'   => array(
                    array( 'title' => 'اتصال دوطرفه راهکاران و سپیدار', 'icon' => 'server', 'color' => '#0F294A', 'bullets' => array( 'وب‌هوک HMAC-SHA256 برای ارسال تاییدیه‌های خرید، تخفیف و چک', 'کلید API اختصاصی و مستندات OpenAPI 3.1 آماده توسعه' ) ),
                    array( 'title' => 'تبادل ECE، اسکنر و دروازه ایمیل', 'icon' => 'doc', 'color' => '#F97316', 'bullets' => array( 'تولید و دریافت بسته‌های ECE XML استاندارد با محافظت XXE', 'ایمیل اختصاصی دبیرخانه (IMAP/SMTP) و رسید بارکدی مرسولات پستی' ) ),
                ),
                'schematic_title'   => 'ECE XML, EMAIL GATEWAY & RAHKARAN ERP CONNECTOR',
                'schematic_subtitle'=> 'معماری اتصال دبیرخانه به استاندارد ملی ECE و سیستم‌های مالی راهکاران/سپیدار',
                'schematic_caption' => 'تمام تبادلات XML و وب‌هوک‌های مالی با امضای HMAC و ممیزی کامل در سرور ذخیره می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'bpms_ece_pro', 'vault' ),
                'companion_addons'  => array( 'bpms_workflow_engine', 'pki_usb_token_pack', 'bulk_migration_suite' ),
                'faqs'              => self::build_addon_faqs( 'تبادل ملی ECE XML، دروازه ایمیل و اتصال ERP راهکاران/سپیدار', 'تمامی پله‌های پایه، اقتصادی، مهندسی و سازمانی', 'پریمیوم پلاس (Premium+) و بسته جامع bpms_ece_pro', '+۵۱۲ مگابایت رم برای صف تبادل ECE و وب‌هوک‌ها', 'ece_erp_connector' ),
            ),

            'addon:bulk_migration_suite' => array(
                'hero_eyebrow'      => 'ADD-ON MODULE 14 // زیرمجموعه ماژولار · درون‌ریزی جامع CSV/XLSX و آرشیو سیستم قبلی',
                'hero_headline'     => 'انتقال امن تمام کاربران، مخاطبین و آرشیو نامه‌های نرم‌افزار قدیمی به اپیک با اکسل',
                'hero_subheadline'  => 'با الگوهای نمونه آماده، ویزارد نگاشت کاربران قدیمی و بخش ایزوله «آرشیو مکاتبات سیستم قبلی» بدون گم‌شدن حتی یک سند مهاجرت کنید.',
                'en_tagline'        => 'MODULE 14 · BULK CSV/XLSX MIGRATION & LEGACY ARCHIVE',
                'kpis'              => array(
                    array( 'label' => 'تعرفه پایه ماژول', 'value' => '۱۲٬۰۰۰٬۰۰۰ تومان' ),
                    array( 'label' => 'موجودیت‌های اکسل', 'value' => '۵ موجودیت اصلی + نمونه' ),
                    array( 'label' => 'نگاشت پرسنل', 'value' => 'ویزارد هوشمند کاربران' ),
                    array( 'label' => 'امنیت سوابق قدیم', 'value' => 'آرشیو ایزوله و جستجوپذیر' ),
                ),
                'editorial_quote'   => 'بزرگ‌ترین نگرانی مدیران هنگام تعویض اتوماسیون قدیمی، از دست رفتن سوابق نامه‌های سال‌های گذشته است؛ ما آن آرشیو را زنده و جستجوپذیر نگه می‌داریم.',
                'editorial_story'   => 'بسته مهاجرت داده اپیک ابزار کاملی برای ورود گروهی اطلاعات سازمان از فایل‌های CSV/XLSX و انتقال آرشیو نامه‌های سیستم قبلی با نگاشت دقیق فرستنده/گیرنده‌های قدیمی در یک محیط ایزوله و قابل جستجو است.',
                'radial_benefits'   => array(
                    array( 'title' => 'ایمپورت CSV/XLSX با الگوهای آماده', 'icon' => 'chart', 'color' => '#0F294A', 'bullets' => array( 'تولید فایل‌های نمونه استاندارد اکسل و CSV با BOM فارسی', 'گزارش خطای سطر به سطر برای اصلاح سریع پیش از درج نهایی' ) ),
                    array( 'title' => 'آرشیو ایزوله مکاتبات سیستم قبلی', 'icon' => 'vault', 'color' => '#F97316', 'bullets' => array( 'جستجوی کامل فارسی و مشاهده پیوست‌های اتوماسیون قبلی', 'ویزارد نگاشت هوشمند نام کاربران قدیمی به پرسنل فعلی' ) ),
                ),
                'schematic_title'   => 'BULK CSV/XLSX MIGRATION & LEGACY LETTER ARCHIVE',
                'schematic_subtitle'=> 'معماری ورود گروهی داده‌های اکسل و بایگانی ایزوله مکاتبات سیستم قبلی',
                'schematic_caption' => 'داده‌های سیستم قبلی بدون تداخل با شماره اندیکاتور نامه‌های جدید، در مخزن ایزوله و قابل جستجو نگهداری می‌شوند.',
                'active_layers'     => array( 'clients', 'gateway', 'office_full', 'vault' ),
                'companion_addons'  => array( 'office_full', 'bpms_workflow_engine', 'ai_ocr_speech_pack' ),
                'faqs'              => self::build_addon_faqs( 'بسته درون‌ریزی جامع CSV/XLSX و آرشیو سیستم قبلی', 'تمامی پله‌های پایه، اقتصادی، مهندسی و سازمانی', 'پریمیوم پلاس (Premium+) و بسته جامع bpms_ece_pro', 'بدون نیاز به سخت‌افزار اضافه', 'bulk_migration_suite' ),
            ),
        );
    }

    /**
     * Generates 9 distinct, tailored, non-technical executive FAQs for each of the 5 Tiers.
     */
    private static function build_tier_faqs( $tier_label, $max_users, $hw_spec, $included_summary, $slug ) {
        $is_large = in_array( $slug, array( 'enterprise', 'premium_plus' ), true );
        return array(
            array(
                'cat' => 'مدیریتی',
                'q'   => sprintf( 'نسخه %s دقیقاً چه امکاناتی را به‌صورت آماده در اختیار سازمان ما می‌گذارد؟', $tier_label ),
                'a'   => sprintf( 'در نسخه %s پشتیبانی تا سقف %s کاربر فعال همراه با «%s» به‌صورت کامل روی سرور اختصاصی خود سازمان شما فعال است و تمام کاربران از طریق اپلیکیشن اندروید و مرورگر وب متصل می‌شوند.', $tier_label, $max_users, $included_summary ),
            ),
            array(
                'cat' => 'امنیتی',
                'q'   => 'آیا پیام‌ها، نامه‌ها و فایل‌های سازمان ما به سرور شرکت دیگری ارسال می‌شود؟',
                'a'   => 'خیر، به هیچ وجه. ۱۰۰٪ پایگاه داده، نامه‌های اداری، پیام‌ها و پیوست‌ها منحصراً روی سرور داخلی خود سازمان شما (ویندوز یا اوبونتو) ذخیره می‌شوند و هیچ داده کاربری از سازمان خارج نمی‌شود.',
            ),
            array(
                'cat' => 'امنیتی',
                'q'   => 'اگر اینترنت سازمان برای چند روز قطع شود، آیا سامانه از کار می‌افتد؟',
                'a'   => 'خیر. کل سامانه در شبکه داخلی (LAN/Intranet) بدون وابستگی به اینترنت کار می‌کند و مکانیزم لایسنس نیز حداقل ۱۰ روز مهلت آفلاین بدون وقفه دارد؛ همچنین برای شبکه‌های کاملاً ایزوله (Air-Gapped) امکان صدور فایل لایسنس آفلاین (.lic) فراهم است.',
            ),
            array(
                'cat' => 'نصب و استقرار',
                'q'   => sprintf( 'برای راه‌اندازی نسخه %s چه سروری لازم داریم و نصب چقدر زمان می‌برد؟', $tier_label ),
                'a'   => sprintf( 'سخت‌افزار پیشنهادی برای این نسخه «%s» با سیستم‌عامل Windows Server یا Ubuntu Server است. با نصاب خودکار ارائه‌شده، استقرار کامل سرور و اتصال اولین کاربران معمولاً در کمتر از یک روز کاری انجام می‌شود.', $hw_spec ),
            ),
            array(
                'cat' => 'نصب و استقرار',
                'q'   => 'بلافاصله پس از خرید آنلاین از سایت yektap.ir چه مواردی تحویل می‌گیریم؟',
                'a'   => 'بلافاصله پس از تسویه، کلید لایسنس تجاری امضاشده، توکن پیش‌نصب ۷۲ ساعته (قابل تمدید از پنل کاربری)، لینک دانلود بسته نصاب ویندوز/اوبونتو، فایل اپلیکیشن اندروید و راهنمای جامع فارسی در حساب کاربری و ایمیل شما قرار می‌گیرد.',
            ),
            array(
                'cat' => 'مالی و ارتقا',
                'q'   => sprintf( 'اگر در آینده تعداد پرسنل ما از %s نفر بیشتر شود یا ماژول جدید بخواهیم چه می‌شود؟', $max_users ),
                'a'   => 'هیچ نیازی به نصب مجدد یا مهاجرت اطلاعات نیست. هر زمان می‌توانید با پرداخت مابه‌التفاوت، پله خود را ارتقا دهید یا هر یک از ۵ ماژول افزایشی را جداگانه خریداری کرده و با وارد کردن یک کد توکن در پنل مدیریت، آن را در لحظه فعال کنید.',
            ),
            array(
                'cat' => 'نصب و استقرار',
                'q'   => 'اگر سخت‌افزار سرور ما خراب شود یا بخواهیم سرور را عوض کنیم، لایسنس ما می‌سوزد؟',
                'a'   => 'خیر. هر لایسنس به‌صورت استاندارد تا ۲ بار امکان انتقال کامل به سخت‌افزار جدید را دارد و در شرایط خاص یا ارتقای زیرساخت نیز تیم پشتیبانی می‌تواند سهمیه انتقال شما را مجدداً شارژ (ریست) نماید.',
            ),
            array(
                'cat' => 'مدیریتی',
                'q'   => 'در هنگام به‌روزرسانی به نسخه‌های جدید، آیا خطری برای پاک شدن اطلاعات یا نامه‌ها وجود دارد؟',
                'a'   => 'خیر. اسکریپت‌های ارتقا پیش از هر تغییری به‌صورت خودکار بکاپ کامل می‌گیرند و در صورت بروز هر خطا، دیتابیس را خودکار به حالت قبلی برمی‌گردانند (Auto-Rollback). در اپلیکیشن اندروید نیز تمام داده‌های محلی در آپدیت‌ها حفظ می‌شوند.',
            ),
            array(
                'cat' => 'مالی و ارتقا',
                'q'   => $is_large ? 'آیا امکان استقرار چندسروری و جلسه مشاوره معماری پیش از خرید وجود دارد؟' : 'آیا پیش از خرید می‌توانیم نسخه نمایشی (دمو) را ببینیم یا مشاوره بگیریم؟',
                'a'   => $is_large
                    ? 'بله، در این سطح امکان جداسازی سرور تماس/هوش مصنوعی و استقرار کلاستری فراهم است و پیش از خرید، جلسه مشاوره معماری و دمو اختصاصی با حضور تیم فنی برای سازمان شما برگزار می‌شود.'
                    : 'بله، از طریق دکمه درخواست دمو در همین صفحه یا تماس مستقیم واتساپ و تلفن، جلسه معرفی آنلاین ۱۵ دقیقه‌ای ویژه مدیران سازمان شما هماهنگ می‌شود.',
            ),
        );
    }

    /**
     * Generates 9 distinct, tailored executive FAQs for each of the 5 Add-on Modules.
     */
    private static function build_addon_faqs( $addon_label, $target_tiers, $already_in, $hw_note, $slug ) {
        $extra_q = array(
            'office_full'             => array(
                'q' => 'اگر الان روی پله پایه (Basic) هستیم، آیا برای استفاده از این ماژول باید دبیرخانه پایه را جدا بخریم؟',
                'a' => 'خیر! با فعال‌سازی ماژول اتوماسیون اداری جامع (Office Full)، تمام امکانات دبیرخانه پایه (شماره‌گذاری نامه، کارتابل و امضای دیجیتال) نیز به‌صورت خودکار و بدون هزینه اضافه باز می‌شود.',
            ),
            'ai_gateway'              => array(
                'q' => 'آیا هوش مصنوعی به چت‌های خصوصی و محرمانه مدیران دسترسی پیدا می‌کند؟',
                'a' => 'خیر، به هیچ وجه. چت‌های خصوصی رمزنگاری‌شده (E2EE) به‌صورت معماری ۱۰۰٪ از درگاه هوش مصنوعی ایزوله هستند و هر کاربر فقط از روی اسنادی که در چارت سازمانی به آن دسترسی دارد می‌تواند از AI سوال بپرسد.',
            ),
            'tracking_antispoof'      => array(
                'q' => 'اگر نیروی میدانی برنامه تغییر موقعیت (Fake GPS) نصب کند، آیا سامانه متوجه می‌شود؟',
                'a' => 'بله. موتور ضدتقلب ۶ لایه اپیک به‌صورت لحظه‌ای برنامه‌های Mock GPS، جهش سرعت غیرواقعی، گوشی روت‌شده، شبیه‌ساز و دستکاری ساعت را شناسایی کرده و با هشدار دقیق به مدیر گزارش می‌دهد.',
            ),
            'livekit_ptt'             => array(
                'q' => 'تفاوت بی‌سیم واکی‌تاکی (PTT) این ماژول با تماس تلفنی معمولی چیست؟',
                'a' => 'در حالت PTT نیازی به شماره‌گیری و منتظر ماندن برای پاسخ نیست؛ کاربر تنها با نگه‌داشتن دکمه، پیام صوتی زنده را هم‌زمان برای کل اعضای گروه عملیاتی یا حراست پخش می‌کند — بدون محدودیت برد جغرافیایی.',
            ),
            'enterprise_iam_siem_dlp' => array(
                'q' => 'اگر گوشی یکی از مدیران گم یا سرقت شود، چه اقدامی می‌توان انجام داد؟',
                'a' => 'مدیر سیستم می‌تواند از پنل مدیریت دستور پاکسازی از راه دور (Remote Wipe) را ارسال کند تا بلافاصله پس از اتصال دستگاه، تمامی پیام‌ها، نامه‌ها و نشست‌های کاربری از آن گوشی پاک و نشست مسدود شود.',
            ),
            'smartconnect_proxy'      => array(
                'q' => 'تفاوت پلن اکونومی ریدایرکت لحظه‌ای 307 (۴۰۰ هزار تومان) با پلن پرو پروکسی HTTPS (۹۵۰ هزار تومان) چیست؟',
                'a' => 'در پلن اکونومی (ریدایرکت 307) آدرس ثابت yektap.ir کاربر را در کسری از ثانیه مستقیماً به آی‌پی فعلی مودم شما هدایت می‌کند؛ بنابراین ترافیک ۱۰۰٪ نامحدود است و هنگام تغییر آی‌پی مودم، مکانیزم اتصال مجدد خودکار + کد نشست یک‌بارمصرف کاربر را بدون خروج به آی‌پی جدید می‌برد. در پلن پرو (پروکسی HTTPS) کل ترافیک با SSL معتبر yektap.ir و بدون هشدار مرورگر عبور کرده و آی‌پی سرور شما مخفی می‌ماند و امکان سوییچ بین هر دو حالت نیز فعال است.',
            ),
            'bpms_ece_pro'            => array(
                'q' => 'آیا OCR فارسی، نامه‌یار هوشمند و جستجوی معنایی آرشیو در نسخه ۵.۰ بدون اینترنت کار می‌کنند؟',
                'a' => 'بله، ۱۰۰٪! خط لوله OCR فارسی (Sharp + Tesseract fas_best + PDF)، نامه‌یار/خلاصه‌گر، جستجوی معنایی آرشیو (RAG) و BPMS کاملاً داخل خود سرور سازمان اجرا می‌شوند و هیچ نیازی به اینترنت دائمی یا پرداخت هزینه دلاری ندارند؛ اتصال به سرویس‌های بیرونی مانند AI Vision یا Whisper صرفاً به‌صورت اختیاری و مکمل است.',
            ),
            'multi_company_holding'   => array(
                'q' => 'آیا برای استفاده از قابلیت چندشرکتی روی پله سازمانی (Enterprise) یا پریمیوم پلاس باید هزینه جداگانه بپردازیم؟',
                'a' => 'خیر! در پله‌های سازمانی (Enterprise) و پریمیوم پلاس (Premium+) ماژول هلدینگ چندشرکتی و چنددبیرخانه‌ای کاملاً رایگان و از پیش فعال است. در پله‌های پایه، اقتصادی و مهندسی تا ۱ شرکت رایگان است و برای تعریف چند شرکت تابعه می‌توانید این ماژول را جداگانه اضافه کنید.',
            ),
            'sayad_cheque_pro'        => array(
                'q' => 'آیا ماژول «استعلام چک صیادی اپیک / Epic Sayad Cheque Pro» داده‌های مالی یا هویتی چک را به بیرون ارسال می‌کند؟',
                'a' => 'خیر؛ تمام تحلیل تصویر، QR (ZXing WASM) و آرشیو روی سرور اختصاصی سازمان انجام می‌شود. صرفاً برای حفظ پایداری اتوماسیون درگاه بانک مرکزی، وضعیت فنی تطبیق سلکتورهای HTML بدون هیچ‌گونه شناسه چک، مبلغ یا هویت مشتری (Zero-PII) ثبت و به مدیر کل گزارش می‌شود. این ماژول به‌صورت مستقل (خارج از ۵ پله) با تعرفه پایه ۴۰ میلیون تومان عرضه می‌گردد.',
            ),
            'bpms_workflow_engine'    => array(
                'q' => 'تفاوت این ماژول با بسته کامل «BPMS، OCR، PKI و راهکاران» (bpms_ece_pro) چیست؟',
                'a' => 'این ماژول زیرمجموعه متمرکز روی طراح فرآیند BPMN 2.0 و ۲۲ فرم فرمول‌دار متصل به نامه‌های رسمی است و قیمت اقتصادی‌تری دارد؛ با خرید بسته جامع bpms_ece_pro تمام ۵ زیرمجموعه هم‌زمان فعال می‌شوند.',
            ),
            'ai_ocr_speech_pack'      => array(
                'q' => 'آیا برای کار کردن خوانش صوتی فارسی (Piper) و تایپ صوتی (Vosk) نیاز به اتصال اینترنت داریم؟',
                'a' => 'خیر، ۱۰۰٪ موتورهای Tesseract OCR، Piper TTS (با انتخاب صداهای amir/gyro/ganji_adabi) و Vosk/whisper STT روی سرور داخلی خودتان اجرا می‌شوند و کاربران دیگر نیازی به دانلود فایل ۷۴۸ مگابایتی در مرورگر ندارند.',
            ),
            'pki_usb_token_pack'      => array(
                'q' => 'آیا کد QR نامه‌های صادره متن نامه را برای افراد بیرونی نمایش می‌دهد؟',
                'a' => 'خیر، به هیچ وجه. صفحه استعلام عمومی QR صرفاً اصالت شماره، تاریخ، عنوان مجاز و وضعیت اعتبار امضاکننده را تصدیق می‌کند و هرگز متن یا پیوست نامه را فاش نمی‌سازد.',
            ),
            'ece_erp_connector'       => array(
                'q' => 'آیا اتصال به همکاران سیستم (راهکاران و سپیدار) نیازمند باز کردن دیتابیس حسابداری به اینترنت است؟',
                'a' => 'خیر؛ تمام ارتباطات از طریق وب‌هوک امضاشده HMAC-SHA256 و در شبکه داخلی سازمان انجام می‌شود.',
            ),
            'bulk_migration_suite'    => array(
                'q' => 'آیا نامه‌های واردشده از سیستم قبلی با نامه‌نگاری جدید دبیرخانه تداخل شماره‌ای ایجاد می‌کنند؟',
                'a' => 'خیر؛ نامه‌های سیستم قدیمی در بخش ایزوله «آرشیو مکاتبات سیستم قبلی» ذخیره می‌شوند تا شماره‌گذاری اندیکاتور فعلی شما کاملاً دست‌نخورده باقی بماند.',
            ),
        );
        $special = isset( $extra_q[ $slug ] ) ? $extra_q[ $slug ] : $extra_q['office_full'];

        return array(
            array(
                'cat' => 'مدیریتی',
                'q'   => sprintf( 'ماژول «%s» روی کدام نسخه‌های سامانه اپیک قابل نصب و فعال‌سازی است؟', $addon_label ),
                'a'   => sprintf( 'این ماژول به‌صورت افزایشی روی %s قابل افزودن است. توجه داشته باشید که در پله‌های «%s» این ماژول از پیش و بدون نیاز به خرید جداگانه فعال است.', $target_tiers, $already_in ),
            ),
            array(
                'cat' => 'نصب و استقرار',
                'q'   => 'آیا برای اضافه کردن این ماژول نیاز به نصب مجدد سرور یا توقف کار پرسنل داریم؟',
                'a'   => 'خیر! کد این ماژول در هسته تجاری سرور شما از قبل آماده است. پس از خرید، یک توکن امضاشده (EPIC-MOD-V1) دریافت می‌کنید و با وارد کردن آن در پنل سوپرادمین، ماژول در همان لحظه بدون ری‌استارت یا قطعی باز می‌شود.',
            ),
            array(
                'cat' => 'امنیتی',
                'q'   => $special['q'],
                'a'   => $special['a'],
            ),
            array(
                'cat' => 'نصب و استقرار',
                'q'   => 'آیا فعال‌سازی این ماژول به منابع سخت‌افزاری اضافه روی سرور نیاز دارد؟',
                'a'   => sprintf( 'برآورد سربار سخت‌افزاری پیشنهادی برای عملکرد روان این ماژول عبارت است از: «%s». در صورت نیاز تیم فنی ما ظرفیت فعلی سرور شما را رایگان ارزیابی می‌کند.', $hw_note ),
            ),
            array(
                'cat' => 'مالی و ارتقا',
                'q'   => 'آیا می‌توانیم این ماژول را هم‌زمان با خرید پله اصلی یا چند ماه بعد اضافه کنیم؟',
                'a'   => 'بله، هر دو روش کاملاً پشتیبانی می‌شود. می‌توانید همین حالا آن را به سبد خرید اضافه کنید یا پس از راه‌اندازی اولیه سازمان، هر زمان که به این قابلیت نیاز داشتید آن را با توکن فعال نمایید.',
            ),
            array(
                'cat' => 'امنیتی',
                'q'   => 'اگر سرور ما کاملاً آفلاین و در شبکه بسته داخلی باشد، چگونه این ماژول فعال می‌شود؟',
                'a'   => 'توکن ماژول (EPIC-MOD-V1) دارای امضای دیجیتال Ed25519 است و بدون نیاز به اتصال اینترنت سرور، به‌صورت کاملاً آفلاین در پنل مدیریت سرور شما تایید و فعال می‌شود.',
            ),
            array(
                'cat' => 'مدیریتی',
                'q'   => 'آیا می‌توان دسترسی استفاده از این ماژول را فقط به چند واحد یا مدیر خاص محدود کرد؟',
                'a'   => 'بله، پس از فعال شدن ماژول در سرور، مدیر سیستم می‌تواند بر اساس نقش و جایگاه در چارت سازمانی تعیین کند کدام واحدها یا پرسنل به امکانات این ماژول دسترسی داشته باشند.',
            ),
            array(
                'cat' => 'مدیریتی',
                'q'   => 'آیا این ماژول روی اپلیکیشن موبایل اندروید و نسخه وب هم‌زمان کار می‌کند؟',
                'a'   => 'بله، تمامی قابلیت‌های مرتبط با کاربران در اپلیکیشن اندروید و کلاینت وب به‌طور خودکار پس از فعال‌سازی ماژول در سرور نمایش داده می‌شوند.',
            ),
            array(
                'cat' => 'مالی و ارتقا',
                'q'   => 'اگر بعدها سرور را تعویض کنیم، آیا این ماژول همراه لایسنس اصلی منتقل می‌شود؟',
                'a'   => 'بله، تمامی ماژول‌های افزایشی به لایسنس سازمانی شما متصل هستند و هنگام انتقال سخت‌افزار یا ارتقای پله، به‌طور کامل حفظ و منتقل می‌شوند.',
            ),
        );
    }

    /**
     * Default executive landing page data (CEO & Administrative Directors showcase — zero heavy jargon).
     */
    public static function get_executive_page_defaults() {
        return array(
            'slug'              => 'epic-managing-system',
            'page_title'        => 'معرفی سیستم جامع مدیریتی اپیک — اختصاصی مدیران و سازمان‌ها',
            'hero_eyebrow'      => 'SOVEREIGN ENTERPRISE PLATFORM // RELEASE v5.0.1',
            'hero_headline'     => 'کل سازمان در یک اتاق فرمان امن؛ اتوماسیون تراز اول + BPMS + OCR آفلاین روی سرور خودتان',
            'hero_subheadline'  => 'پیام‌رسان داخلی، دبیرخانه چندشرکتی، طراح فرآیند BPMS 2.0 با ۲۲ فرم استاندارد، OCR فارسی و نامه‌یار ۱۰۰٪ آفلاین روی سرور، امضای PKI/USB، اتصال همکاران سیستم (راهکاران و سپیدار)، نقشه رایگان ایران و SmartConnect بدون آی‌پی ثابت.',
            'editorial_quote'   => 'سازمان‌های پیشرو دیگر اسناد محرمانه و مکاتبات روزمره خود را در ابزارهای پراکنده و پیام‌رسان‌های عمومی رها نمی‌کنند؛ آن‌ها اتوماسیون تراز اول، BPMS و ارتباطات امن خود را یکجا روی سرور داخلی مستقر می‌سازند.',
            'editorial_story'   => 'سیستم جامع مدیریتی اپیک (نسخه ۵.۰.۰) هم‌تراز برترین اتوماسیون‌های سازمانی کشور و در عین حال جایگزین ۸ ابزار پراکنده است: پیام‌رسان اختصاصی، اتوماسیون اداری و هلدینگ چندشرکتی، BPMS 2.0 و ۲۲ فرم فرمول‌دار، OCR فارسی و RAG ۱۰۰٪ آفلاین روی سرور، امضای PKI/USB و تبادل ملی ECE، اتصال رسمی راهکاران/سپیدار، ردیابی میدانی با نقشه رایگان ایران، تماس PTT و SmartConnect بدون آی‌پی ثابت — در ۵ پله شفاف و ۸ ماژول افزایشی.',
            'kpis'              => array(
                array( 'label' => 'مالکیت داده‌ها و AI/OCR', 'value' => '۱۰۰٪ آفلاین روی سرور' ),
                array( 'label' => 'ظرفیت مقیاس‌پذیری', 'value' => '۱۰۰ تا ۱۰۰٬۰۰۰ نفر' ),
                array( 'label' => 'فرم‌ساز، BPMS و ERP', 'value' => '۲۲ فرم + راهکاران/سپیدار' ),
                array( 'label' => 'هزینه اشتراک دلاری', 'value' => 'صفر همیشگی' ),
            ),
            'roi_pillars'       => array(
                array( 'title' => 'اتوماسیون تراز اول، ۲۲ فرم و BPMS 2.0', 'icon' => 'bolt', 'color' => '#0F294A', 'bullets' => array( 'سمت سازمانی مستقل، تحویل سمت، کارتابل دستیار و ۵ سطح محرمانگی', '۲۲ فرم آماده ویرایش‌پذیر (درخواست کالا، تخفیف، سقف چک، فرجه بدهی پخش)', 'موتور BPMN 2.0 گرافیکی با شبیه‌ساز مسیر، هشدار SLA و اتصال راهکاران/سپیدار' ) ),
                array( 'title' => 'OCR فارسی، نامه‌یار و امضای PKI/USB آفلاین', 'icon' => 'shield', 'color' => '#F97316', 'bullets' => array( 'تبدیل اسکن/PDF به متن جستجوپذیر و جستجوی معنایی RAG ۱۰۰٪ داخل سرور بدون اینترنت', 'امضای چندنفره Ed25519 + توکن سخت‌افزاری USB (PKCS#11) + استعلام امن QR', 'تبادل ملی ECE XML، دروازه ایمیل، اسکنر TWAIN/WIA و بکاپ رمزنگاری‌شده AES-256-GCM' ) ),
                array( 'title' => 'هلدینگ چندشرکتی، نقشه رایگان و SmartConnect', 'icon' => 'gps', 'color' => '#0F294A', 'bullets' => array( 'چند شرکت و چند دبیرخانه ایزوله (رایگان در Enterprise و Premium+)', '۴ لایه نقشه رایگان بدون کلید API + فایل آفلاین ایران (.mbtiles) + ضدتقلب ۶ لایه', 'اتصال از بیرون روی مودم معمولی با SmartConnect (307 نامحدود یا پروکسی HTTPS)' ) ),
                array( 'title' => 'بازگشت سرمایه سریع (ROI) در کمتر از ۴ ماه', 'icon' => 'chart', 'color' => '#F97316', 'bullets' => array( 'جایگزین ۸ نرم‌افزار مجزا و حذف کامل اشتراک‌های ارزی ماهانه', 'شفافیت کامل در ۵ پله قیمتی تومانی و ۸ ماژول افزایشی بدون نصب مجدد', 'تضمین ارتقای بدون حذف داده (Auto-Rollback) و استقرار در ۱ تا ۴ روز کاری' ) ),
            ),
            'timeline'          => array(
                array( 'step' => 'روز ۰۱', 'title' => 'نیازسنجی هوشمند و انتخاب پله', 'desc' => 'تکمیل ویزارد نیازسنجی مدیران، بررسی ساختار هلدینگ، فرم‌ها و اتصال ERP راهکاران و انتخاب بهترین نسخه.' ),
                array( 'step' => 'روز ۰۲', 'title' => 'نصب یک‌کلیک روی سرور سازمان', 'desc' => 'اجرای نصاب خودکار روی ویندوز سرور یا اوبونتو، فعال‌سازی OCR آفلاین، SmartConnect و لایسنس Ed25519.' ),
                array( 'step' => 'روز ۰۳', 'title' => 'تنظیم چارت، سمت‌ها، ۲۲ فرم و RBAC', 'desc' => 'تعریف شرکت‌ها، سمت‌های مستقل، سیاست امضای PKI/USB، وب‌هوک راهکاران/سپیدار و نصب اپلیکیشن اندروید ۵.۰.' ),
                array( 'step' => 'روز ۰۴', 'title' => 'بهره‌برداری رسمی، بکاپ رمزنگاری و آموزش', 'desc' => 'تحویل راهنماهای فارسی، تست سلامت‌سنجی، فعال‌سازی بکاپ رمزنگاری‌شده AES-256-GCM و شروع بهره‌برداری.' ),
            ),
        );
    }

    /**
     * Dual-Layer Executive ROI, Competitor Comparison, Real-World Use Cases & Technical IT Checklist (v5.0.0).
     * Rendered on WooCommerce product pages (all 5 Tiers + 8 Add-ons) and Executive Showcase page.
     */
    public static function get_dual_layer_executive_data( $kind = 'executive', $slug = '' ) {
        $roi_by_slug = array(
            'basic'                   => array(
                array( 'metric' => '۲۹ میلیون تومان', 'label' => 'سرمایه‌گذاری یک‌باره سال اول', 'note' => 'معادل کمتر از ۲۴ هزار تومان به ازای هر نفر در ماه برای ۱۰۰ کاربر' ),
                array( 'metric' => '۱۰۰٪ حذف ریسک نشت', 'label' => 'پایان استفاده از تلگرام/واتساپ', 'note' => 'کل تاریخچه چت و فایل‌های شرکت پس از خروج کارمند در سرور شما می‌ماند' ),
                array( 'metric' => 'کمتر از ۱ روز', 'label' => 'زمان استقرار کامل', 'note' => 'اجرا روی یک سرور اقتصادی ۴ هسته‌ای بدون نیاز به تیم DevOps' ),
            ),
            'economic'                => array(
                array( 'metric' => '۵۹ میلیون تومان', 'label' => 'پیام‌رسان + دبیرخانه تا ۳۰۰ نفر', 'note' => 'جایگزین هم‌زمان پیام‌رسان داخلی و دبیرخانه کاغذی با بازگشت سرمایه زیر ۳ ماه' ),
                array( 'metric' => 'تا ۶۰٪ سریع‌تر', 'label' => 'چرخه امضا و ارجاع نامه', 'note' => 'امضای دیجیتال از روی موبایل مدیرعامل حتی در سفر و جلسات بیرون شرکت' ),
                array( 'metric' => '۰ تومان هزینه ارزی', 'label' => 'استقلال کامل از تحریم و دلار', 'note' => 'کارکرد ۱۰۰٪ روی شبکه داخلی LAN در زمان قطعی اینترنت' ),
            ),
            'engineering'             => array(
                array( 'metric' => '۱۱۵ میلیون تومان', 'label' => 'اتوماسیون جامع + کانبان + DMS تا ۱٬۰۰۰ نفر', 'note' => 'حذف هزینه خرید سه نرم‌افزار جداگانه (اتوماسیون + پروژه + بایگانی)' ),
                array( 'metric' => 'سمت مستقل + دستیار', 'label' => 'معماری سازمانی نسل ۵.۰', 'note' => 'تحویل کامل آرشیو سمت، کارتابل دستیار بدون حق امضا و ماتریس ۱۶ ماژولی RBAC' ),
                array( 'metric' => 'بازگشت زیر ۴ ماه', 'label' => 'کاهش خطای پروژه و تاخیر اداری', 'note' => 'یکپارچگی مستقیم گفتگوها، نامه‌ها، فرم‌ها و بردهای پروژه کانبان' ),
            ),
            'enterprise'              => array(
                array( 'metric' => '۲۴۵ میلیون تومان', 'label' => 'شامل هلدینگ چندشرکتی رایگان + ۳۵٪ صرفه‌جویی', 'note' => 'شامل هم‌زمان اتوماسیون جامع + هلدینگ چندشرکتی + AI + ردیابی GPS نقشه رایگان + PTT' ),
                array( 'metric' => '۰ تومان هزینه نقشه', 'label' => '۴ لایه رایگان + نقشه آفلاین ایران', 'note' => 'حذف کامل هزینه ماهانه Google Maps/Mapbox و ردیاب‌های سخت‌افزاری ناوگان' ),
                array( 'metric' => 'تا ۵٬۰۰۰ کاربر', 'label' => 'کنترل کامل دفتر مرکزی، شعب و میدانی', 'note' => 'چند دبیرخانه ایزوله، هیت‌مپ، ضدتقلب ۶ لایه و خلاصه‌ساز هوشمند نامه‌ها' ),
            ),
            'premium_plus'            => array(
                array( 'metric' => 'تا ۱۰۰٬۰۰۰ نفر', 'label' => 'همه ۸ ماژول فعال · کلاستر ملی', 'note' => 'شامل ۱۰۰٪ ماژول‌ها از جمله BPMS 2.0، OCR آفلاین، راهکاران ERP، هلدینگ و AD/SIEM/DLP' ),
                array( 'metric' => 'PKI/USB + DLP + IP', 'label' => 'انطباق کامل با الزامات حراست', 'note' => 'توکن سخت‌افزاری USB، محدودیت IP/ساعت کاری، بکاپ AES-256-GCM و پاکسازی از راه دور' ),
                array( 'metric' => 'Air-Gapped Ready', 'label' => 'اجرای کاملاً ایزوله بدون اینترنت', 'note' => 'لایسنس آفلاین Ed25519 + OCR/RAG آفلاین + نقشه آفلاین ایران' ),
            ),
            'smartconnect_proxy'      => array(
                array( 'metric' => '۴۰۰ هزار تومان/ماه', 'label' => 'پلن اکونومی ریدایرکت 307 (نامحدود)', 'note' => 'یا ۱ میلیون سه‌ماهه / ۳٫۶ میلیون سالانه — ترافیک ۱۰۰٪ نامحدود + اتصال مجدد خودکار' ),
                array( 'metric' => '۹۵۰ هزار تومان/ماه', 'label' => 'پلن پرو پروکسی HTTPS بدون هشدار SSL', 'note' => 'سالانه استاندارد ۱۰م | ۳ماهه ۳٫۵م | ۶ماهه ۶م | سالانه پرترافیک ۱۶م | سازمانی ۸م/ماه' ),
                array( 'metric' => '۷ روز تست رایگان', 'label' => 'شروع بدون ریسک روی اینترنت مودم', 'note' => 'حذف دردسر خرید آی‌پی استاتیک مخابرات، تنظیم DNS و تمدید گواهی SSL' ),
            ),
            'bpms_ece_pro'            => array(
                array( 'metric' => '۲۲ فرم + BPMS 2.0', 'label' => 'آماده اجرا برای پخش، بازرگانی و صنعت', 'note' => 'از درخواست کالا و تخفیف فروش تا افزایش سقف چک و فرجه بدهی با کنترل کدملی/شبا' ),
                array( 'metric' => '۱۰۰٪ آفلاین داخلی', 'label' => 'OCR فارسی، نامه‌یار و RAG بدون اینترنت', 'note' => 'صفر هزینه توکن خارجی؛ پردازش اسکن، PDF و جستجوی معنایی روی سرور خود شما' ),
                array( 'metric' => 'راهکاران + PKI/USB', 'label' => 'اتصال دوطرفه ERP و امضای معتبر', 'note' => 'وب‌هوک HMAC همکاران سیستم (راهکاران/سپیدار)، ECE XML، اسکنر و استعلام امن QR' ),
            ),
            'multi_company_holding'   => array(
                array( 'metric' => 'رایگان در Enterprise+', 'label' => 'مدیریت نامحدود شرکت و دبیرخانه', 'note' => 'در پله‌های Enterprise و Premium+ رایگان و روی پله‌های پایین‌تر با توکن آنی فعال می‌شود' ),
                array( 'metric' => 'سوییچر چندسمتی', 'label' => 'جابه‌جایی ۱ کلیکی مدیران بین شرکت‌ها', 'note' => 'هر شرکت با سربرگ، مهر، اندیکاتور و آرشیو کاملاً ایزوله روی یک سرور مرکزی' ),
                array( 'metric' => 'صرفه‌جویی ۶۵٪ سرور', 'label' => 'حذف هزینه سرور و لایسنس جداگانه', 'note' => 'مدیریت کل گروه شرکت‌ها روی یک زیرساخت یکپارچه با بکاپ رمزنگاری‌شده' ),
            ),
            'sayad_cheque_pro'        => array(
                array( 'metric' => '۴۰ میلیون تومان پایه', 'label' => 'ماژول تجاری کاملاً مستقل (خارج از ۵ پله)', 'note' => 'قابل افزودن روی هر ۵ پله فروش و قابل ویرایش دستی قیمت و تخفیف در ووکامرس' ),
                array( 'metric' => '۱۹۶۸۹ · ۲۴۰۹۰ · ۲۲۰۳۶', 'label' => 'استعلام مستقیم بانک مرکزی و تطبیق پیچک', 'note' => 'تحلیل آفلاین QR + ۵ ناحیه ROI تصویر چک، تشخیص مغایرت و قفل دائمی داده بانکی' ),
                array( 'metric' => 'منوی مستقل وب و اندروید', 'label' => 'مختص خزانه‌داری و واحد مالی با RBAC دقیق', 'note' => 'پروفایل مادر ← صادرکنندگان ← دفترچه مشتریان نامحدود + رسید رسمی PDF/تصویر/متن' ),
            ),
            'bpms_workflow_engine'    => array(
                array( 'metric' => '۲۲ میلیون تومان', 'label' => 'فقط موتور BPMS 2.0 و ۲۲ فرم رسمی', 'note' => 'صرفه‌جویی بالا برای سازمان‌هایی که فقط گردش کار و فرم فرمول‌دار می‌خواهند' ),
                array( 'metric' => 'تولید نامه رسمی خودکار', 'label' => 'پاراف، تایید، رد و نیاز به اصلاح کامل', 'note' => 'هر فرم ثبت‌شده به‌صورت خودکار وارد کارتابل و سوابق دبیرخانه می‌شود' ),
                array( 'metric' => 'هم‌تراز با bpms_ece_pro', 'label' => 'بدون پرداخت مجدد و بدون تداخل', 'note' => 'دارندگان پکیج کامل bpms_ece_pro یا Premium+ این ماژول را از پیش فعال دارند' ),
            ),
            'ai_ocr_speech_pack'      => array(
                array( 'metric' => '۱۸ میلیون تومان', 'label' => 'OCR PDF + خوانش و تایپ صوتی ۱۰۰٪ آفلاین', 'note' => 'اجرای کامل روی سرور بدون نیاز به دانلود ۷۴۸ مگابایت در مرورگر پرسنل' ),
                array( 'metric' => 'چند گوینده فارسی', 'label' => 'Piper (amir / gyro / ganji_adabi)', 'note' => 'همراه با موتور تبدیل گفتار به متن Vosk و whisper.cpp در اختیار کاربران' ),
                array( 'metric' => 'تبدیل اسکن به نامه', 'label' => 'استخراج خودکار PDF و عکس‌های دبیرخانه', 'note' => 'ارسال مستقیم متن استخراج‌شده به پیش‌نویس نامه جدید بدون تایپ دستی' ),
            ),
            'pki_usb_token_pack'      => array(
                array( 'metric' => '۱۴ میلیون تومان', 'label' => 'امضای چندنفره + توکن USB (PKCS#11)', 'note' => 'سیاست ۴ سطحی ادمین در سطح هر شرکت و سمت برای اعتبارسنجی قانونی' ),
                array( 'metric' => 'QR بدون افشای متن', 'label' => 'تصدیق عمومی اصالت نامه', 'note' => 'نمایش تاییدیه رسمی شماره و امضاکننده بدون نشت حتی یک خط از متن نامه' ),
                array( 'metric' => 'واترمارک ۵ سطحی', 'label' => 'ردیابی چاپ و کپی اسناد حساس', 'note' => 'کنترل کامل اسناد محرمانه در واحدهای حقوقی و حراست' ),
            ),
            'ece_erp_connector'       => array(
                array( 'metric' => '۱۶ میلیون تومان', 'label' => 'تبادل ملی ECE + راهکاران/سپیدار', 'note' => 'وب‌هوک HMAC-SHA256، پروتکل ECE XML 1.1، اسکنر TWAIN/WIA و ایمیل' ),
                array( 'metric' => 'صفر ورود تکراری', 'label' => 'همگام‌سازی خودکار فرم‌های مالی و پخش', 'note' => 'انتقال امن تاییدیه‌های تخفیف، سقف چک و درخواست کالا به نرم‌افزار مالی' ),
                array( 'metric' => 'رسید بارکدی فیزیکی', 'label' => 'ردیابی مرسولات و پاکت‌های پستی', 'note' => 'یکپارچه‌سازی کامل دبیرخانه کاغذی با آرشیو دیجیتال' ),
            ),
            'bulk_migration_suite'    => array(
                array( 'metric' => '۱۲ میلیون تومان', 'label' => 'مهاجرت اکسل ۵ موجودیت + آرشیو قدیمی', 'note' => 'حفظ ۱۰۰٪ سوابق نامه‌نگاری سیستم قبلی بدون تغییر شماره‌گذاری فعلی' ),
                array( 'metric' => 'فایل نمونه آماده', 'label' => 'خروجی CSV (UTF-8 BOM) و XLSX', 'note' => 'کاهش ۹۰٪ زمان ورود اطلاعات اولیه سازمان، پرسنل و چارت' ),
                array( 'metric' => 'ویزارد نگاشت کاربران', 'label' => 'اتصال اسناد قدیمی به کارمندان فعلی', 'note' => 'جستجوی یکپارچه در کل آرشیو مهاجرت‌یافته' ),
            ),
        );

        $default_roi = array(
            array( 'metric' => 'فعال‌سازی آنی', 'label' => 'بدون نصب مجدد یا توقف سرور', 'note' => 'فقط با وارد کردن توکن امضاشده EPIC-MOD-V1 در پنل سوپرادمین' ),
            array( 'metric' => '۱۰۰٪ روی سرور خودتان', 'label' => 'مالکیت مطلق داده و اسناد', 'note' => 'بدون اشتراک دلاری و بدون خروج اطلاعات از شبکه سازمان' ),
            array( 'metric' => 'هماهنگ با نسخه ۵.۰.۰', 'label' => 'یکپارچه در وب، ادمین و اندروید', 'note' => 'به‌همراه ۱ سال به‌روزرسانی هماهنگ و پشتیبانی استقرار' ),
        );

        $comparison_rows = array(
            array(
                'criteria' => 'مالکیت داده، OCR فارسی و AI/RAG ۱۰۰٪ آفلاین روی سرور',
                'epic'     => '۱۰۰٪ داخلی (بدون اینترنت و هزینه دلاری)',
                'public'   => 'سرورهای عمومی خارجی (خطر نشت)',
                'cloud'    => 'ابری دلاری و ارسال اسناد به خارج',
                'legacy'   => 'نیازمند ماژول‌های گران و جداگانه',
            ),
            array(
                'criteria' => 'BPMS 2.0 گرافیکی + ۲۲ فرم فرمول‌دار + اتصال راهکاران/سپیدار',
                'epic'     => 'یکپارچه با ۲۲ فرم آماده و وب‌هوک HMAC راهکاران',
                'public'   => 'ندارد',
                'cloud'    => 'بدون سازگاری با راهکاران و کدملی/شبا ایران',
                'legacy'   => 'پروژه‌های سفارشی‌سازی چندصدمیلیونی',
            ),
            array(
                'criteria' => 'هلدینگ چندشرکتی، سمت مستقل، امضای PKI/USB و تبادل ECE',
                'epic'     => 'کامل (رایگان در Enterprise+) + QR بدون افشای متن',
                'public'   => 'ندارد',
                'cloud'    => 'بدون پشتیبانی از ECE و توکن USB ایران',
                'legacy'   => 'پیچیده و وابسته به مرورگرهای قدیمی ویندوز',
            ),
            array(
                'criteria' => 'یکپارچگی پیام‌رسان + اتوماسیون + کانبان + DMS + تایپ صوتی',
                'epic'     => 'یکپارچه در وب، پنل ادمین و اندروید ۵.۰',
                'public'   => 'فقط چت پراکنده (بدون دبیرخانه)',
                'cloud'    => 'نیازمند ۴ تا ۶ اشتراک جداگانه',
                'legacy'   => 'فقط نامه‌نگاری (بدون چت/کانبان/موبایل مدرن)',
            ),
            array(
                'criteria' => 'ردیابی میدانی GPS + نقشه رایگان ایران (MBTiles)',
                'epic'     => '۴ لایه رایگان + آفلاین ایران + ضدتقلب ۶ لایه',
                'public'   => 'ندارد (موقعیت قابل جعل)',
                'cloud'    => 'ندارد یا هزینه دلاری Mapbox',
                'legacy'   => 'ندارد',
            ),
            array(
                'criteria' => 'اتصال از بیرون بدون آی‌پی ثابت (SmartConnect) + امنیت IP/ساعت',
                'epic'     => 'ریدایرکت 307 نامحدود + پروکسی HTTPS + بکاپ AES-256',
                'public'   => 'وابسته به فیلترشکن و اینترنت آزاد',
                'cloud'    => 'وابسته به اینترنت بین‌الملل',
                'legacy'   => 'نیازمند آی‌پی استاتیک و VPN پیچیده',
            ),
        );

        $use_cases = array(
            array(
                'badge'  => 'مطالعه موردی واقعی · هلدینگ و پخش',
                'title'  => 'هلدینگ‌ها و شرکت‌های پخش سراسری (الگوی شرکت رایحه گستر بی‌نظیر شرق)',
                'result' => 'چند دبیرخانه ایزوله، فرم‌های تخصصی فرجه بدهی پخش، افزایش سقف چک و تخفیف فروش متصل به راهکاران، پایش ویزیتورها روی نقشه رایگان ایران و اتصال بدون آی‌پی ثابت با SmartConnect.',
            ),
            array(
                'badge'  => 'کارخانه‌ها و مجتمع‌های صنعتی',
                'title'  => 'مدیریت خطوط تولید، انبار، درخواست کالا و حراست',
                'result' => 'فرم چندردیفه درخواست کالا از انبار با گردش کار BPMS، ارتباط فوری بی‌سیم PTT، اسکنر رومیزی با OCR فارسی آفلاین و کارکرد ۱۰۰٪ پایدار در شبکه داخلی کارخانه بدون اینترنت.',
            ),
            array(
                'badge'  => 'شرکت‌های مهندسی، پیمانکاری و مشاور',
                'title'  => 'هماهنگی کارگاه‌های متعدد، امضای PKI/USB و بایگانی اسناد',
                'result' => 'امضای چندنفره قراردادها با توکن سخت‌افزاری USB و تایید QR، تحویل آرشیو سمت هنگام تغییر مدیر پروژه، بردهای کانبان و بایگانی جستجوپذیر (DMS) با OCR خودکار PDF.',
            ),
            array(
                'badge'  => 'دفاتر مرکزی، کلینیک‌ها و سازمان‌های خدماتی',
                'title'  => 'جایگزینی کامل تلگرام و کاغذبازی اداری در کمتر از ۴ روز',
                'result' => 'حفظ مالکیت ۱۰۰٪ مکاتبات، کارتابل دستیار برای مدیرعامل با تفکیک نامه‌های محرمانه، تایپ و خوانش صوتی فارسی در موبایل و کاهش چشمگیر هزینه‌های جاری اداری.',
            ),
        );

        $it_checklist = array(
            'سیستم‌عامل سرور: پشتیبانی رسمی از Windows Server (2019/2022) و Ubuntu Server LTS (22.04/24.04) با نصاب و اسکریپت ارتقای خودکار Clean-Mirror و Auto-Rollback.',
            'موتور پایگاه داده و ارتقای بدون حذف داده: PostgreSQL 16 اختصاصی (تنظیم خودکار RAM-Aware) با مسیر ارتقای ایمن و آماده به PostgreSQL 17 و 18+، بکاپ زمان‌بندی‌شده SHA-256 و رمزنگاری اختیاری AES-256-GCM.',
            'شفافیت ظرفیت (کاربران ثبت‌نامی در برابر آنلاین هم‌زمان): تک‌سرور استاندارد تا ۱٬۵۰۰ کاربر آنلاین هم‌زمان؛ برای سازمان‌های ۳٬۰۰۰ تا ۵٬۰۰۰+ کاربر آنلاین هم‌زمان معماری PgBouncer (DB_POOLER_MODE=pgbouncer) + کلاستر Node + Redis + PostgreSQL 16/17+ اختصاصی (حداقل ۳۲ هسته و ۶۴ تا ۱۲۸ GB RAM) توصیه و پشتیبانی می‌شود.',
            'خط لوله آفلاین نسخه ۵.۰: پیش‌پردازش Sharp + Tesseract 5 (fas_best) + استخراج PDF، نامه‌یار و جستجوی معنایی BM25 RAG کاملاً داخل سرور؛ اتصال بیرونی AI Vision/Whisper صرفاً اختیاری.',
            'امنیت، PKI و دسترسی: امضای Ed25519 داخلی + پل توکن USB (PKCS#11) با سیاست ۴ سطحی، ۵ سطح محرمانگی، محدودیت ورود بر اساس IP/CIDR و ساعت کاری تهران، ماتریس RBAC ۱۶ ماژولی و مسیریابی امن #/ با مخفی‌ماندن چت E2EE.',
            'یکپارچگی سازمانی: BPMS 2.0 گرافیکی، ۲۲ فرم ویرایش‌پذیر با فرمول بدون eval، ECE XML 1.0/1.1 ضد XXE، ایمیل IMAP/SMTP، اسکنر TWAIN/WIA و وب‌هوک HMAC-SHA256 سازگار با همکاران سیستم (راهکاران و سپیدار).',
            'نقشه و اتصال بیرون: ۴ لایه نقشه رایگان + فایل آفلاین ایران (.mbtiles) + دروازه اتصال سه‌لایه و ضدکش Epic SmartConnect (ریدایرکت 307 نامحدود و پروکسی HTTPS) + لایسنس Ed25519 با ۱۰ روز مهلت آفلاین.',
        );

        return array(
            'roi_cards'       => isset( $roi_by_slug[ $slug ] ) ? $roi_by_slug[ $slug ] : $default_roi,
            'comparison_rows' => $comparison_rows,
            'use_cases'       => $use_cases,
            'it_checklist'    => $it_checklist,
        );
    }
}

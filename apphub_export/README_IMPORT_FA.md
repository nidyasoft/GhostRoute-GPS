# راهنمای ایمپورت و راستی‌آزمایی بسته Epic Ghost GPS در EMSLM AppHub

این پوشه (`apphub_export/`) شامل فایل‌های استاندارد آماده ایمپورت برای افزونه وردپرسی **Epic Managing System License Manager (AppHub v5.3.2)** است.

> **مهم (تطابق کامل با نسخه کافه‌بازار):**  
> شناسه پکیج (`applicationId` / `package_name`) در تمام فایل‌ها دقیقاً مطابق نسخه کافه‌بازار حفظ شده است:
> - **`package_name` / `applicationId`:** `epicghostgps.yektap.ir`
> - **فضای نام کاتلین (`namespace`):** `ir.yektap.epicghostgps`
> - شناسه قدیمی `ir.yektap.ghostroute` از تنظیمات خروجی حذف و اصلاح شده است.

## محتویات این پوشه
- `apphub-product-package.json`: بسته یکپارچه `apphub-product-package/v1` شامل مشخصات اپ، ۴ پلن استاندارد (۱۹۰ / ۴۹۰ / ۱٬۲۹۰ / ۲٬۹۰۰ هزار تومان)، کلیدهای عمومی Ed25519 و RSA و تنظیمات امنیتی HWM.
- `elm-manifest.json`: فایل مانیفست سازگار با «تحلیلگر هوشمند مانیفست» در پنل AppHub.
- `env.direct_website` و `env.cafe_bazaar`: فایل‌های `.env` آماده برای هر کانال توزیع.
- `AppHubGeneratedConfig.kt`: کلاس مرجع کاتلین مطابق خروجی پنل AppHub.

## مراحل ایمپورت در وردپرس (yektap.ir)
1. وارد پیشخوان وردپرس ← **Epic License Manager** ← **AppHub** شوید.
2. در بخش **استودیوی بسته JSON یکپارچه (`apphub_app`)**، فایل `apphub-product-package.json` را بارگذاری کرده و روی **ایمپورت JSON و ساخت/بروزرسانی محصول متغیر AppHub** کلیک کنید.
3. پس از ایمپورت، در فرم ویرایش دستی اپلیکیشن بررسی کنید که:
   - `Package Name` دقیقاً **`epicghostgps.yektap.ir`** باشد.
   - `اسلاگ اپ` برابر **`epic-ghost-gps`** باشد.
   - `آدرس API` برابر **`https://yektap.ir`** باشد.
   - `پیشوند توکن` برابر **`ELM-V1`** باشد.
   - `تحمل HWM (ثانیه)` برابر **`120`** باشد.
4. در صورت استفاده از تحلیلگر مانیفست نیز می‌توانید `elm-manifest.json` یا محتوای `env.direct_website` را وارد کنید.

## بررسی سلامت اندپوینت‌ها
پس از ذخیره، این دو آدرس را در مرورگر یا Postman باز کنید و مطمئن شوید پاسخ JSON معتبر دریافت می‌شود:
1. مسیر اصلی REST:  
   `https://yektap.ir/wp-json/elm-app/v1/health`
2. مسیر جایگزین بایپس AIOS / فایروال:  
   `https://yektap.ir/?elm_app_api=health`

## آدرس تمدید و مدیریت اشتراک در گوشی کاربر
در نسخه **`DIRECT_WEBSITE`** اپلیکیشن، دکمه تمدید و مدیریت لایسنس مستقیماً کاربر را به این صفحه هدایت می‌کند:  
`https://yektap.ir/my-account/epic-app-licenses/`

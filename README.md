# shahkochaki.ir

سایت شخصی (PHP + Apache) با پنل مدیریت و چهار زبان (EN پیش‌فرض، FA، AR، TR).

## راه‌اندازی روی سرور

```bash
cp .env.example .env        # مقادیر را پر کنید (دیتابیس، SMTP، ریکپچا، رمز ادمین)
docker compose up -d --build
```

سایت روی `127.0.0.1:${WEB_PORT}` بالا می‌آید؛ nginx/caddy باید به آن پروکسی کند و `X-Forwarded-Proto`/`X-Forwarded-For` را بفرستد.
ریدایرکت HTTP→HTTPS را در همان پروکسی انجام دهید.

### رمز پنل
```bash
docker compose run --rm web php -r 'echo password_hash("رمز-شما", PASSWORD_DEFAULT), PHP_EOL;'
```
خروجی را در `.env` به‌صورت `ADMIN_PASSWORD_HASH='...'` (حتماً داخل تک‌کوتیشن) بگذارید و `ADMIN_USER` را تنظیم کنید.

## پنل مدیریت
`/admin/` — ویرایش همه‌ی بخش‌های سایت (چهار زبانه)، آپلود تصویر (به WebP تبدیل می‌شود) و مدیریت لایسنس‌ها.
محتوا در `content.json` روی volume `site_data` ذخیره می‌شود (نسخه‌ی قبلی در `content.bak.json`) و تصاویر در volume `site_uploads`.
تا چیزی ذخیره نشود، محتوای پیش‌فرض `app/defaults/content.json` نمایش داده می‌شود.

## آدرس‌ها
`/` (EN) · `/fa/` · `/ar/` · `/tr/` · `/privacy` · `/sitemap.xml` · `/llms.txt` · `/llms-full.txt` (از روی محتوای پنل ساخته می‌شوند)

## پشتیبان‌گیری
```bash
docker run --rm -v shahkochaki_site_data:/d -v shahkochaki_site_uploads:/u -v "$PWD":/b alpine tar czf /b/site-backup.tgz /d /u
docker compose exec db sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' > licenses.sql
```
(نام volumeها به نام پوشه‌ی پروژه وابسته است؛ با `docker volume ls` بررسی کنید.)

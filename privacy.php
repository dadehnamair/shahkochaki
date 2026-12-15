<?php
declare(strict_types=1);
require __DIR__ . '/app/lib/bootstrap.php';

$c = load_content();
$def = in_array($c['settings']['default_lang'] ?? 'en', LANGS, true) ? $c['settings']['default_lang'] : 'en';
$lang = $_GET['lang'] ?? $def;
if (!in_array($lang, LANGS, true)) {
    $lang = $def;
}
$rtl = in_array($lang, RTL_LANGS, true);
$base = rtrim($c['settings']['site_url'] ?? 'https://shahkochaki.ir', '/');
$home = $lang === $def ? '/' : '/' . $lang . '/';
$email = 'info@shahkochaki.ir';

$T = [
 'en' => ['Privacy Policy', [
   ['Contact form', 'When you send a message, your name, email, subject and message are emailed to the site owner and used only to reply to you. They are not sold or shared with third parties.'],
   ['reCAPTCHA', 'The contact form is protected by Google reCAPTCHA, which is loaded only when you use the form. Google’s privacy policy and terms apply to it.'],
   ['Chat widget', 'The chat widget on this site is provided by IRNoti. Messages you type into it are processed by that service.'],
   ['Server logs', 'Like any website, the server records technical data such as IP address, browser and requested pages for security and troubleshooting.'],
   ['Contact', "Questions about your data: $email"],
 ]],
 'fa' => ['حریم خصوصی', [
   ['فرم تماس', 'هنگام ارسال پیام، نام، ایمیل، موضوع و متن پیام شما برای مدیر سایت ایمیل می‌شود و فقط برای پاسخ‌گویی به شما استفاده می‌شود. این اطلاعات فروخته یا با اشخاص ثالث به اشتراک گذاشته نمی‌شود.'],
   ['reCAPTCHA', 'فرم تماس با Google reCAPTCHA محافظت می‌شود که فقط هنگام استفاده از فرم بارگذاری می‌شود. سیاست حریم خصوصی و شرایط گوگل بر آن حاکم است.'],
   ['ویجت گفتگو', 'ویجت گفتگوی این سایت توسط IRNoti ارائه می‌شود و پیام‌هایی که در آن می‌نویسید توسط همان سرویس پردازش می‌شود.'],
   ['لاگ سرور', 'مانند هر وب‌سایتی، سرور داده‌های فنی مانند آدرس IP، مرورگر و صفحات درخواستی را برای امنیت و عیب‌یابی ثبت می‌کند.'],
   ['تماس', "پرسش درباره‌ی داده‌های شما: $email"],
 ]],
 'ar' => ['سياسة الخصوصية', [
   ['نموذج الاتصال', 'عند إرسال رسالة، يُرسل اسمك وبريدك الإلكتروني والموضوع والرسالة بالبريد إلى مالك الموقع، ولا تُستخدم إلا للرد عليك. لا تُباع ولا تُشارك مع أطراف ثالثة.'],
   ['reCAPTCHA', 'نموذج الاتصال محمي بـ Google reCAPTCHA الذي لا يُحمَّل إلا عند استخدام النموذج. تنطبق عليه سياسة خصوصية Google وشروطها.'],
   ['أداة الدردشة', 'أداة الدردشة في هذا الموقع مقدَّمة من IRNoti، وتُعالَج الرسائل التي تكتبها فيها بواسطة تلك الخدمة.'],
   ['سجلات الخادم', 'كأي موقع، يسجّل الخادم بيانات تقنية مثل عنوان IP والمتصفح والصفحات المطلوبة لأغراض الأمان واستكشاف الأخطاء.'],
   ['التواصل', "للاستفسار عن بياناتك: $email"],
 ]],
 'tr' => ['Gizlilik Politikası', [
   ['İletişim formu', 'Mesaj gönderdiğinizde adınız, e-postanız, konu ve mesajınız site sahibine e-posta ile iletilir ve yalnızca size yanıt vermek için kullanılır. Satılmaz ve üçüncü taraflarla paylaşılmaz.'],
   ['reCAPTCHA', 'İletişim formu, yalnızca formu kullandığınızda yüklenen Google reCAPTCHA ile korunur. Google’ın gizlilik politikası ve şartları geçerlidir.'],
   ['Sohbet aracı', 'Bu sitedeki sohbet aracı IRNoti tarafından sağlanır; yazdığınız mesajlar o hizmet tarafından işlenir.'],
   ['Sunucu kayıtları', 'Her web sitesi gibi sunucu, güvenlik ve sorun giderme amacıyla IP adresi, tarayıcı ve istenen sayfalar gibi teknik verileri kaydeder.'],
   ['İletişim', "Verilerinizle ilgili sorular: $email"],
 ]],
];
[$title, $sections] = $T[$lang];
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= e($title) ?> | <?= e(ml($c['profile']['name'] ?? '', $lang)) ?></title>
  <meta name="description" content="<?= e($sections[0][1]) ?>" />
  <link rel="canonical" href="<?= e($base . ($lang === $def ? '' : '/' . $lang) . '/privacy') ?>" />
  <link rel="shortcut icon" href="/favicon.ico" />
  <style>
    body{margin:0;background:#1f1f1f;color:#ddd;font:16px/1.8 <?= $rtl ? "Vazirmatn,Tahoma," : '' ?>system-ui,sans-serif}
    main{max-width:720px;margin:0 auto;padding:48px 20px}
    h1{color:#f5f5f5;font-size:30px;margin:0 0 24px}
    h2{color:#f58545;font-size:18px;margin:28px 0 4px}
    p{margin:0;color:#bbb} a{color:#f58545}
  </style>
</head>
<body>
  <main>
    <h1><?= e($title) ?></h1>
<?php foreach ($sections as [$h, $p]): ?>
    <h2><?= e($h) ?></h2>
    <p><?= e($p) ?></p>
<?php endforeach; ?>
    <p style="margin-top:36px"><a href="<?= e($home) ?>">← <?= e(ui('back_home', $lang)) ?></a></p>
  </main>
</body>
</html>

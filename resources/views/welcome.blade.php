<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>موعدي — Mawidi Booking API</title>
    <style>
        :root { --ink:#12312b; --accent:#0e7c66; --accent-soft:#e6f4f0; --muted:#5b6b66; --card:#ffffff; --bg:#f7faf9; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: "Segoe UI", Tahoma, Arial, sans-serif; background:var(--bg); color:var(--ink); line-height:1.8; }
        header { background:linear-gradient(135deg,#0e7c66,#0a5c4c); color:#fff; padding:3.5rem 1.5rem 2.5rem; text-align:center; }
        header h1 { margin:0 0 .5rem; font-size:2.6rem; }
        header p { margin:0 auto; max-width:640px; opacity:.92; }
        main { max-width:920px; margin:0 auto; padding:2rem 1.5rem 3rem; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:1rem; }
        .card { background:var(--card); border:1px solid #e2ebe8; border-radius:14px; padding:1.25rem; }
        .card h3 { margin:.2rem 0 .5rem; color:var(--accent); }
        .card p { margin:0; color:var(--muted); }
        h2 { margin:2.2rem 0 .8rem; }
        code { direction:ltr; unicode-bidi:embed; background:var(--accent-soft); padding:.1rem .45rem; border-radius:6px; font-size:.92em; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:14px; overflow:hidden; border:1px solid #e2ebe8; }
        th, td { padding:.7rem 1rem; text-align:right; border-bottom:1px solid #eef3f1; }
        th { background:var(--accent-soft); }
        .note { background:#fff8e6; border:1px solid #f0dfae; border-radius:14px; padding:1rem 1.25rem; color:#6b5a1e; }
        footer { text-align:center; color:var(--muted); padding:1.5rem; font-size:.95rem; }
    </style>
</head>
<body>
<header>
    <h1>موعدي</h1>
    <p>نظام حجز مواعيد مبني بـ Laravel كواجهة برمجية (API) جاهزة للربط مع تطبيق جوال، مع منع الحجز المزدوج، وحساب الخانات المتاحة حسب الدوام والاستراحات والإجازات، وتذكيرات تلقائية قبل الموعد.</p>
</header>

<main>
    <div class="grid">
        <div class="card">
            <h3>خانات متاحة ذكية</h3>
            <p>تُولَّد الخانات من مدة الخدمة والفاصل بعدها وساعات الدوام والاستراحة والإجازات والمواعيد المحجوزة.</p>
        </div>
        <div class="card">
            <h3>منع الحجز المزدوج</h3>
            <p>يتم الحجز داخل Transaction مع قفل صف مقدم الخدمة وفحص تعارض، فلا يأخذ عميلان نفس الوقت أبداً.</p>
        </div>
        <div class="card">
            <h3>أدوار وصلاحيات</h3>
            <p>مدير ومقدم خدمة وعميل، بمصادقة Laravel Sanctum وMiddleware للتحقق من الدور.</p>
        </div>
        <div class="card">
            <h3>تذكيرات تلقائية</h3>
            <p>أمر مجدول كل ساعة يرسل تذكيراً (قاعدة بيانات + بريد) للمواعيد خلال 24 ساعة، مرة واحدة فقط.</p>
        </div>
    </div>

    <h2>أهم نقاط الـAPI</h2>
    <table>
        <tr><th>الطلب</th><th>الوصف</th></tr>
        <tr><td><code>GET /api/providers</code></td><td>قائمة مقدمي الخدمة</td></tr>
        <tr><td><code>GET /api/providers/{id}/availability?date=2026-12-20&amp;service_id=1</code></td><td>الخانات المتاحة في يوم معين</td></tr>
        <tr><td><code>POST /api/register</code> · <code>POST /api/login</code></td><td>إنشاء حساب وتسجيل دخول (Sanctum)</td></tr>
        <tr><td><code>POST /api/appointments</code></td><td>حجز موعد (التعارض يرجع 409)</td></tr>
        <tr><td><code>GET /api/my-appointments</code></td><td>مواعيدي</td></tr>
        <tr><td><code>PATCH /api/appointments/{id}/cancel</code></td><td>إلغاء موعد</td></tr>
        <tr><td><code>PATCH /api/appointments/{id}/reschedule</code></td><td>إعادة جدولة موعد</td></tr>
        <tr><td><code>GET /api/provider/appointments</code></td><td>جدول مقدم الخدمة</td></tr>
        <tr><td><code>GET /api/admin/stats</code></td><td>إحصائيات الإدارة: حجوزات اليوم ونسبة الإشغال</td></tr>
    </table>

    <h2>حسابات تجريبية</h2>
    <table>
        <tr><th>الدور</th><th>البريد</th><th>كلمة المرور</th></tr>
        <tr><td>مدير</td><td><code>admin@mawidi.test</code></td><td><code>password</code></td></tr>
        <tr><td>مقدم خدمة</td><td><code>provider@mawidi.test</code></td><td><code>password</code></td></tr>
        <tr><td>عميل</td><td><code>customer@mawidi.test</code></td><td><code>password</code></td></tr>
    </table>

    <p class="note" style="margin-top:2rem;">ملاحظة: هذا مشروع شخصي للبورتفوليو. «مركز موعدي الطبي» وكل الأسماء والحسابات والبيانات الظاهرة هنا وهمية وتجريبية بالكامل، وليست لجهة أو أشخاص حقيقيين.</p>
</main>

<footer>Mawidi Booking API — Laravel · Sanctum · SQLite/MySQL · Asia/Riyadh</footer>
</body>
</html>

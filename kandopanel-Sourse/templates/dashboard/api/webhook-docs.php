<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
?>
<style>
.kando-webhook-docs { margin-bottom: 40px; }
.kando-webhook-docs .dashboard-posts-box { scroll-margin-top: 90px; }
.kando-webhook-docs code { direction: ltr; unicode-bidi: isolate; display: inline-block; font-size: .9em; background: rgba(120,130,150,.14); border-radius: 4px; padding: 0 5px; line-height: 1.6; }
.kando-webhook-docs pre code { background: none; padding: 0; display: inline; font-size: inherit; }
.kando-webhook-docs h6 { margin: 22px 0 8px; font-weight: 700; font-size: 1.02rem; }
.kando-webhook-docs ul, .kando-webhook-docs ol { padding-inline-start: 1.5em; }
.kando-webhook-docs li { margin: 5px 0; line-height: 1.95; }
.kando-webhook-docs p { line-height: 1.95; }
.kando-webhook-docs .kwd-meta { color: #6b7686; font-size: .92em; }
.kando-webhook-docs .kwd-toc { list-style: none; padding: 0; display: flex; flex-wrap: wrap; gap: 8px; margin: 14px 0 20px; }
.kando-webhook-docs .kwd-toc li { margin: 0; }
.kando-webhook-docs .kwd-toc a { display: inline-block; padding: 2px 14px; border: 1px solid rgba(120,130,150,.35); border-radius: 999px; text-decoration: none; font-size: .93em; }
.kando-webhook-docs .kwd-table { overflow-x: auto; margin: 12px 0; }
.kando-webhook-docs .kwd-note, .kando-webhook-docs .kwd-tip { border-radius: 8px; padding: 12px 16px; margin: 16px 0; line-height: 1.95; }
.kando-webhook-docs .kwd-note { background: #fff4d6; color: #6b4a00; }
.kando-webhook-docs .kwd-tip { background: #e3f4f1; color: #134a43; border-inline-start: 4px solid #1a9a8b; }
.kando-webhook-docs .kwd-chip { display: inline-block; direction: ltr; font-family: Monaco, Consolas, monospace; font-size: .82em; padding: 1px 10px; border-radius: 999px; }
.kando-webhook-docs .kwd-gray { background: #e6e9f0; color: #3d475c; }
.kando-webhook-docs .kwd-blue { background: #dce9ff; color: #17428f; }
.kando-webhook-docs .kwd-green { background: #d9f2e1; color: #12602e; }
.kando-webhook-docs .kwd-amber { background: #fff0cc; color: #7a5200; }
.kando-webhook-docs .kwd-red { background: #fde0e0; color: #8f1f1f; }
.kando-webhook-docs .kwd-violet { background: #ece3fb; color: #4c2a8a; }
.kando-webhook-docs ol.kwd-steps { list-style: none; padding: 0; counter-reset: kwd; }
.kando-webhook-docs ol.kwd-steps > li { counter-increment: kwd; position: relative; padding-inline-start: 46px; margin: 12px 0; }
.kando-webhook-docs ol.kwd-steps > li::before { content: counter(kwd); position: absolute; inset-inline-start: 0; top: 2px; width: 30px; height: 30px; border-radius: 50%; background: #1a9a8b; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: .9em; }
.kando-webhook-docs .kwd-tablist { display: flex; gap: 4px; margin-top: 14px; border-bottom: 1px solid rgba(120,130,150,.35); }
.kando-webhook-docs .kwd-tab { background: none; border: 0; border-bottom: 2px solid transparent; padding: 7px 16px; margin-bottom: -1px; cursor: pointer; color: inherit; opacity: .75; font: inherit; }
.kando-webhook-docs .kwd-tab.is-active { opacity: 1; font-weight: 700; border-bottom-color: #1a9a8b; }
.kando-webhook-docs .kwd-panel[hidden] { display: none; }
.kando-webhook-docs .kwd-code { position: relative; }
.kando-webhook-docs .kwd-copy { position: absolute; top: 8px; inset-inline-end: 8px; z-index: 2; background: rgba(255,255,255,.1); color: #f8f8f2; border: 1px solid rgba(255,255,255,.25); border-radius: 6px; padding: 1px 12px; font-size: .8em; cursor: pointer; }
.kando-webhook-docs .kwd-copy:hover { background: rgba(255,255,255,.2); }
.kando-webhook-docs .kwd-code pre { margin: 12px 0; }
</style>
<div class="kando-webhook-docs">
<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-intro">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">مستندات وب‌هوک وضعیت سفارش</h5>
    </div>
    <div class="dashboard-posts-list">
        <p>هر بار وضعیت یکی از سفارش‌های شما در پنل ما عوض شود، همان لحظه یک درخواست امضاشده به آدرس شما می‌فرستیم؛ دیگر لازم نیست مدام وضعیت سفارش‌ها را استعلام کنید. این وب‌هوک برای پنل‌هایی است که سفارش را از طریق API ثبت می‌کنند و با هر فناوری‌ای (PHP، Node.js، Python و ...) قابل دریافت است.</p>
        <p class="kwd-meta">نسخه‌ی مستند: ۱ &nbsp;|&nbsp; آخرین به‌روزرسانی: ۱۴۰۵/۰۷/۲۰</p>
        <ul class="kwd-toc"><li><a href="#kwd-overview">مرور کلی</a></li><li><a href="#kwd-setup">راه‌اندازی</a></li><li><a href="#kwd-request">درخواست ما</a></li><li><a href="#kwd-signature">تأیید امضا</a></li><li><a href="#kwd-payload">بدنه‌ی پیام</a></li><li><a href="#kwd-response">پاسخ و ارسال دوباره</a></li><li><a href="#kwd-implementation">پیاده‌سازی</a></li><li><a href="#kwd-testing">تست</a></li><li><a href="#kwd-errors">خطاهای رایج</a></li><li><a href="#kwd-changes">سازگاری و تغییرات</a></li></ul>
        <p>درخواستی که پنل ما می‌فرستد:</p>
        <pre>POST /webhooks/orders HTTP/1.1
Host: your-panel.example
Content-Type: application/json
X-Webhook-Id: 3f6c1e52-8a9b-4c0e-9f4d-2b7a61d0c9e1
X-Webhook-Signature: t=1791776030,v1=0ece41df8641008b26f78c1682127e5c9d335d6faeafc69e2726fc584c347c54

{
  &quot;event&quot;: &quot;order.updated&quot;,
  &quot;sent_at&quot;: &quot;2026-10-12T10:15:00+00:00&quot;,
  &quot;orders&quot;: [
    {
      &quot;api_order_id&quot;: 12345,
      &quot;status&quot;: &quot;partial&quot;,
      &quot;remains&quot;: 30,
      &quot;start_count&quot;: 7,
      &quot;version&quot;: 3
    }
  ]
}</pre>
        <p>پاسخ مورد انتظار: هر کد <code>2xx</code> (مثلاً <code>200</code>). بدنه‌ی پاسخ مهم نیست.</p>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-overview">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">مرور کلی</h5>
    </div>
    <div class="dashboard-posts-list">
        <h6>چه چیزی ارسال می‌شود</h6>
        <ul>
            <li><strong>فقط سفارش‌هایی که از طریق API ثبت کرده‌اید.</strong> سفارش‌هایی که از خود سایت ثبت شده‌اند، و سفارش‌های دریپ‌فید و اشتراک ارسال نمی‌شوند.</li>
            <li>هر بار که <strong>وضعیت، <code>remains</code> یا <code>start_count</code></strong> یک سفارش عوض شود. سفارش تازه‌ای که هنوز در حالت <code>pending</code> و بدون شمارنده است ارسال نمی‌شود، چون شما همین وضعیت را از قبل دارید.</li>
            <li>وب‌هوک «آخرین وضعیت» را می‌فرستد، نه تک‌تک رویدادها. اگر سفارشی چند بار پشت‌سرهم عوض شود، ممکن است فقط آخرین وضعیت به شما برسد.</li>
        </ul>
        <div class="kwd-tip">وب‌هوک «حداقل یک‌بار» تحویل می‌دهد: ممکن است یک وضعیت را بیش از یک بار دریافت کنید. پیاده‌سازی شما باید با دریافت تکراری مشکلی نداشته باشد (بخش <a href="#kwd-implementation">پیاده‌سازی</a>).</div>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-setup">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">راه‌اندازی</h5>
    </div>
    <div class="dashboard-posts-list">
        <ol class="kwd-steps">
            <li><strong>یک آدرس HTTPS بسازید</strong> که درخواست <code>POST</code> بپذیرد، مثلاً <code>https://your-panel.example/webhooks/orders</code>.</li>
            <li><strong>یک توکن مخفی بسازید</strong> (حداقل ۱۶ و بهتر است ۳۲ کاراکتر تصادفی). از همین توکن برای تأیید امضا استفاده می‌کنید.</li>
            <li>در پنل ما وارد <strong>پروفایل کاربری ← بخش وب‌هوک</strong> شوید، آدرس و توکن را وارد و ذخیره کنید.</li>
            <li>روی <strong>«تست اتصال»</strong> بزنید. ما یک درخواست <code>ping</code> می‌فرستیم؛ اگر پاسخ <code>2xx</code> بگیریم، وب‌هوک «فعال» می‌شود. تا قبل از تست موفق، چیزی ارسال نمی‌شود.</li>
        </ol>
        <h6>الزامات آدرس</h6>
<div class="kwd-table"><table class="table table-hover table-bordered projects"><thead><tr><th>مورد</th><th>توضیح</th></tr></thead><tbody>
<tr><td>پروتکل</td><td>فقط <code>https://</code></td></tr>
<tr><td>گواهی SSL</td><td>باید معتبر باشد (گواهی خودامضا یا منقضی رد می‌شود).</td></tr>
<tr><td>میزبان</td><td>باید از اینترنت در دسترس باشد. آدرس‌های داخلی و خصوصی (مثل <code>localhost</code> یا <code>192.168.x.x</code>) رد می‌شوند.</td></tr>
<tr><td>پورت</td><td>پورت پیش‌فرض <code>443</code> (یا <code>80</code> و <code>8080</code>). پورت‌های دیگر پذیرفته نمی‌شوند.</td></tr>
<tr><td>ریدایرکت</td><td>دنبال نمی‌شود؛ آدرس نهایی را وارد کنید.</td></tr>
</tbody></table></div>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-request">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">درخواستی که ما می‌فرستیم</h5>
    </div>
    <div class="dashboard-posts-list">
        <div class="kwd-table"><table class="table table-hover table-bordered projects"><thead><tr><th>مورد</th><th>مقدار</th></tr></thead><tbody>
<tr><td>روش</td><td><code>POST</code></td></tr>
<tr><td>نوع محتوا</td><td><code>application/json</code></td></tr>
<tr><td>مهلت پاسخ</td><td>حداکثر ۱۰ ثانیه (اتصال اولیه حداکثر ۵ ثانیه)</td></tr>
<tr><td>تعداد سفارش در هر درخواست</td><td>حداکثر ۱۰۰ (برای تعداد بیشتر، چند درخواست پشت‌سرهم)</td></tr>
</tbody></table></div>
        <h6>هدرها</h6>
        <div class="kwd-table"><table class="table table-hover table-bordered projects"><thead><tr><th>هدر</th><th>توضیح</th></tr></thead><tbody>
<tr><td><code>X-Webhook-Signature</code></td><td>امضای درخواست به شکل <code>t=&lt;زمان یونیکس&gt;,v1=&lt;امضا&gt;</code>. روش تأیید در بخش بعد آمده است.</td></tr>
<tr><td><code>X-Webhook-Id</code></td><td>شناسه‌ی یکتای هر ارسال. برای لاگ و پیگیری مناسب است. برای هر تلاش دوباره، شناسه‌ی جدیدی ساخته می‌شود؛ پس برای تشخیص تکراری‌بودن از آن استفاده نکنید.</td></tr>
<tr><td><code>x-Webhook-Token</code></td><td>همان توکن مخفی شما به‌صورت خام. فقط برای پنل‌هایی است که هنوز امضا را بررسی نمی‌کنند و ممکن است در آینده خاموش شود. به آن تکیه نکنید و امضا را تأیید کنید.</td></tr>
</tbody></table></div>
        <div class="kwd-note"><strong>نکته:</strong> مقدار <code>User-Agent</code> ما ثابت نیست و نباید روی آن فیلتر بگذارید. برای اطمینان از اصالت درخواست، فقط امضا را بررسی کنید. آی‌پی سرور ما هم ممکن است عوض شود.</div>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-signature">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">تأیید امضا</h5>
    </div>
    <div class="dashboard-posts-list">
        <p>هر درخواست با توکن مخفی شما امضا می‌شود. قبل از انجام هر کاری، امضا را بررسی کنید و اگر نادرست بود پاسخ <code>401</code> بدهید.</p>
        <ol>
            <li>هدر <code>X-Webhook-Signature</code> را به دو بخش <code>t</code> (زمان به ثانیه) و <code>v1</code> (امضا) تقسیم کنید.</li>
            <li>اگر اختلاف <code>t</code> با زمان فعلی سرور شما بیش از <strong>۳۰۰ ثانیه</strong> است، رد کنید (جلوگیری از تکرار درخواست ضبط‌شده).</li>
            <li>رشته‌ی <code>t + "." + بدنه‌ی خام</code> را با الگوریتم <strong>HMAC-SHA256</strong> و توکن مخفی به‌عنوان کلید امضا کنید و خروجی را به‌صورت hex با حروف کوچک بگیرید.</li>
            <li>نتیجه را با <code>v1</code> به‌روش <strong>مقایسه‌ی زمان‌ثابت</strong> مقایسه کنید.</li>
        </ol>
        <div class="kwd-note"><strong>مهم:</strong> امضا روی <strong>بدنه‌ی خام</strong> محاسبه می‌شود. اگر JSON را پارس و دوباره بسازید، فاصله‌ها یا ترتیب کلیدها فرق می‌کند و امضا مطابقت نمی‌کند. بدنه را قبل از پارس کردن بخوانید.</div>
        <div class="kwd-tabs" data-kwd-tabs>
            <div class="kwd-tablist" role="tablist">
                <button type="button" class="kwd-tab is-active" role="tab" aria-selected="true" data-target="kwd-tab-php">PHP</button>
                <button type="button" class="kwd-tab" role="tab" aria-selected="false" data-target="kwd-tab-node">Node.js</button>
                <button type="button" class="kwd-tab" role="tab" aria-selected="false" data-target="kwd-tab-py">Python</button>
            </div>
            <div class="kwd-panel" id="kwd-tab-php"><pre>&lt;?php
$secret = getenv(&#x27;WEBHOOK_SECRET&#x27;);                 // همان توکنی که در پروفایل پنل ما ثبت کرده‌اید
$raw    = file_get_contents(&#x27;php://input&#x27;);         // بدنه‌ی خام، قبل از json_decode
$header = $_SERVER[&#x27;HTTP_X_WEBHOOK_SIGNATURE&#x27;] ?? &#x27;&#x27;;

$parts = [];
foreach (explode(&#x27;,&#x27;, $header) as $p) {
    $kv = explode(&#x27;=&#x27;, trim($p), 2);
    if (count($kv) === 2) { $parts[$kv[0]] = $kv[1]; }
}
$t  = (int) ($parts[&#x27;t&#x27;] ?? 0);
$v1 = (string) ($parts[&#x27;v1&#x27;] ?? &#x27;&#x27;);

$expected = hash_hmac(&#x27;sha256&#x27;, $t . &#x27;.&#x27; . $raw, $secret);
if (!$t || abs(time() - $t) &gt; 300 || !hash_equals($expected, $v1)) {
    http_response_code(401);
    exit;
}

$payload = json_decode($raw, true);

if (($payload[&#x27;event&#x27;] ?? &#x27;&#x27;) === &#x27;ping&#x27;) {         // «تست اتصال»
    http_response_code(200);
    exit(&#x27;pong&#x27;);
}

foreach ($payload[&#x27;orders&#x27;] as $o) {
    // $o[&#x27;api_order_id&#x27;], $o[&#x27;status&#x27;], $o[&#x27;remains&#x27;], $o[&#x27;start_count&#x27;]
    // ... وضعیت را در پایگاه‌داده‌ی خودتان به‌روز کنید ...
}

http_response_code(200);</pre></div>
            <div class="kwd-panel" id="kwd-tab-node" hidden><pre>const crypto = require(&#x27;crypto&#x27;);
const express = require(&#x27;express&#x27;);
const app = express();

app.post(&#x27;/webhooks/orders&#x27;, express.raw({ type: &#x27;application/json&#x27; }), (req, res) =&gt; {
  const header = req.get(&#x27;X-Webhook-Signature&#x27;) || &#x27;&#x27;;
  const parts = Object.fromEntries(header.split(&#x27;,&#x27;).map(p =&gt; p.trim().split(&#x27;=&#x27;)));
  const t = parseInt(parts.t, 10);
  const raw = req.body.toString(&#x27;utf8&#x27;);            // بدنه‌ی خام، قبل از JSON.parse

  const expected = crypto.createHmac(&#x27;sha256&#x27;, process.env.WEBHOOK_SECRET)
    .update(`${t}.${raw}`).digest(&#x27;hex&#x27;);
  const given = Buffer.from(parts.v1 || &#x27;&#x27;);

  const ok = t &amp;&amp; Math.abs(Date.now() / 1000 - t) &lt;= 300
    &amp;&amp; given.length === expected.length
    &amp;&amp; crypto.timingSafeEqual(given, Buffer.from(expected));
  if (!ok) return res.sendStatus(401);

  const payload = JSON.parse(raw);
  if (payload.event === &#x27;ping&#x27;) return res.status(200).send(&#x27;pong&#x27;);

  for (const o of payload.orders) {
    // o.api_order_id, o.status, o.remains, o.start_count
  }
  res.sendStatus(200);
});</pre></div>
            <div class="kwd-panel" id="kwd-tab-py" hidden><pre>import hmac, hashlib, json, os, time
from flask import Flask, request, abort

app = Flask(__name__)
SECRET = os.environ[&#x27;WEBHOOK_SECRET&#x27;].encode()

@app.post(&#x27;/webhooks/orders&#x27;)
def orders_webhook():
    raw = request.get_data()                         # بدنه‌ی خام (bytes)، قبل از json.loads
    header = request.headers.get(&#x27;X-Webhook-Signature&#x27;, &#x27;&#x27;)
    parts = dict(p.strip().split(&#x27;=&#x27;, 1) for p in header.split(&#x27;,&#x27;) if &#x27;=&#x27; in p)
    t = int(parts.get(&#x27;t&#x27;, 0) or 0)

    expected = hmac.new(SECRET, f&#x27;{t}.&#x27;.encode() + raw, hashlib.sha256).hexdigest()
    if not t or abs(time.time() - t) &gt; 300 or not hmac.compare_digest(expected, parts.get(&#x27;v1&#x27;, &#x27;&#x27;)):
        abort(401)

    payload = json.loads(raw)
    if payload.get(&#x27;event&#x27;) == &#x27;ping&#x27;:
        return &#x27;pong&#x27;, 200

    for o in payload[&#x27;orders&#x27;]:
        pass  # o[&#x27;api_order_id&#x27;], o[&#x27;status&#x27;], o[&#x27;remains&#x27;], o[&#x27;start_count&#x27;]
    return &#x27;&#x27;, 200</pre></div>
        </div>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-payload">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">بدنه‌ی پیام</h5>
    </div>
    <div class="dashboard-posts-list">
        <div class="kwd-table"><table class="table table-hover table-bordered projects"><thead><tr><th>فیلد</th><th>نوع</th><th>توضیح</th></tr></thead><tbody>
<tr><td><code>event</code></td><td>متن</td><td><code>order.updated</code> برای تغییر سفارش، یا <code>ping</code> برای «تست اتصال» (در این حالت <code>orders</code> خالی است).</td></tr>
<tr><td><code>sent_at</code></td><td>متن</td><td>زمان ارسال، به‌صورت ISO 8601 و به وقت UTC.</td></tr>
<tr><td><code>orders</code></td><td>آرایه</td><td>فهرست سفارش‌های تغییرکرده (حداکثر ۱۰۰ مورد).</td></tr>
<tr><td><code>orders[].api_order_id</code></td><td>عدد</td><td>شناسه‌ی سفارش در پنل ما؛ همان عددی که هنگام ثبت سفارش از API (<code>action=add</code>) در پاسخ گرفتید. با همین عدد سفارش را در سیستم خودتان پیدا کنید.</td></tr>
<tr><td><code>orders[].status</code></td><td>متن</td><td>وضعیت فعلی؛ یکی از مقدارهای جدول زیر (حروف کوچک و بدون فاصله).</td></tr>
<tr><td><code>orders[].remains</code></td><td>عدد</td><td>تعداد باقی‌مانده. در وضعیت <code>partial</code> یعنی چند واحد تحویل داده نشده است.</td></tr>
<tr><td><code>orders[].start_count</code></td><td>عدد</td><td>شمارنده‌ی ابتدایی ثبت‌شده برای سفارش.</td></tr>
<tr><td><code>orders[].version</code></td><td>عدد</td><td>شماره‌ی تغییر همان سفارش. اختیاری است؛ برای نیازهای عادی لازم نیست از آن استفاده کنید.</td></tr>
</tbody></table></div>
        <h6>وضعیت‌ها</h6>
        <p>مقدارها دقیقاً همان وضعیتی هستند که API ما در <code>action=status</code> برمی‌گرداند (با حروف کوچک و بدون فاصله). هر وضعیت داخلی دیگر (مثل خطا یا در انتظار) به <code>pending</code> تبدیل می‌شود.</p>
        <div class="kwd-table"><table class="table table-hover table-bordered projects"><thead><tr><th>مقدار</th><th>معنی</th><th>نهایی؟</th></tr></thead><tbody>
<tr><td><span class="kwd-chip kwd-gray">pending</span></td><td>ثبت شده و هنوز شروع نشده است.</td><td>خیر</td></tr>
<tr><td><span class="kwd-chip kwd-blue">processing</span></td><td>در حال آماده‌سازی.</td><td>خیر</td></tr>
<tr><td><span class="kwd-chip kwd-blue">inprogress</span></td><td>در حال انجام (معادل «In progress» در API).</td><td>خیر</td></tr>
<tr><td><span class="kwd-chip kwd-green">completed</span></td><td>کامل انجام شد.</td><td>بله</td></tr>
<tr><td><span class="kwd-chip kwd-amber">partial</span></td><td>بخشی انجام شد و <code>remains</code> واحد باقی ماند.</td><td>بله</td></tr>
<tr><td><span class="kwd-chip kwd-red">canceled</span></td><td>لغو شد.</td><td>بله</td></tr>
<tr><td><span class="kwd-chip kwd-violet">refunded</span></td><td>مبلغ برگشت داده شد.</td><td>بله</td></tr>
</tbody></table></div>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-response">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">پاسخ شما و ارسال دوباره</h5>
    </div>
    <div class="dashboard-posts-list">
        <ul>
            <li>هر پاسخ <code>2xx</code> یعنی «دریافت شد». بدنه‌ی پاسخ خوانده نمی‌شود.</li>
            <li>هر چیز دیگر (کدهای <code>4xx</code> و <code>5xx</code>، تایم‌اوت، خطای SSL) یعنی «ناموفق» و ارسال بعداً تکرار می‌شود.</li>
            <li><strong>سریع پاسخ بدهید.</strong> اگر پردازش سنگین دارید، درخواست را در صف بگذارید، همان لحظه <code>200</code> بدهید و بعداً پردازش کنید.</li>
            <li><strong>برای چیزی که نمی‌شناسید هم <code>200</code> بدهید</strong> (مثلاً سفارشی که در سیستم شما نیست). پاسخ خطا باعث ارسال دوباره و در نهایت توقف وب‌هوک شما می‌شود.</li>
        </ul>
        <h6>برنامه‌ی ارسال دوباره</h6>
        <div class="kwd-table"><table class="table table-hover table-bordered projects"><thead><tr><th>تلاش ناموفق</th><th>تلاش بعدی بعد از</th></tr></thead><tbody>
<tr><td>اول</td><td>۱ دقیقه</td></tr>
<tr><td>دوم</td><td>۵ دقیقه</td></tr>
<tr><td>سوم</td><td>۱۵ دقیقه</td></tr>
<tr><td>چهارم</td><td>۱ ساعت</td></tr>
<tr><td>پنجم</td><td>۳ ساعت</td></tr>
<tr><td>ششم</td><td>۶ ساعت</td></tr>
<tr><td>هفتم و بعد از آن</td><td>۱۲ ساعت</td></tr>
</tbody></table></div>
        <ul>
            <li>اگر یک سفارش <strong>۲۴ ساعت</strong> پشت‌سرهم ارسال نشود، به وضعیت «ناموفق» می‌رود. در پروفایل خود می‌توانید با «ارسال مجدد همین حالا» دوباره در نوبت بگذارید.</li>
            <li>اگر <strong>۷۲ ساعت</strong> هیچ ارسال موفقی نداشته باشید، وب‌هوک شما خودکار متوقف می‌شود و برایتان ایمیل می‌آید. بعد از رفع مشکل، «تست اتصال» را بزنید تا دوباره فعال شود.</li>
            <li>اگر وسط تلاش‌ها وضعیت سفارش دوباره عوض شود، تلاش‌ها از نو و با آخرین وضعیت شروع می‌شود.</li>
        </ul>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-implementation">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">پیاده‌سازی در پنل شما</h5>
    </div>
    <div class="dashboard-posts-list">
        <p>پیشنهاد می‌کنیم برای هر سفارش دریافتی این ترتیب را رعایت کنید:</p>
        <ol class="kwd-steps">
            <li><strong>سفارش را پیدا کنید:</strong> با <code>api_order_id</code> و شناسه‌ی تأمین‌کننده (ما) سفارش را در پایگاه‌داده‌ی خودتان جست‌وجو کنید. اگر پیدا نشد، رد شوید و پاسخ کلی را <code>200</code> نگه دارید.</li>
            <li><strong>تکراری‌ها را بی‌اثر کنید:</strong> اگر وضعیت، <code>remains</code> و <code>start_count</code> همان مقدار فعلی است، کاری نکنید. چون ارسال «حداقل یک‌بار» است، همین مقایسه‌ی ساده کافی است.</li>
            <li><strong>وضعیت نهایی را برنگردانید:</strong> سفارشی که <code>completed</code>، <code>partial</code>، <code>canceled</code> یا <code>refunded</code> شده، دیگر نباید به وضعیت غیرنهایی (مثل <code>inprogress</code>) برگردد، حتی اگر درخواست قدیمی دیرتر برسد.</li>
            <li><strong>مقدارها را ذخیره کنید:</strong> وضعیت، <code>remains</code> و <code>start_count</code> را به‌روز کنید.</li>
            <li><strong>برگشت وجه را با سیاست خودتان انجام دهید:</strong> برای <code>canceled</code> معمولاً کل مبلغ، و برای <code>partial</code> مبلغ متناسب با <code>remains</code> به مشتری برمی‌گردد. هر سفارش را فقط یک بار برگشت بدهید.</li>
        </ol>
        <h6>پیشنهاد امنیتی: وضعیت‌های پولی را با API تأیید کنید</h6>
        <p>اگر توکن شما لو برود، کسی که آن را دارد می‌تواند وب‌هوک جعلی بفرستد و برای سفارش‌هایتان برگشت وجه بسازد. برای جلوگیری، قبل از هر برگشت وجه (<code>canceled</code>، <code>partial</code>، <code>refunded</code>) وضعیت همان سفارش را از API پنل ما بپرسید و فقط اگر تأیید شد پول را برگردانید. در این حالت وب‌هوک فقط «خبر» است و API «مرجع».</p>
        <pre>curl -s -X POST &quot;$API_URL&quot; \
  -d &quot;key=$API_KEY&quot; \
  -d &quot;action=status&quot; \
  -d &quot;order=12345&quot;</pre>
        <p>نمونه‌ی پاسخ (فیلدها ممکن است بسته به نوع سرویس بیشتر باشد):</p>
        <pre>{
  &quot;charge&quot;: &quot;0.45&quot;,
  &quot;start_count&quot;: &quot;7&quot;,
  &quot;status&quot;: &quot;Partial&quot;,
  &quot;remains&quot;: &quot;30&quot;,
  &quot;currency&quot;: &quot;IRT&quot;
}</pre>
        <ul>
            <li>برای چند سفارش با هم می‌توانید <code>orders=1,2,3</code> بفرستید؛ پاسخ، یک شیء با کلید شناسه‌ی هر سفارش است.</li>
            <li>وضعیت‌های API با حروف بزرگ و فاصله هستند (مثل <code>In progress</code>)؛ قبل از مقایسه آن‌ها را به حروف کوچک و بدون فاصله تبدیل کنید.</li>
            <li>مقدار <code>remains</code> برای محاسبه‌ی برگشت وجه را از پاسخ API بخوانید، نه از وب‌هوک.</li>
            <li>اگر API در دسترس نبود، به وب‌هوک پاسخ <code>503</code> بدهید؛ ما بعداً دوباره می‌فرستیم. پنل‌های کندوپنل هم دقیقاً همین کار را می‌کنند.</li>
        </ul>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-testing">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">تست</h5>
    </div>
    <div class="dashboard-posts-list">
        <p>اول از پروفایل خود «تست اتصال» را بزنید. اگر می‌خواهید قبل از ثبت، خودتان endpoint را آزمایش کنید، این اسکریپت درخواستی با همان قالب و امضای ما می‌سازد:</p>
        <pre>SECRET=&#x27;توکن-مخفی-شما&#x27;
URL=&#x27;https://your-panel.example/webhooks/orders&#x27;

BODY=&#x27;{&quot;event&quot;:&quot;ping&quot;,&quot;sent_at&quot;:&quot;2026-10-12T10:00:00+00:00&quot;,&quot;orders&quot;:[]}&#x27;
TS=$(date +%s)
SIG=$(printf &#x27;%s.%s&#x27; &quot;$TS&quot; &quot;$BODY&quot; | openssl dgst -sha256 -hmac &quot;$SECRET&quot; -hex | sed &#x27;s/^.* //&#x27;)

curl -i -X POST &quot;$URL&quot; \
  -H &quot;Content-Type: application/json&quot; \
  -H &quot;X-Webhook-Id: manual-test-1&quot; \
  -H &quot;X-Webhook-Signature: t=$TS,v1=$SIG&quot; \
  --data &quot;$BODY&quot;</pre>
        <p>پاسخ درست <code>200</code> است. اگر توکن یا بدنه عوض شود یا زمان از ۵ دقیقه عقب‌تر باشد، endpoint شما باید <code>401</code> بدهد؛ این را هم یک بار امتحان کنید.</p>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-errors">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">خطاهای رایج</h5>
    </div>
    <div class="dashboard-posts-list">
        <p>نتیجه‌ی «تست اتصال» و آخرین خطا در بخش «آخرین ارسال‌ها»ی پروفایل نمایش داده می‌شود.</p>
        <div class="kwd-table"><table class="table table-hover table-bordered projects"><thead><tr><th>علامت</th><th>دلیل معمول</th><th>راه‌حل</th></tr></thead><tbody>
<tr><td>توکن مطابقت ندارد (۴۰۱ یا ۴۰۳)</td><td>توکن اشتباه است، یا ساعت سرور شما بیش از ۵ دقیقه اختلاف دارد، یا امضا روی بدنه‌ی دوباره‌ساخته‌شده محاسبه شده است.</td><td>توکن را دوباره کپی کنید؛ ساعت سرور را با NTP تنظیم کنید؛ امضا را روی بدنه‌ی خام حساب کنید.</td></tr>
<tr><td>آدرس پیدا نشد (۴۰۴)</td><td>مسیر endpoint اشتباه است.</td><td>آدرس را در مرورگر یا با curl بررسی کنید.</td></tr>
<tr><td>درخواست رد شد (۴۰۰)</td><td>endpoint شما به پارامتر یا فرمتی نیاز دارد که نمی‌فرستیم.</td><td>اگر پنل شما خودش آدرس وب‌هوک تولید می‌کند، آن را کامل (با همه‌ی پارامترها) وارد کنید.</td></tr>
<tr><td>ریدایرکت دنبال نمی‌شود (۳xx)</td><td>آدرس به آدرس دیگری هدایت می‌شود (مثلاً <code>http</code> به <code>https</code> یا اضافه‌شدن <code>www</code>).</td><td>آدرس نهایی را وارد کنید.</td></tr>
<tr><td>خطای سرور شما (۵xx)</td><td>endpoint شما خطا داده است.</td><td>لاگ سرور خودتان را بررسی کنید؛ تا رفع مشکل، ارسال طبق برنامه تکرار می‌شود.</td></tr>
<tr><td>مشکل گواهی SSL</td><td>گواهی منقضی، خودامضا یا ناقص (بدون زنجیره‌ی کامل) است.</td><td>گواهی معتبر نصب کنید و زنجیره‌ی کامل را فعال کنید.</td></tr>
<tr><td>تایم‌اوت (۱۰ ثانیه)</td><td>endpoint دیر جواب می‌دهد.</td><td>پردازش را به صف بسپارید و سریع <code>200</code> بدهید.</td></tr>
<tr><td>دامنه پیدا نشد / آدرس عمومی نیست</td><td>DNS درست نیست، یا دامنه به آی‌پی خصوصی اشاره می‌کند.</td><td>رکورد DNS را اصلاح کنید و از یک آی‌پی عمومی استفاده کنید.</td></tr>
<tr><td>آدرس باید با https شروع شود</td><td>آدرس <code>http://</code> است.</td><td>HTTPS را فعال کنید.</td></tr>
<tr><td>توکن باید حداقل ۱۶ کاراکتر باشد</td><td>توکن کوتاه است.</td><td>یک توکن تصادفی ۳۲ کاراکتری بسازید.</td></tr>
</tbody></table></div>
    </div>
</div>

<div class="dashboard-posts-box dashboard-tickets-box api-documentation" id="kwd-changes">
    <div class="dashboard-posts-title-holder">
        <h5 class="dashboard-posts-title">سازگاری و تغییرات</h5>
    </div>
    <div class="dashboard-posts-list">
        <ul>
            <li><strong>فیلدهای ناشناخته را نادیده بگیرید.</strong> ممکن است در آینده فیلد یا نوع رویداد جدید اضافه شود. اگر <code>event</code> را نمی‌شناسید، پاسخ <code>200</code> بدهید و کاری نکنید.</li>
            <li><strong>هدر <code>x-Webhook-Token</code></strong> در آینده ممکن است خاموش شود. از همین الان فقط امضا را بررسی کنید.</li>
            <li><strong>به ترتیب ارسال تکیه نکنید.</strong> قاعده‌ی «وضعیت نهایی را برنگردان» از هر ترتیبی محافظت می‌کند.</li>
        </ul>
        <h6>تاریخچه‌ی تغییرات</h6>
        <div class="kwd-table"><table class="table table-hover table-bordered projects"><thead><tr><th>تاریخ</th><th>نسخه</th><th>تغییر</th></tr></thead><tbody>
<tr><td>۱۴۰۵/۰۷/۲۰</td><td>۱</td><td>انتشار اولیه: امضای HMAC، ارسال دوباره‌ی خودکار، تست اتصال و رویداد <code>ping</code>.</td></tr>
</tbody></table></div>
    </div>
</div>
</div>
<script>
(function () {
    var root = document.querySelector('.kando-webhook-docs');
    if (!root) { return; }

    // دکمه‌ی «کپی» روی همه‌ی بلوک‌های کد
    root.querySelectorAll('pre').forEach(function (pre) {
        var wrap = document.createElement('div');
        wrap.className = 'kwd-code';
        pre.parentNode.insertBefore(wrap, pre);
        wrap.appendChild(pre);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'kwd-copy';
        btn.textContent = 'کپی';
        wrap.appendChild(btn);
        btn.addEventListener('click', function () {
            var text = pre.innerText;
            var done = function () {
                btn.textContent = 'کپی شد';
                setTimeout(function () { btn.textContent = 'کپی'; }, 1600);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done, function () { fallback(text, done); });
            } else {
                fallback(text, done);
            }
        });
    });
    function fallback(text, done) {
        var ta = document.createElement('textarea');
        ta.value = text; ta.setAttribute('readonly', '');
        ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); done(); } catch (e) {}
        document.body.removeChild(ta);
    }

    // تب‌های نمونه‌کد
    root.querySelectorAll('[data-kwd-tabs]').forEach(function (box) {
        var tabs = box.querySelectorAll('.kwd-tab');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                tabs.forEach(function (t) {
                    var on = t === tab;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    box.querySelector('#' + t.getAttribute('data-target')).hidden = !on;
                });
            });
        });
    });
})();
</script>

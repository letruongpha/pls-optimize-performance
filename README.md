<div align="center">

# ⚡ PLS Optimize Performance

### Plugin tối ưu hiệu suất WordPress — *"Ngon · Gọn · Tập trung"*

**Kiến trúc module hóa • 15+ module tối ưu • Compatibility Guardrail thông minh • Real-User Monitoring**

Tăng tốc Core Web Vitals (LCP · CLS · INP · TTFB), nén ảnh next-gen, cache trang tĩnh, dọn database — tất cả trong một bảng điều khiển duy nhất.

[![Version](https://img.shields.io/badge/version-1.4.0-4f46e5.svg?style=for-the-badge)](https://github.com/letruongpha/pls-optimize-performance)
[![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-21759b.svg?style=for-the-badge&logo=wordpress&logoColor=white)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-ready-96588a.svg?style=for-the-badge&logo=woocommerce&logoColor=white)](https://woocommerce.com)
[![License](https://img.shields.io/badge/license-GPLv2-blue.svg?style=for-the-badge)](https://www.gnu.org/licenses/gpl-2.0.html)

[Tính năng](#-tính-năng-nổi-bật) • [Vì sao chọn PLS](#-vì-sao-chọn-pls-optimize-performance) • [Cài đặt](#-cài-đặt) • [Module](#-kiến-trúc-module-hóa) • [Changelog](#-changelog-nhật-ký-thay-đổi) • [FAQ](#-câu-hỏi-thường-gặp-faq)

</div>

---

## 📖 Giới thiệu

**PLS Optimize Performance** là plugin tối ưu hiệu suất toàn diện cho WordPress, phát triển bởi [Pha Le Solution](https://phalesolution.com) theo triết lý **"Ngon — Gọn — Tập trung"**. Plugin được thiết kế theo kiến trúc **module hóa hiện đại**: mỗi nhóm tính năng (Core, Frontend, Media, Cache, Database, Server, Security, Fonts, WooCommerce...) là một module độc lập, có thể **bật/tắt riêng lẻ** mà không gây xung đột.

Điểm khác biệt lớn nhất là lớp **Compatibility Guardrail** — một "lớp bảo vệ tương thích" giúp các tối ưu nhạy cảm (Delay JS, Page Cache, Prerender, LCP, Asset Unload...) tự động ra quyết định `allow / adjust / deny` theo từng request, kèm hệ thống **fail-open** an toàn và **Safe Mode** một-cú-click để rollback tức thì.

> 💡 Không chỉ tối ưu — plugin còn **đo lường hiệu quả thật** bằng Real-User Monitoring (RUM): thu thập TTFB, LCP, CLS, DOM Nodes từ trình duyệt của người dùng thật và chấm điểm theo chuẩn Google Core Web Vitals.

---

## ✨ Tính Năng Nổi Bật

### 1. 🚀 Core Tweaks (Tối ưu cốt lõi)
Tối ưu hóa các thành phần mặc định của WordPress để giảm tải không cần thiết.
- **Disable Emoji** — Tắt script emoji mặc định (giảm 1 HTTP request và script).
- **Disable Embeds** — Chặn nhúng oEmbed bên ngoài để tăng tốc và bảo mật (ngăn XSS).
- **Heartbeat Control** — Giảm tần suất Heartbeat API xuống 60s (hoặc tắt ở frontend) để giảm tải CPU máy chủ đáng kể.

### 2. 🎨 Frontend Optimization (Tối ưu giao diện & Web Vitals)
Cải thiện trải nghiệm người dùng và chỉ số Web Vitals (LCP, CLS, INP).
- **Smart Image Preload (Auto LCP)** — Tự động "học" và ưu tiên nạp ảnh quan trọng nhất (LCP) qua `PerformanceObserver`, lưu riêng cho Mobile/Desktop.
- **Instant Click** — Tải trước nội dung ngay khi người dùng nhấn chuột (`mousedown`) để chuyển trang tức thì.
- **Speculation Rules (Prerender)** — Render trước toàn bộ trang trong nền cho Chrome 121+.
- **Localize External Scripts** — Tải script bên thứ ba (GA, FB Pixel...) về host để giảm DNS lookup, tự làm mới hàng ngày qua Cron.
- **Delay JS** — Trì hoãn script không quan trọng cho đến khi người dùng tương tác.
- **Smart YouTube Placeholder** — Thay iframe YouTube bằng ảnh tĩnh, chỉ load player khi click.
- **DOM Smart Strip** — Loại bỏ node trống & comment HTML để giảm độ sâu DOM.

### 3. 🖼️ Media Optimization (Tối ưu Media)
Quản lý và tối ưu hóa hình ảnh/video thông minh.
- **WebP / AVIF on Upload** — Tự động tạo ảnh next-gen khi upload (Imagick ưu tiên, fallback GD).
- **Auto Fix Missing Alt** — Tự điền thẻ Alt thông minh theo tiêu đề bài viết & số thứ tự ảnh.
- **Adaptive Images** — Hỗ trợ `srcset` lên đến 2560px, thẻ `<picture>` cho WebP.
- **Lazyload Videos & Iframe** — Facade YouTube/Vimeo, `loading="lazy"` cho Maps.
- **Auto Dimensions** — Tự thêm width/height cho ảnh để chống CLS.

> 🧩 **Nén ảnh hàng loạt (batch convert)** đã được tách thành plugin độc lập **[PLS Image Optimizer](https://github.com/letruongpha/pls-image-optimizer)**. Plugin này vẫn giữ WebP/AVIF tự động khi upload; số liệu "Images Optimized" dùng chung liền mạch giữa hai plugin.

### 4. 💾 Cache & Database
Giữ database gọn nhẹ và phản hồi nhanh.
- **Disk Page Cache** — Cache toàn trang thành HTML tĩnh (TTFB < 200ms), tự dọn cache cũ hơn 12 giờ qua cron.
- **WP-JSON (REST API) Cache** — Cache endpoint REST bằng Transients, giảm tải CPU cho site nhiều AJAX.
- **Fragment Cache** — Helper `pls_fragment_cache()` cho các khối HTML nặng (Menu, Sidebar, Widget).
- **Performance Indexing** — Tự thêm Index vào `wp_options(autoload)` để tăng tốc truy vấn.
- **Database Cleaner** — Dọn Revisions, Transients, Spam/Pending Comments, Trashed Posts (thủ công hoặc tự động theo lịch).

### 5. 🛡️ Security & Server
- **Security Hardening** — Tắt XML-RPC, giới hạn REST API, chống Brute Force (Limit Login).
- **Browser Cache Rules** — Tự thêm cấu hình cache vào `.htaccess` (sửa lỗi "efficient cache policy").
- **Sanitize chặt** — Toàn bộ superglobal/IP header được sanitize, AJAX có nonce + rate limiting.

### 6. 🔤 Fonts & Critical CSS
- **Font Preconnect / Swap** — Tối ưu tải font, `font-display: swap` toàn trang.
- **Variable Fonts** — Tự chuyển Google Fonts v1 → v2, gộp mọi font-weight vào 1 file.
- **Critical CSS & Async CSS** — Load CSS theme lớn không đồng bộ theo handle, giải quyết "Reduce unused CSS".

### 7. 📊 Performance Analytics (RUM) & Dashboard
- **Real-User Monitoring** — Thu thập TTFB, LCP, CLS, DOM Nodes từ người dùng thật (độ trễ ~0 nhờ `sendBeacon`).
- **Speed Gauges & Health Score** — Đồng hồ tốc độ trực quan, chấm điểm theo ngưỡng Google Core Web Vitals + gợi ý tối ưu cá nhân hóa.
- **Command Center Dashboard** — Bảng điều khiển tập trung, Settings Search tìm nhanh mọi toggle.
- **Setup Wizard** — Trình hướng dẫn cài đặt thông minh, kiểm tra server thật (PHP/Memory/WebP).

---

## 🏆 Vì sao chọn PLS Optimize Performance?

| | Plugin thông thường | **PLS Optimize Performance** |
|---|---|---|
| **Kiến trúc** | Khối liền, khó tắt từng phần | ✅ 15+ module bật/tắt độc lập |
| **An toàn tương thích** | Dễ vỡ layout khi bật tối ưu mạnh | ✅ Compatibility Guardrail + fail-open + Safe Mode |
| **Đo lường** | Chỉ đếm traffic | ✅ RUM thật (TTFB/LCP/CLS) + Health Score |
| **Page builder** | Hay xung đột Elementor/Divi | ✅ Có profile Safe/Balanced/Aggressive + advisory |
| **Đa ngôn ngữ** | Thường chỉ tiếng Anh | ✅ Việt + Anh, auto-detect locale |
| **Triết lý** | Nhồi nhét tính năng | ✅ "Ngon — Gọn — Tập trung" |

---

## 📦 Cài đặt

### Cách 1 — Tải file ZIP
1. Tải plugin về dưới dạng file `.zip`.
2. Vào **WordPress Admin → Plugins → Add New → Upload Plugin**.
3. Chọn file ZIP → **Install Now** → **Activate**.

### Cách 2 — Clone từ GitHub
```bash
cd wp-content/plugins/
git clone https://github.com/letruongpha/pls-optimize-performance.git
```

Sau khi kích hoạt, plugin **tự chuyển đến Setup Wizard** để cấu hình tối ưu theo môi trường server của bạn.

---

## 🚀 Bắt đầu nhanh

1. Kích hoạt plugin → **Setup Wizard** mở tự động.
2. Wizard kiểm tra server (PHP, Memory, hỗ trợ WebP) và đề xuất cấu hình phù hợp.
3. Áp dụng → vào **Dashboard (Command Center)** để bật/tắt từng module.
4. Theo dõi **Performance Analytics** để xem hiệu quả thật sau vài ngày.
5. Gặp sự cố? Thêm `?pls_safe_mode=1` vào URL để **bỏ qua mọi tối ưu** mà không cần tắt plugin.

> ⚠️ **Khuyến nghị:** Backup website trước khi bật các tối ưu mạnh (Delay JS, Page Cache, DOM Strip). Dùng profile **Balanced** cho lần đầu, nâng lên **Aggressive** khi đã kiểm tra ổn định.

---

## 🧩 Kiến trúc Module hóa

Plugin nạp một bộ module độc lập trên `plugins_loaded`, điều phối qua một **HTML Pipeline** thống nhất (gộp mọi output-buffer rải rác thành một chuỗi transform có thứ tự ưu tiên xác định, mỗi transform `try/catch` fail-open).

```
pls-optimize-performance.php          # Entry point, nạp module & cron
├── inc/
│   ├── class-pls-settings-schema.php # Nguồn duy nhất: settings key + tab map
│   ├── class-pls-util.php            # Helper dùng chung (is_safe_mode, get_client_ip)
│   ├── lib/class-pls-image-converter.php   # GD encode WebP/AVIF (dùng chung)
│   ├── admin/                        # PLS_Admin, Setup Wizard, views
│   └── modules/
│       ├── class-html-pipeline.php           # Pipeline output buffer thống nhất
│       ├── trait-guardrail-aware.php         # ┐
│       ├── class-request-context.php         # │ Compatibility
│       ├── class-guardrail-rules.php         # │ Guardrail
│       ├── class-guardrail-debug.php         # │ Layer
│       ├── class-compatibility-guardrail.php # ┘
│       ├── class-module-core.php             # Core tweaks
│       ├── class-module-frontend.php         # LCP, Instant Click, Delay JS, Prerender
│       ├── class-module-cache.php            # Disk Page Cache, REST/Fragment cache
│       ├── class-module-media.php            # WebP/AVIF upload, Adaptive, Alt
│       ├── class-module-db.php               # Indexing + Cleaner
│       ├── class-module-fonts.php            # Preconnect, swap, variable fonts
│       ├── class-module-asset-manager.php    # Script/style unload trực quan
│       ├── class-module-server.php           # .htaccess cache rules
│       ├── class-module-security.php         # XML-RPC, REST limit, brute force
│       ├── class-module-woo.php              # Tối ưu riêng WooCommerce
│       ├── class-module-critical-css.php     # Critical / Async CSS
│       ├── class-module-script-manager.php   # Wildcard + Regex unload
│       ├── class-module-analytics.php        # RUM, Speed Gauges, Health Score
│       ├── class-module-system.php           # Hệ thống & dọn dẹp
│       └── class-module-uiux.php             # Tinh chỉnh UI/UX admin
├── assets/                           # CSS/JS admin + mascot
└── languages/                        # pls-optimize: vi + en_US
```

---

## 🔄 Changelog (Nhật ký thay đổi)

### 1.4.0 (2026-06-05) — *The Focus Update* · **Current**
*   **Tách module:** Image Optimizer Pro (nén ảnh hàng loạt WebP/AVIF + resize) được tách thành plugin độc lập **PLS Image Optimizer**. Cài plugin đó nếu cần batch convert. Plugin này vẫn giữ WebP/AVIF tự động khi upload (module Media).
*   **Gỡ bỏ:** Tab "Image Optimizer", module `PLS_Module_Media_Pro`, và các class batch convert khỏi plugin chính → gọn nhẹ hơn, đúng triết lý "Ngon - Gọn - Tập trung".
*   **Tương thích:** Số liệu "Images Optimized" (`pls_img_opt_count`) dùng chung với plugin tách ra.

### 1.3.10 (2026-06-05) — *The Cleanup & DRY Update*
*   **Fix:** Vô hiệu hóa Object Cache Bridge — bản cũ hook vào filter `query` nhưng không cache gì, chỉ thêm I/O cho mỗi truy vấn (làm chậm site). Nay gỡ hook, gắn nhãn Beta.
*   **Security:** Sanitize các superglobal đọc thô (`$_GET[pls_safe_mode]`, `$_SERVER[REMOTE_ADDR]` ở analytics, IP headers ở security).
*   **Refactor (DRY):**
    *   `PLS_Guardrail_Aware` trait — gom helper guardrail từ 4 module.
    *   `PLS_Util` — `is_safe_mode()` + `get_client_ip()` dùng chung.
    *   `PLS_Image_Converter` — gom phần GD encode WebP/AVIF dùng chung cho Media và Image Optimizer Pro (đặt ở `inc/lib/`, sẵn sàng tách plugin).

### 1.3.9 (2026-06-05) — *The Wizard & Pipeline Fix Update*
*   **Setup Wizard:**
    *   **Fix:** Sửa lỗi nạp script 2 lần gây nhảy bước; nạp tài nguyên đúng 1 lần qua `wp_print_scripts`.
    *   **Fix:** Server Check hiển thị PHP/Memory/WebP thật thay vì giá trị giả.
    *   **Fix:** Lưu đúng key settings (`webp_upload`, `schedule_cleanup`) khi áp dụng tối ưu.
    *   **Security:** Sanitize dữ liệu wizard theo whitelist key (`PLS_Settings_Schema`).
*   **Navigation:**
    *   **Fix:** Tách tab Analytics (`#tab-analytics`) và Security (`#tab-security`) rõ ràng; gộp Server vào tab DB & Server.
    *   **Fix:** Link từ Dashboard tới mọi tab hoạt động đúng (tab map dùng chung PHP/JS, không còn hardcode lệch).
*   **Architecture:**
    *   **New:** `PLS_Settings_Schema` — nguồn duy nhất cho settings key + tab map.
    *   **New:** `PLS_Html_Pipeline` — gộp các output buffer rải rác (CDN, Fonts, font-display, DOM strip, Page Cache store) thành một pipeline theo thứ tự ưu tiên xác định; mỗi transform fail-open (try/catch). Kill-switch `PLS_USE_LEGACY_BUFFER` và `?pls_safe_mode=1` để rollback. Page cache serve giữ fast-path ở `init` (trả sớm trước pipeline).
    *   **New:** Tự dọn disk page cache cũ hơn 12 giờ qua cron (`PLS_PAGE_CACHE_TTL`).
    *   **Chore:** Xóa file admin trùng lặp `inc/class-pls-admin.php`; khởi tạo Git versioning.

### 1.3.8 (2026-03-11) — *The LCP Throttle + Conflict Advisory + Settings Search Update*
*   **AJAX LCP Rate Limiting:**
    *   **New:** Added deterministic rate limiting for `pls_save_lcp` with threshold **10 requests / 10 minutes** per `IP + post_id + device` bucket.
    *   **New:** Returns structured HTTP `429` response with `code=pls_rate_limited`, user-safe message, and `retry_after` seconds.
    *   **Behavior:** Frontend remains silent for end users and logs `console.warn` for developers when throttled.
*   **Conflict Advisory (Guardrail UX):**
    *   **New:** Detects known optimization plugin overlaps for **Autoptimize** and **Asset CleanUp**.
    *   **New:** Shows advisory conflict warning in admin notice and detailed overlap table in Core settings.
    *   **Policy:** Advisory-only warnings, no automatic module disabling or settings mutation.
*   **Settings Search UX:**
    *   **New:** Added full-page Settings Search in dashboard settings to quickly find feature toggles by label, description, and section title.
    *   **New:** Includes no-results state, clear action, and deterministic tab switching when current tab has no matches.
*   **Security Continuity:**
    *   Existing nonce validation and payload sanitization/validation flows are preserved.

### 1.3.7 (2026-03-11) — *The Compatibility Guardrail Update*
*   **Compatibility Guardrail Layer (Core + Theme Focus):**
    *   **New:** Thêm lớp quyết định tập trung `allow / allow_with_adjustment / deny` cho các nhóm tối ưu nhạy cảm: Delay JS, Speculation/Prefetch, LCP learning, Page Cache, Asset Unload, Media output transform.
    *   **New:** Bổ sung hệ thống `Request Context` + `Rules` + `Decision Logging` để kiểm soát và debug tương thích.
    *   **New:** Hỗ trợ profile tương thích `Safe / Balanced / Aggressive` trong Core settings (mặc định `Balanced` cho cài mới).
    *   **New:** Thêm Advanced compatibility override và rule override theo từng feature (format `feature=allow|deny|adjust`).
*   **Security Hardening:**
    *   **Improve:** Siết bảo mật AJAX write endpoints: thêm nonce validation cho `pls_save_lcp` và `pls_save_perf_metrics`.
    *   **Improve:** Bổ sung sanitize/validate chặt hơn cho dữ liệu đầu vào (device, URL, metrics).
*   **Cron Consistency:**
    *   **Fix:** Đồng bộ scheduling/cleanup cho `pls_daily_cleanup_event` và `pls_daily_script_refresh`.
    *   **Fix:** Deactivation dọn đầy đủ các cron hook liên quan để tránh event mồ côi.
*   **Admin & Observability:**
    *   **New:** Dashboard hiển thị Guardrail Decision Logs và nút clear logs.
    *   **New:** Cài đặt log sampling rate và log retention cho guardrail logs.

### 1.3.6 (2026-02-09) — *The Performance Insights Update*
*   **Performance Analytics (RUM):**
    *   **New:** Chuyển đổi từ thống kê Traffic sang **Real-User Monitoring (RUM)** hiệu suất thực tế.
    *   **New:** Giao diện **Speed Gauges** (Đồng hồ tốc độ) trực quan cho 4 chỉ số quan trọng: **TTFB**, **LCP**, **CLS**, và **DOM Nodes**.
    *   **New:** Tự động thu thập dữ liệu hiệu suất từ trình duyệt của người dùng thật (với độ trễ bằng 0 nhờ `sendBeacon`).
    *   **New:** Hệ thống đánh giá **Health Score** dựa trên các ngưỡng chuẩn của Google Core Web Vitals.
    *   **New:** Đưa ra các gợi ý tối ưu (**Optimization Tips**) cá nhân hóa dựa trên dữ liệu hiệu suất thực tế của website.
*   **Database:**
    *   Nâng cấp cấu trúc bảng `wp_pls_analytics` để lưu trữ các chỉ số Core Web Vitals.

### 1.3.5 (2026-02-09) — *The Next-Gen Media Update*
*   **Media Pro Upgrade (AVIF Support):**
    *   **New:** Tích hợp định dạng **AVIF** vào module nén ảnh chuyên sâu (Media Pro). Hỗ trợ nén tốt hơn WebP 20-30%.
    *   **New:** Cho phép người dùng chủ động lựa chọn định dạng đích (**WebP** hoặc **AVIF**) khi tối ưu thư viện ảnh.
    *   **New:** Hỗ trợ thư viện **Imagick** để nén ảnh AVIF/WebP chất lượng cao (ưu tiên hơn GD).
*   **Smart Detection & UI:**
    *   **Improve:** Hiển thị chi tiết lý do server không hỗ trợ AVIF hoặc WebP (ví dụ: thiếu thư viện, phiên bản PHP cũ) ngay trên Dashboard.
    *   **New:** Thêm bộ lọc (**Filter**) theo định dạng AVIF trong danh sách quản lý ảnh.
    *   **UI:** Bổ sung Badge phân biệt trạng thái ảnh (**Original**, **WebP**, **AVIF**) trực quan trong danh sách.
*   **Optimization:**
    *   Tối ưu hóa logic Fallback: Tự động chuyển về WebP nếu AVIF không được hỗ trợ để đảm bảo ảnh luôn được tối ưu.

### 1.3.4 (2026-02-08) — *The Cache Evolution*
*   **Object Cache Bridge:**
    *   **New:** Giả lập Object Cache bằng file dành cho các host không hỗ trợ Redis/Memcached. Giúp giảm tải database bằng cách lưu trữ kết quả truy vấn vào file.
*   **Fragment Cache:**
    *   **New:** Cung cấp hàm helper `pls_fragment_cache()` để chủ động lưu trữ các khối HTML nặng (như Menu, Sidebar, Widget) vào bộ nhớ tạm.
*   **Cache Invalidation:**
    *   **Improve:** Tự động xóa Fragment Cache khi cập nhật bài viết hoặc Menu để đảm bảo nội dung luôn mới.
*   **Optimization:**
    *   Cập nhật logic dọn dẹp Database và tối ưu hóa hiệu suất tổng thể của hệ thống Cache.

### 1.3.3 (2026-02-08) — *The Performance Master*
*   **Speculative Loading (Prerender v1.0):**
    *   **New:** Chuyển đổi từ Prefetch sang **Full Prerendering** sử dụng Speculation Rules API. Tải trước và render toàn bộ trang trong nền để chuyển trang tức thì.
*   **WP-JSON (REST API) Cache:**
    *   **New:** Hỗ trợ lưu bộ nhớ tạm (Cache) cho các endpoint REST API tùy chỉnh bằng Transients. Giảm tải CPU đáng kể cho các site sử dụng nhiều AJAX/REST.
*   **DOM Health Heatmap:**
    *   **New:** Công cụ giám sát độ sâu và số lượng Node DOM trực quan ngay trên Admin Bar. Tự động nhận diện và liệt kê 5 khu vực "nặng" nhất trong HTML.
*   **Variable Fonts (Google Fonts v2):**
    *   **New:** Tự động chuyển đổi các yêu cầu Google Fonts v1 sang định dạng **Variable Fonts (v2)**. Gộp tất cả độ dày font (weights) vào 1 file duy nhất để giảm HTTP requests.
*   **DOM Smart Strip Pro:**
    *   **New:** Nâng cấp logic loại bỏ node trống và chú thích (HTML Comments) toàn trang thông qua Output Buffering.

### 1.3.2 (2026-02-08) — *The Core-Vital Update*
*   **Speculation Rules API:**
    *   **New:** Hỗ trợ **Prerendering** hiện đại cho trình duyệt Chrome 121+. Tải trước và render toàn bộ trang trong nền để chuyển trang ngay lập tức (vượt xa Instant Click).
*   **LCP Optimization Pro:**
    *   **Improve:** Tối ưu hóa thuộc tính `fetchpriority="high"` và `decoding="sync"` cho ảnh LCP tự động.
*   **Typography:**
    *   **New:** **Auto Font-Display: Swap** - Tự động quét và chèn `font-display: swap` vào tất cả các khai báo `@font-face` trong HTML để tránh lỗi "Ensure text remains visible during webfont load".
*   **DOM Health:**
    *   **New:** **DOM Smart Strip** - Tự động loại bỏ các thẻ `div` bọc thừa và container trống (thường do Elementor/Divi tạo ra) để giảm độ sâu và số lượng node DOM.
*   **Media Next-Gen:**
    *   **New:** **AVIF Support** - Hỗ trợ nén ảnh sang định dạng AVIF (nén tốt hơn WebP 20-30%) khi upload nếu server hỗ trợ PHP 8.1+ & GD AVIF.

### 1.3.1 (2026-02-08) — *The Polish Update*
*   **Smart Image Preload v1.1:**
    *   **New:** **Device-specific LCP** - Tự động nhận diện và lưu trữ ảnh LCP riêng biệt cho Mobile và Desktop (sử dụng Client-side Hint Cookie).
    *   **Logic:** Tăng độ chính xác khi tối ưu ảnh đầu trang cho người dùng di động so với máy tính để bàn.
*   **Asset Manager (Visual Tree):**
    *   **New:** **Script Manager Logic** - Hệ thống tự động ghi lại (capture) các script/style đang tải trên frontend.
    *   **New:** Hỗ trợ Admin vô hiệu hóa script theo handle một cách trực quan (Chuẩn bị cho giao diện Tree-view).
*   **Safe Mode:**
    *   **New:** Thêm tham số `?pls_safe_mode=1` để bỏ qua toàn bộ logic tối ưu của plugin, giúp debug lỗi nhanh chóng mà không cần tắt plugin.
*   **Optimization:**
    *   Cải thiện logic AJAX: Ghi đè meta cũ (`_pls_lcp_image_url`) sang định dạng mảng mới (`_pls_lcp_data`).

### 1.3.0 (2026-02-08) — *Experience Update*
*   **Frontend Optimization:**
    *   **New:** **Instant Click** - Tải trước trang ngay khi nhấn chuột xuống (`mousedown`), tăng tốc chuyển trang tức thì.
    *   **New:** **Smart Image Preload (Auto LCP)** - Tự động nhận diện ảnh LCP thực tế và thêm `fetchpriority="high"` cho lần truy cập sau.
    *   **New:** **Localize External Scripts** - Hỗ trợ lưu trữ script bên thứ ba cục bộ và tự động làm mới hàng ngày qua Cron Job.
*   **Media Optimization:**
    *   **New:** **Smart Alt Text** - Tự động điền Alt text thông minh, đánh số thứ tự cho nhiều ảnh trong một bài viết.
*   **Performance:**
    *   Tối ưu hóa AJAX LCP: Chỉ gửi dữ liệu khi thiếu meta và ưu tiên người dùng có quyền Quản trị.

### 1.2.7 (2026-02-01)
*   **Image Optimizer Pro:**
    *   **New:** Thêm tính năng phân trang (Pagination), tải 100 ảnh mỗi trang thay vì tải tất cả.
    *   **UI:** Thêm thanh điều hướng (Next/Prev) ở cả trên và dưới danh sách ảnh.
    *   **Fix:** Sửa lỗi logic bộ lọc (Filter) hoạt động không chính xác.
*   **Database Cleaner:**
    *   **New:** Thêm tính năng dọn dẹp **Pending Comments** (Bình luận chờ duyệt).

### 1.2.6 (2026-02-01)
*   **CSS Optimization (Smart Async CSS):**
    *   **New:** Thêm tính năng **Async CSS Handles** cho phép chỉ định file CSS cụ thể để load không đồng bộ (nhập tên handle, ví dụ: `flatsome-main`).
    *   **Benefit:** Giải quyết vấn đề "Reduce unused CSS" cho các file theme lớn mà không gây vỡ layout toàn trang.
    *   **Database Cleaner:** Thêm tính năng **Spam Comments** (Xóa bình luận spam) và **Trashed Posts** (Xóa bài viết trong thùng rác) vào bảng dọn dẹp thủ công.

### 1.2.5 (2026-02-01)
*   **Server Optimization:**
    *   **New:** Thêm tùy chọn **Add Browser Cache Rules** tự động thêm cấu hình cache vào `.htaccess`.
    *   **Benefit:** Khắc phục lỗi "Serve static assets with an efficient cache policy".
    *   **Fix:** Tăng độ ưu tiên của bộ lọc LCP lên cao nhất (`PHP_INT_MAX`) để tương thích tốt với Page Builder.
    *   **Fix:** Cải thiện regex xử lý thẻ ảnh self-closing (`<img ... />`).

### 1.2.4 (2026-02-01)
*   **LCP Optimization:**
    *   **New:** Tự động tối ưu hình ảnh LCP (Largest Contentful Paint).
    *   **Mechanism:** Tự động thêm `fetchpriority="high"` và `loading="eager"` cho ảnh đầu tiên.
    *   **Custom Selector:** Hỗ trợ nhập CSS Class/ID tùy chỉnh cho ảnh LCP.

### 1.2.3 (2026-02-01)
*   **Frontend Optimization:**
    *   **New:** Thêm tính năng **Preload Custom Fonts** (nhập URL font thủ công).
    *   **Fix:** Khắc phục lỗi "Avoid chaining critical requests" do font tải muộn.
*   **Localization:** Cập nhật file ngôn ngữ tiếng Việt.

### 1.2.2 (2026-02-01)
*   **Media Optimization (Major Update):**
    *   **New:** Lazyload Videos (YouTube/Vimeo facade).
    *   **New:** Adaptive Images (Hỗ trợ màn hình Retina/4K).
    *   **New:** Adaptive WebP (Sử dụng thẻ `<picture>`).
    *   **New:** Background Image CDN Rewrite.
    *   **New:** Lossy Compression (Nén ảnh chất lượng 60%).
*   **UX/UI:** Sắp xếp lại menu, gộp tab Media, tách Changelog.

### 1.2.0 (2026-02-01)
*   **Image Optimizer Pro:**
    *   **Fix:** Các lỗi scan, hiển thị danh sách, chọn ảnh và nút xử lý.
    *   **Fix:** Lỗi mất thumbnail sau khi convert WebP.
    *   **New:** Cảnh báo "File Missing".
*   **Localization:** Tiếng Việt 100%.

### 1.1.2 (2026-01-31)
*   **Dashboard:** Giao diện Command Center mới.
*   **Setup Wizard:** Trình hướng dẫn cài đặt thông minh.
*   **Critical CSS:** Module tạo Critical CSS cơ bản.
*   **Local Analytics:** Thống kê truy cập nhẹ (Pageviews/Visitors).
*   **Database:** Thêm Scheduler và Deep Clean.

### 1.1.1 (2026-01-31)
*   **Cache:** Module Disk Page Cache (HTML Static Cache).
*   **Feature:** Auto clear cache, Admin bar clear button.

### 1.1.0 (2026-01-31)
*   **Script Manager:** Hỗ trợ Wildcard (`*`) và Regex.
*   **Frontend:** Delay JS (`passive: true`, Sequential Loading).
*   **Image Optimizer:** Kiểm tra môi trường server.

---

## ❓ Câu hỏi thường gặp (FAQ)

<details>
<summary><strong>Bật tối ưu mạnh có làm vỡ giao diện không?</strong></summary>

Plugin có lớp **Compatibility Guardrail** ra quyết định `allow/adjust/deny` theo từng request, mỗi transform đều **fail-open** (lỗi thì bỏ qua, không làm hỏng trang). Nếu vẫn gặp sự cố, dùng `?pls_safe_mode=1` để tắt mọi tối ưu ngay lập tức, hoặc hạ profile về **Safe/Balanced**.
</details>

<details>
<summary><strong>Tôi cần nén ảnh hàng loạt thì sao?</strong></summary>

Tính năng batch convert đã tách thành plugin riêng **[PLS Image Optimizer](https://github.com/letruongpha/pls-image-optimizer)**. Cài thêm plugin đó; số liệu thống kê dùng chung liền mạch với plugin này.
</details>

<details>
<summary><strong>Có tương thích với Elementor / Divi / Flatsome / WooCommerce không?</strong></summary>

Có. Có module WooCommerce riêng, profile tương thích, DOM Smart Strip xử lý container thừa của page builder, và Conflict Advisory phát hiện trùng lặp với Autoptimize / Asset CleanUp.
</details>

<details>
<summary><strong>Plugin có gửi dữ liệu ra ngoài không?</strong></summary>

Không. Analytics là **Real-User Monitoring nội bộ** — dữ liệu lưu trong bảng `wp_pls_analytics` của chính bạn, không gửi đi đâu.
</details>

<details>
<summary><strong>Làm sao rollback nếu update gây lỗi?</strong></summary>

Dùng kill-switch `PLS_USE_LEGACY_BUFFER` (quay về buffer cũ) hoặc `?pls_safe_mode=1` (bỏ qua tối ưu). Cron tự dọn page cache cũ nên không lo cache "kẹt".
</details>

---

## 🌍 Tổng quan (English Summary)

**PLS Optimize Performance** is a comprehensive, **module-based** WordPress performance plugin by [Pha Le Solution](https://phalesolution.com), built on a *"Lean · Focused"* philosophy. Each optimization group (Core, Frontend, Media, Cache, Database, Server, Security, Fonts, WooCommerce…) is an independent, toggleable module.

**Highlights:**
- **15+ independent modules** with a unified, fail-open **HTML Pipeline**
- **Compatibility Guardrail** — per-request `allow / adjust / deny` decisions with Safe/Balanced/Aggressive profiles + one-click Safe Mode
- **Core Web Vitals optimization** — Smart LCP preload, Instant Click, Speculation Rules prerender, Delay JS, DOM Smart Strip
- **Next-gen media** — automatic WebP/AVIF on upload, adaptive images, auto-alt, anti-CLS dimensions
- **Caching** — disk page cache (TTFB < 200ms), REST/Fragment cache, auto cleanup
- **Real-User Monitoring (RUM)** — real TTFB/LCP/CLS/DOM metrics, Speed Gauges, Health Score
- **Security & DB** — XML-RPC/REST hardening, brute-force limiting, performance indexing, database cleaner
- **i18n-ready** — Vietnamese + English, locale auto-detection

**Requirements:** WordPress 5.0+, PHP 7.4+ (8.1+ recommended for AVIF), GD or Imagick.

---

## 📦 Yêu Cầu Hệ Thống

| Thành phần | Yêu cầu |
|------------|---------|
| **WordPress** | 5.0 trở lên |
| **PHP** | 7.4 trở lên (khuyến nghị **8.1+** cho AVIF) |
| **Thư viện ảnh** | **GD Library** (WebP) hoặc **Imagick** |
| **AVIF** | PHP 8.1+ kèm GD hỗ trợ AVIF, **hoặc** Imagick build kèm `libavif` (ImageMagick 7.0.10-25+) |

---

## 📄 Giấy phép

Plugin được phát hành theo giấy phép **[GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html)**.

---

<div align="center">

## 👨‍💻 Tác giả

### **Pha Le Solution**

🌐 [phalesolution.com](https://phalesolution.com)

*Giải pháp WordPress & tối ưu hiệu năng website chuyên nghiệp*

**Hệ sinh thái plugin:**
[PLS Optimize Performance](https://github.com/letruongpha/pls-optimize-performance) · [PLS Image Optimizer](https://github.com/letruongpha/pls-image-optimizer)

---

⭐ **Nếu plugin hữu ích, hãy để lại một Star trên GitHub để ủng hộ chúng tôi!** ⭐

Made with ❤️ by Pha Le Solution

</div>

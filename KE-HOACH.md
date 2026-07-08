# Babyshop — Kế hoạch kiến trúc & lộ trình

Website Mẹ & Bé (bán đồ trẻ em). Nguồn yêu cầu: `chuc-nang.txt.txt` (8 phần).

## 1. Tech stack (đã chốt)

| Lớp | Công nghệ | Lý do |
|-----|-----------|-------|
| Ngôn ngữ/Framework | **PHP 8.3 + Laravel 11** | Theo yêu cầu |
| CSDL | **MySQL 8** | Theo yêu cầu |
| Frontend (storefront) | **Blade + Tailwind CSS + Alpine.js + Vite** | Render server-side, Alpine lo tương tác nhẹ (mini-cart, autocomplete) |
| Admin panel | **Filament 3** | Rút ngắn 80% thời gian dựng CRUD quản trị (sản phẩm, kho, đơn, báo cáo) |
| Auth khách | **Laravel Breeze** (email/mật khẩu) + **Socialite** (Google/Facebook) + **OTP SMS** | |
| Search/autocomplete | **Laravel Scout** (driver database → Meilisearch khi cần) | |
| Queue + lịch | **Laravel Queue + Scheduler (cron)** | Email tự động, chiến dịch sinh nhật, giỏ bỏ quên |
| Cache/Queue driver | database (dev) → **Redis** (prod) | |
| Thanh toán | VNPay / Momo / ZaloPay (adapter, cần merchant key) | Phần 1.2 |
| Vận chuyển | GHN / GHTK / Viettel Post (adapter, cần API key) | Phần 2.2 |
| Email | Laravel Mail + Mailable (queued), SMTP/Mailgun | Phần 7 |
| AI Chatbot | **Claude API** + RAG trên Blog | Phần 8 (giai đoạn cuối) |

> Nguyên tắc: những phần cần **tài khoản/khóa bên thứ ba** (payment gateway, hãng ship, SMS OTP, AI) sẽ được thiết kế dưới dạng **interface/adapter có bản mock** để chạy được ngay, cắm key thật sau.

## 2. Bản đồ chức năng → module

- **P1 Frontend KH**: catalog + bộ lọc + autocomplete, danh mục đa cấp, giỏ + mini-cart, guest checkout, phương thức thanh toán, phí ship, tài khoản + sổ địa chỉ, theo dõi đơn, lịch sử + mua lại.
- **P2 Admin**: sản phẩm + biến thể, tồn kho + cảnh báo, nhà cung cấp + thương hiệu, xử lý đơn + in phiếu, tích hợp ship, báo cáo doanh thu.
- **P3 Đặc thù**: size guide, hồ sơ bé + gợi ý theo giai đoạn, subscription, blog SEO, wishlist/registry.
- **P4 Khuyến mãi**: cart rules, flash sale, combo, gift card, affiliate/referral.
- **P5 Loyalty**: tích điểm, tiêu điểm, phân hạng.
- **P6 Automation**: sinh nhật bé/mẹ, chiến dịch mùa lễ, cột mốc của bé.
- **P7 Email tự động**: abandoned cart, post-purchase, restock reminder, newsletter.
- **P8 AI Chatbot**: tư vấn size/sản phẩm, hỏi đáp, tra cứu đơn, gắn tag hành vi.

## 3. Lộ trình theo giai đoạn (ưu tiên giá trị lõi trước)

- **Giai đoạn 0 — Setup**: dự án Laravel, kết nối MySQL, Tailwind/Vite, Filament, layout & auth cơ bản, seed dữ liệu mẫu.
- **Giai đoạn 1 — Thương mại lõi (MVP)** ⟵ *bắt đầu tại đây*
  - Danh mục đa cấp, Thương hiệu, Nhà cung cấp
  - Sản phẩm + biến thể + tồn kho + cảnh báo ngưỡng
  - Trang danh sách + bộ lọc (tuổi/giới tính/brand/giá/size) + tìm kiếm autocomplete
  - Trang chi tiết sản phẩm
  - Giỏ hàng + mini-cart
  - Guest checkout + sổ địa chỉ + phí ship (mock) + COD
  - Tài khoản khách, theo dõi đơn, lịch sử + mua lại
  - Admin (Filament): CRUD sản phẩm/biến thể/danh mục/brand/NCC, quản lý đơn, in phiếu, báo cáo doanh thu cơ bản
- **Giai đoạn 2** ✅ *(đã xong)* — Size guide, Baby profile + gợi ý theo giai đoạn, Wishlist/Registry (chia sẻ qua token), Blog SEO (og tags + JSON-LD). Admin Filament: Size guide, Bài viết, Danh mục blog.
- **Giai đoạn 3** ✅ *(đã xong)* — Cart rules + mã giảm giá (CartPricingService), flash sale (đếm ngược, ghi đè giá), combo (phân bổ giá vào giỏ), gift card (trừ số dư khi checkout), affiliate/referral (?ref → hoa hồng), subscription (giao định kỳ). Admin Filament: Promotion, FlashSale, Combo, GiftCard, Affiliate, Subscription.
- **Giai đoạn 4** ✅ *(đã xong)* — Loyalty: tích điểm (tự cộng khi đơn `delivered`, nhân hệ số hạng), tiêu điểm (giảm giá ở checkout), phân hạng thành viên theo điểm tích lũy (Đồng/Bạc/Vàng/Kim cương). `LoyaltyService` + OrderObserver. Admin Filament: Hạng thành viên.
- **Giai đoạn 5** ✅ *(đã xong)* — Queue (database) + Scheduler (`routes/console.php`). Email queued: xác nhận đơn, giỏ bỏ quên (`cart:abandoned`/hourly), sinh nhật bé + tặng coupon (`babies:birthday`/daily), báo hàng-về (observer biến thể), bản tin (admin soạn & gửi). Xử lý đơn định kỳ (`subscriptions:process`/daily). Form đăng ký bản tin ở footer, "báo khi có hàng" ở trang SP. Admin Filament: Bản tin, Người đăng ký.
  - **Chạy nền khi dev:** `php artisan schedule:work` (cron) và/hoặc `php artisan queue:work` (xử lý email). MAIL_MAILER=log nên email ghi vào `storage/logs/laravel.log`.
- **Giai đoạn 6** ✅ *(đã xong — adapter + mock chạy ngay, cắm khóa thật sau)* — Thanh toán (interface `PaymentGateway`: COD, Mock, VNPay ký HMAC-SHA512; `PaymentManager` chọn cổng; checkout redirect → cổng → callback đánh dấu `paid`). Vận chuyển (adapter GHN/GHTK, admin "Tạo vận đơn" → mã tracking). OTP SMS (`SmsSender` mock ghi log, `OtpService`, đăng nhập bằng SĐT). Social login (Google/Facebook, mock-mode; cắm Socialite + khóa để dùng thật). Khóa cấu hình trong `config/services.php`.
- **Giai đoạn 7** ✅ *(đã xong — adapter + mock chạy ngay, cắm ANTHROPIC_API_KEY để dùng Claude thật)* — AI Chatbot: interface `ChatbotAssistant` (MockAssistant heuristic / ClaudeAssistant gọi `claude-opus-4-8`), `KnowledgeService` (RAG blog theo từ khóa + tìm sản phẩm + tra đơn + nhận diện ý định), widget chat nổi trên storefront, lưu hội thoại + gắn tag hành vi, admin Filament xem hội thoại. Khóa ở `config/services.php` (services.anthropic).

## 4. Mô hình dữ liệu lõi (Giai đoạn 1)

users, addresses, categories(nested set/parent_id), brands, suppliers,
products, product_variants(sku, price, stock, attributes), product_images,
attributes / attribute_values (tuổi, giới tính, size, màu...),
carts, cart_items, orders, order_items, order_status_histories,
shipping_methods, payment_methods, invoices.

(Các bảng cho baby_profiles, wishlists, blog_posts, promotions, gift_cards,
loyalty_points, subscriptions, affiliates... thêm ở các giai đoạn sau.)

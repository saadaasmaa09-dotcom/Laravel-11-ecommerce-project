| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| An unauthenticated GET endpoint publicly executes a database-writing product-generation operation. | `routes/api.php:14`, `app/Http/Controllers/ProductGenerater.php:20-52` | Critical | Restrict this endpoint to an authenticated, authorized administrative route; use POST and add throttling and validation. |
| Account restoration accepts an arbitrary user ID on a guest route without authentication or proof of account ownership. | `routes/web.php:64`, `app/Http/Controllers/front/AuthController.php:251-265` | Critical | Require the account holder to prove identity (password or signed/expiring recovery link), and restore only the authenticated or verified account. |
| Order detail items are queried by the requested order ID without verifying that the ID belongs to the authenticated user. | `app/Http/Controllers/front/ProfileController.php:123-125` | High | Resolve both order and its items from the ownership-constrained order, for example `OrderItem::whereBelongsTo($order)->get()` after `findOrFail` with `user_id` constraint. |
| Product descriptions are rendered with unescaped Blade output, allowing stored HTML/JavaScript to execute in customer browsers if product content is not strictly sanitized. | `resources/views/front/pages/single-product.blade.php:167` | High | Render untrusted descriptions with `{{ }}` or sanitize trusted rich HTML server-side with an allow-listed HTML purifier before storage/rendering. |
| Checkout performs stock checks and order/item creation as separate operations without a database transaction or row locks, permitting overselling under concurrent checkouts. | `app/Http/Controllers/front/CheckoutController.php:138-228` | High | Wrap stock validation, order creation, item creation, and stock decrement in a transaction; lock product rows and recheck stock inside the transaction. |
| Cart quantity comes directly from request input without validation or integer bounds. | `app/Http/Controllers/front/CartController.php:44-50` | High | Validate `quantity` as an integer within 1 and the available stock limit before adding or updating the cart. |
| Stripe secrets and publishable keys are read directly with `env()` outside configuration files. | `app/Http/Controllers/front/CheckoutController.php:174`, `resources/views/front/pages/checkout.blade.php:172` | Medium | Add Stripe values to `config/services.php` and read them through `config('services.stripe.secret')` and `config('services.stripe.key')`. |
| Gemini API credentials are read directly from `env()` inside application code instead of configuration. | `app/Services/GeminiService.php:16` | Medium | Configure the key in `config/services.php` and read it with `config('services.gemini.api_key')`. |
| Application debug mode defaults to enabled when `APP_DEBUG` is absent. | `config/app.php:42` | High | Default this to `false` in configuration and set `APP_DEBUG=false` for deployed environments. |
| Customer logout is implemented as a GET route, allowing state-changing logout through a cross-site link. | `routes/web.php:78`, `app/Http/Controllers/front/AuthController.php:167-175` | Medium | Use a POST logout route and include `@csrf` in the logout form. |
| Front-end review update routing points to `ReviewController::update`, but that controller has no `update` method. | `routes/web.php:52`, `app/Http/Controllers/front/ReviewController.php:12-64` | Medium | Implement and validate `update()` or change the route to a working authorized update action. |
| Review data only validates presence and has no integer/range constraints or product existence check. | `app/Http/Controllers/front/ReviewController.php:15-18`, `app/Http/Controllers/front/ReviewController.php:27-38` | Medium | Require `rating` between 1 and 5 and `product_id` to exist; verify the authenticated user may review that product and enforce duplicate rules. |
| A nonexistent product slug is dereferenced after `first()` instead of returning a 404. | `app/Http/Controllers/front/ShopController.php:57-61` | Medium | Use `firstOrFail()` or `findOrFail()` and return the framework's 404 response. |
| Product gallery deletion resolves every gallery image ID globally and can delete an image belonging to a different product. | `app/Http/Controllers/admin/ProductController.php:298-304` | High | Scope each image lookup to the product: `ProductImage::where('product_id', $product->id)->findOrFail($imageId)`. |

## التحقق اليدوي والتفكير النقدي (Task 4)

بعد مقارنة التقرير بالكود الفعلي في المشروع:
- **المشاكل المؤكدة ذات الأولوية:** ثغرة `routes/api.php:14`،
  وثغرة `ProfileController.php:123-125`، وغياب الـ Transaction في
  `CheckoutController.php` كلها موجودة فعلاً في الأسطر المحددة.
- **نتيجة مبالغ فيها (Overstatement):** صُنّف `config/app.php:42`
  (`'debug' => (bool) env('APP_DEBUG', true)`) كـ `High`. عند فحص
  ملف `.env` وجدت أن `APP_DEBUG=true` مضبوطة عمداً للتطوير المحلي
  على XAMPP؛ لذا خطورتها الفعلية هي `Medium` في بيئة الإنتاج فقط
  إذا نُسي ملف `.env`.
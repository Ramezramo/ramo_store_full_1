@php
  $timelineLocale = session('locale', 'en');
  $timelineNextLocale = $timelineLocale === 'ar' ? 'en' : 'ar';
  $timelineSwitchLabel = $timelineNextLocale === 'ar' ? 'AR' : 'EN';
  $timelineSwitchTitle = $timelineNextLocale === 'ar' ? 'Switch to Arabic Timeline' : 'Switch to English Timeline';
  $headerIsArabic = $timelineLocale === 'ar';
  $headerHomeLabel = $headerIsArabic ? 'الرئيسية' : 'Home';
  $headerShopLabel = $headerIsArabic ? 'تسوّق' : 'Shop';
  $headerOffersLabel = $headerIsArabic ? 'العروض والكوبونات' : 'Offers & Coupons';
  $headerTrackOrderLabel = $headerIsArabic ? 'تتبّع طلبك' : 'Track Order';
  $headerSearchActionLabel = $headerIsArabic ? 'بحث' : 'Search';
  $headerAdminPanelLabel = $headerIsArabic ? 'لوحة التحكم' : 'Admin Panel';
  $headerWishlistLabel = $headerIsArabic ? 'المفضلة' : 'Wishlist';
  $headerCartLabel = $headerIsArabic ? 'السلة' : 'Cart';
  $headerNotificationsLabel = $headerIsArabic ? 'الإشعارات' : 'Notifications';
  $mobileMenuLabel = $headerIsArabic ? 'القائمة' : 'Menu';
  $mobileSearchPlaceholder = $headerIsArabic ? 'دوّر على منتجات…' : 'What are you looking for?';
  $mobileSearchActionLabel = $headerIsArabic ? 'بحث' : 'Search products';
  $mobileHomeLabel = $headerIsArabic ? 'الرئيسية' : 'Home';
  $mobileShopLabel = $headerIsArabic ? 'تسوّق' : 'Shop';
  $mobileOffersLabel = $headerIsArabic ? 'العروض والكوبونات' : 'Offers & Coupons';
  $mobileCartLabel = $headerIsArabic ? 'السلة' : 'Cart';
  $mobileWishlistLabel = $headerIsArabic ? 'المفضلة' : 'Wishlist';
  $mobileTrackOrderLabel = $headerIsArabic ? 'تتبّع طلبك' : 'Track Order';
  $mobileAccountLabel = $headerIsArabic ? 'حسابي' : 'Account';
  $mobileMyOrdersLabel = $headerIsArabic ? 'طلباتي' : 'My Orders';
  $mobileAdminPanelLabel = $headerIsArabic ? 'لوحة التحكم' : 'Admin Panel';
  $mobileSignInLabel = $headerIsArabic ? 'سجّل دخول' : 'Sign In';
  $mobileRegisterLabel = $headerIsArabic ? 'إنشاء حساب' : 'Register';
  $mobileSignOutLabel = $headerIsArabic ? 'تسجيل الخروج' : 'Sign Out';
  $headerProfileLabel = $headerIsArabic ? 'حسابي' : 'Profile';
  $headerMyOrdersLabel = $headerIsArabic ? 'طلباتي' : 'My Orders';
  $headerSignInLabel = $headerIsArabic ? 'سجّل دخول' : 'Sign In';
  $headerSignOutLabel = $headerIsArabic ? 'تسجيل الخروج' : 'Sign Out';
  $storefrontNoIndex = request()->is([
    'checkout', 'checkout/*', 'order-success/*', 'account', 'account/*',
    'cart', 'wishlist', 'login', 'register', 'forgot-password', 'reset-password',
    'my-order', 'track', 'auth/*',
  ]);
  // Keep the customer bottom navigation available on login so mobile users can
  // move between the storefront sections. Credential-heavy registration, reset,
  // and OTP flows still suppress it while the keyboard is open.
  $suppressMobileNav = request()->is([
    'register', 'forgot-password', 'reset-password', 'auth/*',
  ]);
  $isAccountPage = request()->is(['account', 'account/*']);
  $isLoginPage = request()->routeIs('login');
  $catalogKeepAlive = !request()->is(['login', 'register', 'auth/*', 'logout', 'checkout', 'checkout/*', 'order-success/*', 'forgot-password', 'reset-password', 'email/*'])
    && !request()->routeIs('vendor.products.preview', 'admin.products.preview')
    && !request()->has('tl_preview') && !request()->has('tl_solo')
    && !(request()->routeIs('home', 'shop') && count(request()->query()) > 0);
@endphp
<!DOCTYPE html>
<html lang="{{ $timelineLocale }}" dir="{{ $headerIsArabic ? 'rtl' : 'ltr' }}" @class(['catalog-page' => request()->routeIs('home', 'shop')])>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
<link rel="icon" type="image/png" sizes="256x256" href="{{ asset('favicon.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
<meta name="theme-color" content="#111111">
@if($catalogKeepAlive)
<meta name="catalog-session" content="{{ hash_hmac('sha256', (string) session()->token(), (string) config('app.key')) }}">
<script>if (window === window.top) document.documentElement.classList.add('catalog-keep-alive');</script>
<script src="{{ asset('js/product-image-loading.js') }}?v={{ filemtime(public_path('js/product-image-loading.js')) }}" defer></script>
<script src="{{ asset('js/catalog-navigation.js') }}?v={{ filemtime(public_path('js/catalog-navigation.js')) }}" defer></script>
@endif
<meta name="robots" content="@yield('meta_robots', $storefrontNoIndex ? 'noindex,nofollow' : 'index,follow')">
<link rel="canonical" href="@yield('canonical', url()->current())">
<title>@yield('title', $headerIsArabic ? 'رامو ستور' : 'Ramo Store') — {{ $headerIsArabic ? 'موضة وأكثر' : 'Fashion & More' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"></noscript>
<style id="storefront-layout-css">
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --c-bg:#ffffff;--c-white:#fff;--c-dark:#111;--c-mid:#6e6e6e;--c-light:#ececec;
  --c-accent:#111;--c-accent-h:#333;--c-tag:#f6f6f4;--c-orange:#e85d26;
  --radius:8px;--radius-lg:14px;--shadow:0 1px 3px rgba(0,0,0,.04);--shadow-md:0 12px 32px rgba(0,0,0,.08);
  --page-max:1320px;
}
html{overflow-x:hidden;width:100%}
body{font-family:'Inter',sans-serif;background:var(--c-bg);color:var(--c-dark);font-size:15px;line-height:1.65;min-height:100vh;display:flex;flex-direction:column;overflow-x:hidden;width:100%;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
img{max-width:100%;display:block}
button{cursor:pointer;font-family:inherit}

/* ── NAV ── */
.nav{background:rgba(255,255,255,.92);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border-bottom:1px solid var(--c-light);position:sticky;top:0;z-index:500}
.nav-inner{max-width:var(--page-max);margin:auto;padding:0 24px;height:72px;display:flex;align-items:center;gap:20px}
.nav-logo{font-size:19px;font-weight:700;letter-spacing:.3px;color:var(--c-dark);white-space:nowrap;flex-shrink:0;text-transform:uppercase}
.nav-logo span{color:var(--c-orange)}
.nav-links{display:flex;gap:2px}
.nav-links a{padding:7px 13px;border-radius:8px;font-size:13.5px;font-weight:500;color:var(--c-mid);transition:all .15s;white-space:nowrap}
.nav-links a:hover,.nav-links a.active{background:var(--c-tag);color:var(--c-dark)}
.nav-search{flex:1;min-width:0;max-width:480px}
.nav-search form{display:flex;align-items:center;background:var(--c-bg);border:1.5px solid var(--c-light);border-radius:50px;overflow:hidden;transition:border-color .18s,box-shadow .18s;padding-left:14px;gap:4px}
.nav-search form:focus-within{border-color:#999;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,.07)}
.nav-search-icon{color:var(--c-mid);flex-shrink:0;pointer-events:none}
.nav-search input{flex:1;min-width:0;padding:9px 4px;background:none;border:none;outline:none;font-size:13.5px;color:var(--c-dark)}
.nav-search input::placeholder{color:var(--c-mid)}
.nav-search button{display:flex;align-items:center;justify-content:center;width:36px;height:36px;margin:3px;border-radius:50px;background:var(--c-dark);border:none;color:#fff;cursor:pointer;flex-shrink:0;transition:background .15s}
.nav-search button:hover{background:#333}
.nav-actions{display:flex;align-items:center;gap:4px;flex-shrink:0}
.nav-language-btn{display:inline-flex;align-items:center;justify-content:center;min-width:42px;height:34px;padding:0 9px;border:1.5px solid var(--c-light);border-radius:9px;background:#fff;color:var(--c-dark);font-size:11px;font-weight:800;letter-spacing:.55px;line-height:1;text-decoration:none;transition:background .15s,border-color .15s,color .15s;white-space:nowrap}
.nav-language-btn:hover,.nav-language-btn:focus-visible{background:var(--c-tag);border-color:#bcbcbc;color:var(--c-orange);outline:none}
.nav-icon-btn{position:relative;width:40px;height:40px;border-radius:12px;border:1px solid transparent;background:transparent;display:flex;align-items:center;justify-content:center;color:var(--c-mid);cursor:pointer;text-decoration:none;transition:background .18s,border-color .18s,color .18s,transform .18s}
.nav-action-icon{width:19px;height:19px;display:block}
.nav-notifications-top svg{width:20px;height:20px}
.nav-notifications-badge[hidden]{display:none!important}
@media(max-width:768px){.nav-actions .nav-notifications-top{display:none}}
#mob-nav .nav-notifications-badge{right:auto;inset-inline-end:clamp(6px,3vw,14px)}
#mob-nav .nav-notifications-label{max-inline-size:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

.nav-icon-btn:hover,.nav-icon-btn:focus-visible{background:var(--c-tag);border-color:var(--c-light);color:var(--c-dark);outline:none;transform:translateY(-1px)}
.nav-icon-btn:focus-visible{box-shadow:0 0 0 3px rgba(232,93,38,.16)}
.nav-wishlist-icon{stroke-width:1.7}.nav-offers-icon{stroke-width:1.8}
.nav-badge{position:absolute;top:4px;right:4px;background:var(--c-orange);color:#fff;font-size:9px;font-weight:800;min-width:16px;height:16px;border-radius:50px;display:flex;align-items:center;justify-content:center;padding:0 3px;line-height:1}
.nav-user-btn{display:flex;align-items:center;gap:6px;padding:7px 12px;border-radius:8px;font-size:13px;font-weight:600;color:var(--c-mid);background:none;border:none;white-space:nowrap;cursor:pointer;text-decoration:none;transition:all .15s}
.nav-user-btn:hover{background:var(--c-tag);color:var(--c-dark)}
.nav-portal{position:relative;display:inline-flex}
.nav-dashboard-btn{display:flex;align-items:center;gap:5px;padding:7px 12px;border-radius:8px;font-size:12px;font-weight:700;color:#fff;background:var(--c-dark);border:none;white-space:nowrap;cursor:pointer;text-decoration:none;transition:all .15s;user-select:none}
.nav-dashboard-btn:hover{background:#333}
.nav-dashboard-btn .caret{margin-left:2px;transition:transform .2s}
.nav-portal.open .caret{transform:rotate(180deg)}
.nav-dashboard-vendor{background:var(--c-orange)}
.nav-dashboard-vendor:hover{background:#d44f1a}
.nav-portal-dropdown{position:absolute;top:calc(100% + 8px);right:0;min-width:168px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.13);padding:6px;z-index:200;visibility:hidden;opacity:0;transform:translateY(-4px) scale(.98);transform-origin:top right;transition:opacity .18s ease,transform .18s ease,visibility 0s .18s}
.nav-portal.open .nav-portal-dropdown{visibility:visible;opacity:1;transform:translateY(0) scale(1);transition:opacity .18s ease,transform .18s ease,visibility 0s 0s}
.nav-portal-item{display:flex;align-items:center;gap:9px;padding:9px 12px;border-radius:7px;font-size:13px;font-weight:600;color:#374151;text-decoration:none;transition:.12s;width:100%;background:none;border:none;cursor:pointer;text-align:left;white-space:nowrap}
.nav-portal-item:hover{background:#f5f5f2;color:#111}
.nav-portal-item.danger{color:#dc2626}
.nav-portal-item.danger:hover{background:#fef2f2;color:#dc2626}
.nav-portal-divider{border:none;border-top:1px solid #f0f0ec;margin:4px 0}

	/* Arabic mode mirrors only the shared storefront header. */
	.nav--rtl{direction:rtl}
	.nav--rtl .nav-logo{direction:ltr;unicode-bidi:isolate}
	.nav--rtl .nav-search form{padding-left:0;padding-right:14px}
	.nav--rtl .nav-search input{direction:rtl;text-align:right}
	.nav--rtl .nav-search button svg{transform:scaleX(-1)}
	.nav--rtl .nav-dashboard-btn .caret{margin-left:0;margin-right:2px}
	.nav--rtl .nav-portal-dropdown{right:auto !important;left:0 !important;transform-origin:top left}
	.nav--rtl .nav-portal-item{text-align:right}

	/* ── PAGE ── */
.page{flex:1;max-width:var(--page-max);margin:auto;width:100%;padding:48px 24px 80px}

/* ── HERO ── */
.hero{background:var(--c-dark);border-radius:var(--radius-lg);padding:96px 64px;margin-bottom:80px;display:flex;align-items:center;justify-content:space-between;overflow:hidden;position:relative;min-height:380px}
.hero-text{position:relative;z-index:1;max-width:560px}
.hero-eyebrow{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:3px;color:rgba(255,255,255,.5);margin-bottom:20px}
.hero-title{font-size:52px;font-weight:700;color:#fff;line-height:1.1;margin-bottom:22px;letter-spacing:-1.5px}
.hero-sub{font-size:16px;color:rgba(255,255,255,.6);margin-bottom:36px;line-height:1.7;font-weight:300}
.btn{display:inline-flex;align-items:center;gap:8px;padding:14px 32px;border-radius:var(--radius);font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:1px;border:1.5px solid transparent;transition:all .2s;cursor:pointer}
.btn-white{background:#fff;color:#111}
.btn-white:hover{background:#eee;transform:translateY(-1px)}
.btn-dark{background:var(--c-dark);color:#fff}
.btn-dark:hover{background:var(--c-accent-h);transform:translateY(-1px)}
.btn-outline{background:transparent;border:1.5px solid var(--c-light);color:var(--c-dark)}
.btn-outline:hover{border-color:var(--c-dark);background:var(--c-tag)}

/* ── SECTION HEADERS ── */
.sec-head{display:flex;align-items:baseline;justify-content:space-between;margin-bottom:28px}
.sec-title{font-size:24px;font-weight:700;letter-spacing:-.5px}
.sec-link{font-size:12.5px;color:var(--c-mid);font-weight:600;text-transform:uppercase;letter-spacing:.6px}
.sec-link:hover{color:var(--c-dark)}

/* ── CATEGORY CHIPS ── */
.cat-grid{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:64px}
.cat-chip{display:flex;align-items:center;gap:10px;background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius);padding:11px 22px;font-size:13px;font-weight:600;transition:all .18s;white-space:nowrap}
.cat-chip:hover{border-color:var(--c-dark);background:var(--c-dark);color:#fff}

/* ── PRODUCT GRID ── */
.product-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:20px;align-items:start}
.product-grid.cols-4{grid-template-columns:repeat(4,1fr)}
.product-card{background:transparent;border-radius:0;overflow:hidden;border:0;box-shadow:none;display:flex;flex-direction:column}
.product-card:hover{box-shadow:none;transform:none}
.product-card-img{aspect-ratio:4/5;background:#fafafa;overflow:hidden;position:relative;display:block}
.product-card-img img{width:100%;height:100%;object-fit:cover;transition:transform .35s}
.product-card:hover .product-card-img img{transform:scale(1.05)}
.product-card-img .badge-sale{position:absolute;top:10px;left:10px;background:var(--c-orange);color:#fff;font-size:10px;font-weight:700;padding:3px 8px;border-radius:50px;z-index:1}
.product-card-img .badge-flash{background:linear-gradient(135deg,#e85d26,#f59e0b);animation:flash-pulse 1.8s ease-in-out infinite}
@keyframes flash-pulse{0%,100%{box-shadow:0 0 0 0 rgba(232,93,38,.5)}50%{box-shadow:0 0 0 5px rgba(232,93,38,0)}}
/* Cart loading overlay */
.cart-loading-overlay{position:fixed;inset:0;background:rgba(255,255,255,.55);display:none;align-items:center;justify-content:center;z-index:9999;backdrop-filter:blur(1px)}
.cart-loading-overlay.active{display:flex}
.cart-spinner{width:38px;height:38px;border:3.5px solid rgba(0,0,0,.12);border-top-color:var(--c-dark,#111);border-radius:50%;animation:cart-spin .7s linear infinite}
@keyframes cart-spin{to{transform:rotate(360deg)}}
.wish-btn{position:absolute;top:10px;right:10px;width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.9);border:none;font-size:16px;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .15s;z-index:1}
.wish-btn:hover{background:#fff;transform:scale(1.1)}
.wish-btn.wished{color:var(--c-orange)}
.placeholder{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:48px;color:var(--c-light)}
.product-card-body{padding:14px 4px 4px;display:flex;flex-direction:column;gap:5px}
.product-card-name{font-size:13px;font-weight:500;color:var(--c-dark);line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.product-card-price{display:flex;align-items:center;gap:6px;padding-top:4px;flex-wrap:wrap;row-gap:2px}
.price-main{font-size:14px;font-weight:600;color:var(--c-dark);white-space:nowrap}
.price-old{font-size:12.5px;color:#aaa;text-decoration:line-through;white-space:nowrap}
.price-main.sale{color:var(--c-orange)}
.card-add-btn{margin-top:12px;padding:10px 14px;background:var(--c-dark);color:#fff;border:none;border-radius:var(--radius);font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;width:100%;transition:all .2s}
.card-add-btn:hover{background:var(--c-accent-h)}
.card-details-btn{display:block;margin-top:8px;padding:10px 14px;background:#fff;color:var(--c-dark);border:1px solid var(--c-light);border-radius:var(--radius);font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:.6px;width:100%;text-align:center;transition:all .2s;box-sizing:border-box}
.card-details-btn:hover{border-color:var(--c-dark);background:var(--c-bg)}
.pc-coupon-bar{display:flex;text-decoration:none;border-radius:0 0 10px 10px;overflow:hidden;margin:10px -14px -14px;font-size:11px;font-weight:700;line-height:1}
.pc-coupon-left{flex:1;background:#7c3aed;color:#fff;padding:8px 10px;display:flex;align-items:center;gap:5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pc-coupon-code{background:rgba(255,255,255,.2);border-radius:4px;padding:1px 5px;letter-spacing:.03em}
.pc-coupon-right{background:#5b21b6;color:#fff;padding:8px 10px;display:flex;align-items:center;gap:4px;white-space:nowrap;flex-shrink:0}

/* Shared product-card component. Page layouts control only columns/width; every
   product-card partial inherits its internal spacing and controls from here. */
.product-card.product-card--shared{
  --pc-surface:#fff;--pc-ink:#111;--pc-muted:#626262;--pc-border:#e9e9e9;
  --pc-option-bg:#f2f2f2;--pc-accent:#e8541e;
  container:store-card / inline-size;position:relative;min-inline-size:0;
  --pc-card-limit:max(24rem,var(--pc-card-max-height,34rem));
  align-self:start;
  background:transparent;border:0;
  border-radius:0;box-shadow:none;
}
.dark .product-card--shared,.product-card--shared.dark{
  --pc-surface:#1b1b1b;--pc-ink:#f5f5f5;--pc-muted:#c4c4c4;--pc-border:#414141;
  --pc-option-bg:#282828;--pc-accent:#ff855c;
}
.product-card--shared .pc-media{
  position:relative;flex:none;min-inline-size:0;
  border-radius:var(--pc-radius,8px);overflow:hidden;
}
.product-card.product-card--shared .product-card-img{position:absolute;inset:0;inline-size:auto;block-size:auto;aspect-ratio:auto;background:transparent}
.product-card--shared .product-card-img img{display:block}
@media(hover:none){
  .product-card.product-card--shared:hover,.product-card--shared:hover .product-card-img img{transform:none}
}
.product-card--shared.pc-out-of-stock .product-card-img img{opacity:.48}
.product-card--shared .pc-media .badge-sale{
  position:absolute;inset-block-start:clamp(8px,4cqi,16px);inset-inline-start:clamp(8px,4cqi,16px);
  z-index:1;background:#e8541e;color:#fff;border-radius:999px;
  padding:5px 10px;font-size:clamp(10px,4.7cqi,13px);font-weight:800;line-height:1.3;
}
.product-card--shared .pc-media .badge-flash{background:linear-gradient(135deg,#e8541e,#d27407)}
.product-card--shared .pc-media .wish-btn{
  inset:auto;inset-block-start:clamp(4px,2.4cqi,10px);inset-inline-end:clamp(4px,2.4cqi,10px);
  inline-size:44px;block-size:44px;border:0;background:transparent;
  color:#111;font-size:20px;isolation:isolate;transform:none;
}
.product-card--shared .pc-media .wish-btn::before{
  content:"";position:absolute;inset:2px;border-radius:50%;background:#fff;
  border:1px solid #e8e8e8;box-shadow:0 1px 4px #0002;z-index:-1;
}
.product-card--shared .pc-media .wish-btn.wished{color:#c82333}
.product-card--shared .product-card-body{
  min-inline-size:0;flex:none;text-align:start;
  padding:clamp(8px,4.7cqi,20px);gap:var(--pc-element-spacing,clamp(6px,3cqi,12px));
}
.product-card--shared .product-card-body > *{flex-shrink:0}
.product-card--shared .product-card-name{
  display:block;white-space:nowrap;text-overflow:ellipsis;overflow:hidden;
  margin:0;color:var(--pc-ink);font-size:clamp(.8125rem,6.5cqi,1.125rem);font-weight:700;
}
.product-card--shared .pc-option-area{min-inline-size:0;display:grid}
.product-card--shared .pc-swatches,.product-card--shared .pc-sizes{
  display:flex;min-inline-size:0;align-items:center;flex-wrap:nowrap;overflow-x:auto;
  padding:3px;margin:0;gap:5px;scrollbar-width:thin;
}
.product-card--shared .pc-swatches:not(:has(button:not([hidden]))),
.product-card--shared .pc-sizes:not(:has(button:not([hidden]))){display:none}
.product-card--shared .pc-swatches{gap:clamp(2px,1.6cqi,6px);padding:0}
.product-card--shared .pc-swatch{
  --pc-swatch-target:clamp(44px,21cqi,48px);
  display:grid;place-items:center;inline-size:var(--pc-swatch-target);block-size:var(--pc-swatch-target);
  flex:none;padding:0;border:0;outline:0;background:none;
}
.product-card--shared .pc-swatch::before{
  content:"";inline-size:clamp(28px,15.5cqi,36px);aspect-ratio:1;
  border-radius:50%;background:var(--pc-swatch-color);
  box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--pc-ink) 20%,transparent);
  outline:1.5px solid transparent;outline-offset:2px;
  transition:outline-color .2s ease;
}
.product-card--shared .pc-swatch:not(.unavail):hover::before{outline-color:var(--pc-border)}
.product-card--shared .pc-swatch.selected:not(.unavail)::before{outline-color:var(--pc-accent)}
.product-card--shared .pc-swatch.unavail{opacity:.45;cursor:not-allowed}
.product-card--shared .pc-size{
  flex:none;min-inline-size:44px;min-block-size:44px;padding:5px 9px;
  border:1px solid var(--pc-border);border-radius:10px;background:var(--pc-option-bg);
  color:var(--pc-muted);font-size:.75rem;font-weight:700;white-space:nowrap;
  transition:color .2s,background .2s,box-shadow .2s;
}
.product-card--shared .pc-size.selected{
  background:var(--pc-ink);color:var(--pc-surface);border-color:var(--pc-surface);
  box-shadow:0 0 0 2px var(--pc-ink);
}
.product-card--shared .pc-selected{
  position:absolute;inline-size:1px;block-size:1px;padding:0;margin:-1px;
  overflow:hidden;clip-path:inset(50%);white-space:nowrap;border:0;
}
.product-card--shared .product-card-price{margin:0;padding:0;gap:2px 7px;align-items:baseline}
.product-card--shared :is(.price-main,.price-old){min-inline-size:0;white-space:normal;overflow-wrap:anywhere}
.product-card--shared .price-main{color:var(--pc-ink);font-size:clamp(.875rem,7.8cqi,1.375rem);font-weight:800}
.product-card--shared .price-main.sale{color:var(--pc-accent)}
.product-card--shared .price-old{color:var(--pc-muted);font-size:.75rem}
.product-card--shared .pc-actions{display:flex;flex-direction:column;gap:clamp(6px,3cqi,12px);padding-block-start:2px}
.product-card--shared .pc-add-row{display:flex;gap:6px}
.product-card--shared :is(.card-add-btn,.card-details-btn){
  display:flex;align-items:center;justify-content:center;flex:1;min-inline-size:0;
  min-block-size:clamp(44px,19cqi,52px);margin:0;padding:6px;
  border-radius:clamp(9px,4cqi,16px);font-size:clamp(.625rem,4.5cqi,.8125rem);
  font-weight:800;line-height:1.25;text-align:center;white-space:normal;overflow-wrap:anywhere;
}
.product-card--shared .card-add-btn{background:#111;color:#fff}
.product-card--shared .card-add-btn:hover{background:#292929}
.product-card--shared .card-add-btn:disabled{opacity:.55;cursor:not-allowed}
.product-card--shared .card-details-btn{background:transparent;color:var(--pc-muted);border:1.5px solid var(--pc-border)}
.product-card--shared .pc-option-link{display:none;align-items:center;min-block-size:44px;color:var(--pc-muted);font-size:.75rem;text-decoration:underline}
.product-card--shared .pc-stock-label{color:var(--pc-muted);font-size:.75rem;font-weight:700}
.product-card--shared :is(button,a):focus-visible{outline:2px solid var(--pc-accent);outline-offset:-2px}
.product-card--shared [hidden]{display:none!important}
.product-card--shared .pc-coupon-bar{margin:0;flex-wrap:wrap;line-height:1.25}
.product-card--shared :is(.pc-coupon-left,.pc-coupon-right){white-space:normal;min-inline-size:0;flex-wrap:wrap;overflow-wrap:anywhere}
.product-card--shared.pc-horizontal{display:grid;grid-template-columns:minmax(0,35fr) minmax(0,65fr)}
.product-card--shared.pc-horizontal .pc-media{aspect-ratio:auto;min-block-size:110px;max-block-size:none}
.product-card--shared.pc-horizontal .product-card-body{padding:clamp(8px,3.2cqi,20px)}
.product-card--shared.pc-horizontal .pc-media .wish-btn{inset-block-start:auto;inset-block-end:4px;inset-inline-end:4px}
.product-card--shared.pc-compact .pc-option-area,.product-card--shared.pc-compact .card-details-btn,
.product-card--shared.pc-compact[data-requires-variation-selection="1"] .card-add-btn{display:none}
.product-card--shared.pc-compact .pc-option-link{display:flex}
.product-card--shared.pc-compact:not(:has(.pc-add-row form)) .pc-actions:not(:has(.card-add-btn)),
.product-card--shared.pc-compact[data-requires-variation-selection="1"]:not(:has(.pc-add-row form)) .pc-actions{display:none}
@container store-card (width < 178px){
  .pc-auto .pc-option-area,.pc-auto .card-details-btn,.pc-auto[data-requires-variation-selection="1"] .card-add-btn{display:none}
  .pc-auto .pc-option-link{display:flex}
  .pc-auto:not(:has(.pc-add-row form)) .pc-actions:not(:has(.card-add-btn)),
  .pc-auto[data-requires-variation-selection="1"]:not(:has(.pc-add-row form)) .pc-actions{display:none}
}
@container store-card (width < 240px){
  .product-card--shared .product-card-body{
    padding:clamp(4.8px,3.008cqi,12.8px);
    gap:clamp(3.84px,1.92cqi,7.68px);
  }
  .product-card--shared .product-card-name{font-size:clamp(.52rem,4.16cqi,.72rem)}
  .product-card--shared .pc-media .badge-sale{padding:3.2px 6.4px;font-size:clamp(6.4px,3.008cqi,8.32px)}
  .product-card--shared .pc-media .wish-btn{inline-size:28px;block-size:28px;font-size:12.8px}
  .product-card--shared .pc-swatch{--pc-swatch-target:28px}
  .product-card--shared .pc-swatch::before{inline-size:clamp(17.92px,9.92cqi,23.04px)}
  .product-card--shared .pc-size{min-inline-size:28px;min-block-size:28px;padding:3.2px 5.6px;font-size:.48rem}
  .product-card--shared .price-main{font-size:clamp(.56rem,4.992cqi,.88rem)}
  .product-card--shared .price-old{font-size:.48rem}
  .product-card--shared :is(.card-add-btn,.card-details-btn){
    min-block-size:28px;padding:4px;border-radius:5.6px;
    font-size:clamp(.4rem,2.88cqi,.52rem);
  }
  .product-card--shared .pc-option-link{min-block-size:28px;font-size:.48rem}
  .product-card--shared .pc-stock-label{font-size:.48rem}
}
@container store-card (width >= 240px) and (width < 360px){
  .product-card--shared .product-card-body{
    padding:calc(8.08cqi - 12.18px);
    gap:calc(5.16cqi - 7.78px);
  }
  .product-card--shared .product-card-name{font-size:calc(6.68cqi - 6.06px)}
  .product-card--shared .pc-media .badge-sale{
    padding:calc(1.5cqi - .4px) calc(3cqi - .8px);
    font-size:calc(4.82cqi - 4.35px);
  }
  .product-card--shared .pc-media .wish-btn{
    inline-size:calc(13.2cqi - 3.52px);
    block-size:calc(13.2cqi - 3.52px);
    font-size:calc(6cqi - 1.6px);
  }
  .product-card--shared .pc-swatch{--pc-swatch-target:calc(13.2cqi - 3.52px)}
  .product-card--shared .pc-swatch::before{inline-size:calc(10.8cqi - 2.88px)}
  .product-card--shared .pc-size{
    min-inline-size:calc(13.2cqi - 3.52px);
    min-block-size:calc(13.2cqi - 3.52px);
    padding:calc(1.5cqi - .4px) calc(3cqi - .8px);
    font-size:calc(3.6cqi - .96px);
  }
  .product-card--shared .price-main{font-size:calc(8.35cqi - 8.06px)}
  .product-card--shared .price-old{font-size:calc(3.6cqi - .96px)}
  .product-card--shared :is(.card-add-btn,.card-details-btn){
    min-block-size:calc(19cqi - 16.42px);
    padding:calc(1.8cqi - .48px);
    border-radius:calc(6.88cqi - 10.37px);
    font-size:calc(5.07cqi - 5.26px);
  }
  .product-card--shared .pc-option-link{
    min-block-size:calc(13.2cqi - 3.52px);
    font-size:calc(3.6cqi - .96px);
  }
  .product-card--shared .pc-stock-label{font-size:calc(3.6cqi - .96px)}
}

/* Keep color choices legible when a wider screen fits more cards per row. */
@media (min-width:601px){
  .product-card--shared .pc-swatch{--pc-swatch-target:44px}
  .product-card--shared .pc-swatch::before{inline-size:28px}
}

/* Wider screens can contain narrow cards, but their content must stay readable. */
@media (min-width:601px){
  .product-card--shared{--pc-card-limit:max(32rem,var(--pc-card-max-height,34rem))}
  .product-card--shared .product-card-body{padding:12px;gap:8px}
  .product-card--shared .product-card-name{font-size:.875rem;line-height:1.35}
  .product-card--shared .pc-size{min-inline-size:40px;min-block-size:40px;padding:5px 9px;font-size:.75rem}
  .product-card--shared .price-main{font-size:1rem}
  .product-card--shared .price-old,.product-card--shared .pc-stock-label{font-size:.75rem}
  .product-card--shared :is(.card-add-btn,.card-details-btn){
    min-block-size:40px;padding:6px 8px;border-radius:10px;font-size:.6875rem;
  }
  .product-card--shared .pc-option-link{min-block-size:40px;font-size:.75rem}
}

/* ── SHOP LAYOUT ── */
.shop-layout{display:grid;grid-template-columns:220px 1fr;gap:28px;align-items:start}
.sidebar{background:var(--c-white);border-radius:var(--radius-lg);padding:24px;border:1.5px solid var(--c-light);position:sticky;top:84px}
.sidebar h3{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--c-mid);margin-bottom:14px}
.cat-list{list-style:none;display:flex;flex-direction:column;gap:2px}
.cat-list a{display:flex;justify-content:space-between;padding:8px 10px;border-radius:8px;font-size:13.5px;color:var(--c-mid);transition:all .12s}
.cat-list a:hover,.cat-list a.active{background:var(--c-tag);color:var(--c-dark);font-weight:600}
.sidebar-divider{border:none;border-top:1px solid var(--c-light);margin:18px 0}
.sort-select{width:100%;padding:9px 12px;border:1.5px solid var(--c-light);border-radius:8px;font-size:13.5px;font-family:inherit;background:var(--c-bg);color:var(--c-dark);outline:none;cursor:pointer}
.sort-select:focus{border-color:#999}

/* ── TOOLBAR ── */
.shop-toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;gap:12px}
.result-count{font-size:13px;color:var(--c-mid)}
.search-bar{flex:1;max-width:340px;display:flex;background:var(--c-white);border:1.5px solid var(--c-light);border-radius:8px;overflow:hidden}
.search-bar input{flex:1;padding:9px 14px;border:none;outline:none;font-size:13.5px;background:none}
.search-bar button{padding:9px 14px;background:none;border:none;color:var(--c-mid)}

/* ── PAGINATION ── */
.pagination-wrap{display:flex;justify-content:center;gap:6px;margin-top:36px;flex-wrap:wrap}
.pagination-wrap a,.pagination-wrap span{display:inline-flex;align-items:center;justify-content:center;min-width:38px;height:38px;padding:0 10px;border-radius:8px;font-size:13px;font-weight:500;border:1.5px solid var(--c-light);background:var(--c-white);color:var(--c-mid);transition:all .12s}
.pagination-wrap a:hover{border-color:#999;color:var(--c-dark)}
.pagination-wrap span.active-page{background:var(--c-dark);border-color:var(--c-dark);color:#fff}
.storefront-pagination [aria-disabled="true"]{opacity:.45}
.storefront-pagination a:focus-visible{outline:2px solid var(--c-orange);outline-offset:2px}

/* ── PRODUCT DETAIL ── */
.product-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:48px;align-items:start}
.gallery-wrap{display:flex;gap:12px;align-items:flex-start;min-width:0}
.gallery-thumbs{display:flex;flex-direction:column;gap:8px;flex-shrink:0;width:74px;max-height:520px;overflow-y:auto;scrollbar-width:thin;scrollbar-color:var(--c-light) transparent}
.gallery-thumbs::-webkit-scrollbar{width:3px}.gallery-thumbs::-webkit-scrollbar-thumb{background:var(--c-light);border-radius:4px}
.gallery-main{flex:1;min-width:0;aspect-ratio:1;background:var(--c-white);border-radius:var(--radius-lg);overflow:hidden;border:1.5px solid var(--c-light)}
.gallery-main img{width:100%;height:100%;object-fit:cover;background:#fff}
.gallery-thumb{width:70px;height:70px;border-radius:8px;overflow:hidden;border:2px solid transparent;cursor:pointer;background:var(--c-white);flex-shrink:0}
.gallery-thumb:hover,.gallery-thumb.active{border-color:var(--c-dark)}
.gallery-thumb img{width:100%;height:100%;object-fit:cover;background:#fff;filter:blur(1.5px) brightness(.82);transition:filter .2s}
.gallery-thumb:hover img,.gallery-thumb.active img{filter:none}
.product-info{padding:8px 0;min-width:0}
.product-info h1{font-size:26px;font-weight:800;letter-spacing:-.4px;margin-bottom:14px;line-height:1.25}
.price-block{display:flex;align-items:baseline;gap:12px;margin-bottom:20px;flex-wrap:wrap}
.price-block .big-price{font-size:32px;font-weight:800}
.price-block .big-price.sale-price{color:var(--c-orange)}
.price-block .orig-price{font-size:18px;color:#aaa;text-decoration:line-through}
.price-block .disc-badge{background:#fff0eb;color:var(--c-orange);font-size:12px;font-weight:700;padding:3px 10px;border-radius:50px}
.var-label{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--c-mid);margin-bottom:10px}
.var-options{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
.var-btn{padding:8px 18px;border-radius:8px;border:1.5px solid var(--c-light);background:var(--c-white);font-size:13px;font-weight:600;color:var(--c-mid);transition:all .12s}
.var-btn:hover,.var-btn.selected{border-color:var(--c-dark);color:var(--c-dark);background:var(--c-tag)}
.var-btn.var-unavailable{opacity:.32;text-decoration:line-through;cursor:not-allowed}
.var-btn.var-unavailable:hover{border-color:var(--c-light);background:var(--c-white);color:var(--c-mid)}
.var-swatch{width:32px;height:32px;border-radius:50%;border:2.5px solid rgba(0,0,0,.08);cursor:pointer;transition:all .12s;position:relative;outline:3px solid transparent;outline-offset:3px;flex-shrink:0}
.var-swatch:hover{outline-color:#ccc}
.var-swatch.selected{outline-color:var(--c-dark)}
.var-swatch.var-unavailable{opacity:.28;cursor:not-allowed}
.var-swatch.var-unavailable::after{content:'';position:absolute;left:50%;top:50%;transform:translate(-50%,-50%) rotate(-45deg);width:2px;height:90%;background:rgba(80,80,80,.6);border-radius:2px}
.var-hint{font-size:12px;color:var(--c-orange);margin-top:-10px;margin-bottom:14px;font-weight:500;min-height:18px}
.var-selected-label{font-weight:700;color:var(--c-dark)}
/* ── PROMO BANNERS ── */
.promo-section{margin-bottom:48px}
.promo-scroll{display:flex;gap:16px;overflow-x:auto;padding-bottom:10px;-webkit-overflow-scrolling:touch}
.promo-scroll::-webkit-scrollbar{height:4px}
.promo-scroll::-webkit-scrollbar-track{background:var(--c-light);border-radius:4px}
.promo-scroll::-webkit-scrollbar-thumb{background:#ccc;border-radius:4px}
.coupon-card{min-width:240px;border-radius:16px;padding:22px 20px;position:relative;overflow:hidden;flex-shrink:0;cursor:default}
.coupon-card::before{content:'';position:absolute;right:-30px;top:-30px;width:120px;height:120px;background:rgba(255,255,255,.1);border-radius:50%;pointer-events:none}
.coupon-card::after{content:'';position:absolute;right:24px;bottom:-20px;width:80px;height:80px;background:rgba(255,255,255,.07);border-radius:50%;pointer-events:none}
.coupon-card-0{background:linear-gradient(135deg,#e85d26,#c0440f);color:#fff}
.coupon-card-1{background:linear-gradient(135deg,#1a1a2e,#0f3460);color:#fff}
.coupon-card-2{background:linear-gradient(135deg,#22a35c,#145c34);color:#fff}
.coupon-card-3{background:linear-gradient(135deg,#805ad5,#5a3aa0);color:#fff}
.coupon-card-4{background:linear-gradient(135deg,#3182ce,#1a56a0);color:#fff}
.coupon-card-5{background:linear-gradient(135deg,#c05621,#8b3d14);color:#fff}
.coupon-pct{font-size:40px;font-weight:900;line-height:1;letter-spacing:-2px}
.coupon-pct sup{font-size:18px;font-weight:700;vertical-align:super;letter-spacing:0}
.coupon-desc{font-size:12.5px;opacity:.8;margin-top:3px}
.coupon-code-row{display:flex;align-items:center;gap:8px;margin-top:14px;background:rgba(255,255,255,.15);border-radius:8px;padding:7px 10px}
.coupon-code{font-size:13.5px;font-weight:800;letter-spacing:.5px;flex:1;font-family:monospace}
.coupon-copy-btn{background:rgba(255,255,255,.25);border:none;color:#fff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:6px;cursor:pointer;transition:background .15s;white-space:nowrap}
.coupon-copy-btn:hover{background:rgba(255,255,255,.4)}
.coupon-min{font-size:11px;opacity:.65;margin-top:7px}
.desc-block{font-size:14px;color:var(--c-mid);line-height:1.75;border-top:1px solid var(--c-light);padding-top:20px;margin-top:20px}
.desc-intro{margin-bottom:10px}
.desc-bullets{list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:6px}
.desc-bullets li{display:flex;align-items:flex-start;gap:8px;line-height:1.55}
.desc-bullets li::before{content:'•';color:var(--c-orange,#e85d26);font-size:16px;line-height:1.4;flex-shrink:0}
.add-to-cart-row{display:flex;gap:12px;margin-top:24px;align-items:center}
.qty-input{display:flex;align-items:center;border:1.5px solid var(--c-light);border-radius:8px;overflow:hidden;background:var(--c-white)}
.qty-input button{width:36px;height:44px;background:none;border:none;font-size:18px;color:var(--c-mid)}
.qty-input button:hover{background:var(--c-bg)}
.qty-input input{width:48px;height:44px;border:none;text-align:center;font-size:15px;font-weight:600;background:none;outline:none}
.add-to-cart-btn{flex:1;padding:13px 24px;background:var(--c-dark);color:#fff;border:none;border-radius:50px;font-size:15px;font-weight:700;transition:all .2s}
.add-to-cart-btn:hover{background:var(--c-accent-h);transform:translateY(-1px)}
.wish-toggle-btn{padding:13px 16px;border:1.5px solid var(--c-light);border-radius:50px;background:var(--c-white);font-size:20px;transition:all .2s}
.wish-toggle-btn:hover{border-color:var(--c-orange);color:var(--c-orange)}
.wish-toggle-btn.wished{border-color:var(--c-orange);color:var(--c-orange);background:#fff5f2}
.badge-stock-ok{display:inline-block;background:#eefbee;color:#22a35c;font-size:12px;font-weight:600;padding:4px 12px;border-radius:50px;margin-bottom:18px}
.badge-stock-no{display:inline-block;background:#fff0f0;color:#e02020;font-size:12px;font-weight:600;padding:4px 12px;border-radius:50px;margin-bottom:18px}

/* ── REVIEWS ── */
.reviews-header{display:flex;align-items:center;gap:20px;margin-bottom:28px;flex-wrap:wrap}
.rating-big{font-size:48px;font-weight:800;line-height:1}
.rating-stars-big{display:flex;gap:2px;font-size:22px;margin-bottom:4px}
.rating-count{font-size:13px;color:var(--c-mid)}
.review-card{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius-lg);padding:20px;margin-bottom:14px}
.review-top{display:flex;align-items:center;gap:10px;margin-bottom:10px}
.reviewer-avatar{width:38px;height:38px;border-radius:50%;background:var(--c-tag);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;color:var(--c-mid)}
.reviewer-name{font-weight:700;font-size:14px}
.review-date{font-size:12px;color:var(--c-mid)}
.review-stars{display:flex;gap:1px;font-size:13px;margin-bottom:8px}
.review-body{font-size:14px;color:var(--c-mid);line-height:1.65}
.review-form{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius-lg);padding:24px;margin-top:24px}
.review-form h4{font-size:16px;font-weight:700;margin-bottom:16px}
.star-picker{display:flex;gap:6px;margin-bottom:14px;font-size:28px}
.star-picker span{cursor:pointer;color:#ddd;transition:color .1s}
.star-picker span.lit,.star-picker span:hover{color:#f5a623}

/* ── CART ── */
.cart-back-link{display:inline-flex;align-items:center;gap:6px;font-size:13.5px;font-weight:600;color:var(--c-mid);margin-bottom:18px;text-decoration:none;transition:color .15s}
.cart-back-link:hover{color:var(--c-dark)}
.cart-title-row{display:flex;align-items:baseline;gap:12px;margin-bottom:24px}
.cart-title{font-size:28px;font-weight:800;color:var(--c-dark);margin:0}
.cart-count-badge{font-size:13px;color:var(--c-mid);font-weight:500}
.cart-layout{display:grid;grid-template-columns:1fr 380px;gap:40px;align-items:start}
/* ── Cart item card ── */
.cart-row{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;background:var(--c-white);border:1.5px solid var(--c-light);border-radius:14px;padding:18px;margin-bottom:12px;transition:box-shadow .15s,border-color .15s;position:relative}
.cart-row:hover{box-shadow:0 4px 16px rgba(0,0,0,.07);border-color:#d0d0d0}
.cart-row-divider{display:none}
.cart-row-bottom{display:none}
.cart-prod{display:flex;gap:16px;align-items:flex-start;min-width:0;flex:1}
.cart-prod img{width:96px;height:96px;object-fit:cover;border-radius:10px;flex-shrink:0;background:var(--c-bg)}
.cart-img-placeholder{width:96px;height:96px;border-radius:10px;background:var(--c-bg);display:flex;align-items:center;justify-content:center;font-size:36px;flex-shrink:0}
.cart-prod-info{min-width:0;flex:1;padding-top:2px}
.cart-name{font-size:15px;font-weight:700;color:var(--c-dark);display:block;margin-bottom:6px;line-height:1.35;text-decoration:none}
.cart-name:hover{color:var(--c-orange)}
.cart-model{font-size:12px;color:var(--c-mid);margin-bottom:6px}
.cart-sku{font-size:12px;color:var(--c-mid);margin-top:4px}
/* Attribute pills */
.cart-attr-pills{display:flex;flex-wrap:wrap;gap:5px;margin-bottom:10px}
.cart-attr-pill{display:inline-flex;align-items:center;gap:4px;background:var(--c-bg);border:1px solid var(--c-light);border-radius:20px;padding:3px 10px;font-size:12px;color:var(--c-dark);font-weight:500}
.cart-attr-pill-key{color:var(--c-mid);font-weight:400}
/* Qty + remove row */
.cart-row-actions{display:flex;align-items:center;gap:14px;margin-top:4px}
.qty-pill{display:inline-flex;align-items:center;border:1.5px solid var(--c-light);border-radius:50px;overflow:hidden;background:var(--c-white)}
.qty-pill button{width:32px;height:34px;background:none;border:none;font-size:17px;color:var(--c-dark);cursor:pointer;transition:background .12s}
.qty-pill button:hover{background:var(--c-bg)}
.qty-pill input{width:34px;height:34px;border:none;text-align:center;font-size:13.5px;font-weight:700;background:none;outline:none;-moz-appearance:textfield}
.qty-pill input::-webkit-outer-spin-button,.qty-pill input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
.cart-unit-price{font-size:12px;color:var(--c-mid);margin-left:2px}
/* Remove button — top-right corner */
.cart-remove-btn{position:absolute;top:14px;right:14px;width:30px;height:30px;border-radius:8px;background:none;border:1.5px solid var(--c-light);color:var(--c-mid);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .15s;flex-shrink:0}
.cart-remove-btn:hover{background:#fff0f0;border-color:#fca5a5;color:#e02020}
.cart-remove-btn svg{pointer-events:none}
/* Price column */
.cart-row-price{flex-shrink:0;text-align:right;padding-top:40px;min-width:110px}
.cart-sub{font-size:17px;font-weight:800;color:var(--c-dark)}
.cart-sub-old{font-size:12.5px;color:var(--c-mid);text-decoration:line-through;margin-top:3px}
/* Bottom actions */
.cart-actions{display:flex;gap:10px;margin-top:8px;flex-wrap:wrap}
.cart-actions .btn{font-size:13.5px;padding:10px 18px;border-radius:10px}
.cart-clear-btn{background:none;border:1.5px solid #fca5a5;color:#e02020;border-radius:10px;font-size:13.5px;font-weight:600;padding:10px 18px;cursor:pointer;transition:all .15s}
.cart-clear-btn:hover{background:#fff0f0}
.cart-summary{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:16px;padding:24px;position:sticky;top:84px;box-shadow:0 4px 24px rgba(0,0,0,.06)}
.cart-summary-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:22px}
.cart-summary-header h3{font-size:18px;font-weight:800;color:var(--c-dark);margin:0}
.cart-summary-badge{font-size:12px;font-weight:700;color:var(--c-mid);background:var(--c-bg);border-radius:20px;padding:3px 10px}
.summary-row{display:flex;justify-content:space-between;font-size:14px;margin-bottom:13px;align-items:center;color:var(--c-mid)}
.summary-row span:last-child{font-weight:600;color:var(--c-dark)}
.discount-row span{color:#22a35c!important}
.discount-row span:last-child{color:#22a35c!important;font-weight:700}
.summary-divider{border:none;border-top:1px solid var(--c-light);margin:16px 0}
.total-row{font-size:16px;font-weight:800;margin-bottom:0;color:var(--c-dark);background:var(--c-bg);border-radius:10px;padding:13px 14px;margin-left:-14px;margin-right:-14px}
.total-row span:last-child{font-size:18px;color:var(--c-dark)!important}
.checkout-btn{width:100%;justify-content:center;border-radius:12px;padding:15px;margin-top:16px;font-size:15px;font-weight:700;background:var(--c-dark);color:#fff;border:none;display:flex;align-items:center;gap:8px;transition:all .18s;letter-spacing:.01em}
.checkout-btn:hover{background:#111;color:#fff;transform:translateY(-1px);box-shadow:0 6px 20px rgba(0,0,0,.18)}
.checkout-btn svg{flex-shrink:0}
.coupon-box{display:flex;align-items:center;gap:8px;border:1.5px solid var(--c-light);border-radius:10px;padding:8px 8px 8px 14px;margin-bottom:16px;background:var(--c-bg);transition:border-color .15s}
.coupon-box:focus-within{border-color:var(--c-dark);background:#fff}
.coupon-icon{font-size:14px;flex-shrink:0}
.coupon-input{flex:1;padding:4px 0;border:none;font-size:13.5px;font-family:inherit;outline:none;background:none;color:var(--c-dark)}
.coupon-input::placeholder{color:var(--c-mid)}
.coupon-apply-btn{padding:8px 16px;font-size:12.5px;font-weight:700;border-radius:8px;background:var(--c-dark);border:none;color:#fff;cursor:pointer;transition:background .15s;white-space:nowrap;flex-shrink:0}
.coupon-apply-btn:hover{background:#111}
.coupon-btn{padding:9px 14px;font-size:13px;border-radius:8px}
.coupon-remove-btn{font-size:12px;color:#e02020;background:none;border:none;cursor:pointer;padding:4px 0;font-weight:600}
.coupon-remove-btn:hover{text-decoration:underline}
.applied-coupon-row{display:flex;justify-content:space-between;align-items:center;font-size:13px;margin-bottom:16px;background:#f0fdf4;border:1px solid #bbf7d0;padding:10px 14px;border-radius:10px;color:#166534}
.applied-coupon-row strong{color:#166534}
.payment-icons{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:14px;flex-wrap:wrap}
.payment-chip{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;color:var(--c-mid);background:var(--c-bg);border:1px solid var(--c-light);border-radius:6px;padding:4px 8px}
.summary-shipping-free{color:#22a35c!important;font-weight:700}
.payment-icons{display:flex;gap:10px;margin-top:16px;font-size:12px;color:var(--c-mid);flex-wrap:wrap;justify-content:center}

/* ── CHECKOUT ── */
.checkout-layout{display:grid;grid-template-columns:1fr 380px;gap:32px;align-items:start}
.ck-section{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius-lg);padding:24px;margin-bottom:16px}
.ck-title{font-size:16px;font-weight:800;margin-bottom:18px}
.ck-login-hint{font-size:13px;color:var(--c-mid);margin-bottom:16px;margin-top:-10px}
.ck-login-hint a{color:var(--c-orange);font-weight:600}
.form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.form-group{margin-bottom:14px}
.form-group:last-child{margin-bottom:0}
.form-group label{display:block;font-size:12.5px;font-weight:700;color:var(--c-mid);margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:11px 14px;border:1.5px solid var(--c-light);border-radius:8px;font-size:14px;font-family:inherit;background:var(--c-bg);color:var(--c-dark);outline:none;transition:border-color .15s}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:#999;background:var(--c-white)}
.form-group textarea{resize:vertical;min-height:80px}
.err{font-size:12px;color:#e02020;margin-top:4px;display:block}
.pay-methods{display:flex;flex-direction:column;gap:10px}
.pay-option{display:flex;align-items:center;gap:14px;padding:14px 16px;border:1.5px solid var(--c-light);border-radius:var(--radius);cursor:pointer;transition:all .15s}
.pay-option input{display:none}
.pay-option.selected,.pay-option:has(input:checked){border-color:var(--c-dark);background:var(--c-tag)}
.pay-icon{font-size:22px;flex-shrink:0}
.pay-title{font-size:14px;font-weight:700}
.pay-desc{font-size:12px;color:var(--c-mid);margin-top:1px}
.pay-data{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:8px;padding:8px 10px;border-radius:8px;background:#fff7ed;color:#9a3412;font-size:12px;line-height:1.4}
.pay-data span{color:#b45309;font-weight:600}
.pay-data strong{font-weight:800;overflow-wrap:anywhere}
.pay-data a{color:#c2410c;font-weight:700;text-decoration:underline}
.place-order-btn{width:100%;justify-content:center;border-radius:12px;padding:16px;font-size:16px}
.ck-summary{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius-lg);padding:24px;position:sticky;top:84px}
.ck-items{margin-bottom:20px;display:flex;flex-direction:column;gap:12px}
.ck-item{display:flex;align-items:center;gap:12px}
.ck-item-img{width:52px;height:52px;border-radius:8px;background:var(--c-bg);overflow:hidden;position:relative;flex-shrink:0}
.ck-item-img img{width:100%;height:100%;object-fit:cover}
.ck-item-qty{position:absolute;top:-6px;right:-6px;background:var(--c-dark);color:#fff;font-size:10px;font-weight:700;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center}
.ck-item-name{flex:1;font-size:13px;font-weight:600;color:var(--c-dark);line-height:1.35}
.ck-item-sku{font-size:11px;color:var(--c-mid);margin-top:2px}
.ck-item-attrs{display:flex;flex-wrap:wrap;gap:4px;margin-top:4px}
.ck-item-attrs span{font-size:11px;font-weight:400;color:var(--c-mid);background:var(--c-tag);padding:1px 7px;border-radius:50px}
.ck-item-attrs span strong{font-weight:700;color:var(--c-dark)}
.ck-item-price{font-size:13px;font-weight:700;white-space:nowrap}
.ck-totals{padding-top:16px}

/* ── ORDER SUCCESS ── */
.success-card{text-align:center;background:var(--c-white);border-radius:var(--radius-lg);padding:48px 32px;margin-bottom:20px;border:1.5px solid var(--c-light)}
.success-icon{font-size:56px;margin-bottom:16px}
.success-title{font-size:30px;font-weight:800;margin-bottom:12px}
.success-sub{font-size:15px;color:var(--c-mid);line-height:1.7;max-width:440px;margin:0 auto 20px}
.success-badge{display:inline-block;background:var(--c-tag);border:1.5px solid var(--c-light);padding:8px 20px;border-radius:50px;font-size:15px;font-weight:700}
.order-detail-card{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius-lg);padding:24px}
.od-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--c-light);font-size:14px}
.od-row:last-child{border-bottom:none}
.od-label{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--c-mid)}
.od-total{font-size:20px;font-weight:800;color:var(--c-orange)}
.order-item-row{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--c-light)}
.order-item-row:last-child{border-bottom:none}
.order-item-thumb{width:52px;height:52px;flex-shrink:0;border-radius:8px;object-fit:cover;background:var(--c-light);border:1px solid var(--c-light)}
.order-item-thumb-fallback{width:52px;height:52px;flex-shrink:0;border-radius:8px;background:var(--c-light);border:1px solid var(--c-light);display:flex;align-items:center;justify-content:center;font-size:20px;line-height:1}
.order-item-info{flex:1;min-width:0}
.order-item-name{font-size:14px;font-weight:600;display:block;margin-bottom:2px}
.order-item-attr{font-size:12px;color:var(--c-mid)}
.order-item-qty{font-size:13px;color:var(--c-mid);white-space:nowrap}
.order-item-price{font-size:14px;font-weight:700;white-space:nowrap}
.success-actions{display:flex;gap:12px;margin-top:24px;flex-wrap:wrap}

/* ── STATUS BADGES ── */
.status-badge{display:inline-block;font-size:11.5px;font-weight:700;padding:4px 10px;border-radius:50px;text-transform:capitalize}
.status-pending{background:#fff9e6;color:#b7860a}
.status-processing{background:#e6f0ff;color:#1a56db}
.status-partially_shipped{background:#fff7ed;color:#c2410c}
.status-partially_delivered{background:#eff6ff;color:#2563eb}
.status-partially_cancelled{background:#fef2f2;color:#b91c1c}
.status-shipped{background:#f5f0ff;color:#7c3aed}
.status-completed{background:#eefbee;color:#22a35c}
.status-cancelled{background:#fff0f0;color:#e02020}
.status-refunded{background:#f3f4f6;color:#6b7280}
.status-failed{background:#fff0f0;color:#e02020}
.status-on-hold{background:#f3f4f6;color:#6b7280}

/* ── ACCOUNT ── */
.acc-layout{display:grid;grid-template-columns:220px 1fr;gap:28px;align-items:start}
@media(max-width:680px){.acc-layout{grid-template-columns:1fr}}
.acc-sidebar{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius-lg);padding:24px;display:flex;flex-direction:column;gap:4px;position:sticky;top:20px}
.acc-avatar-block{display:flex;align-items:center;gap:12px;padding-bottom:18px;margin-bottom:12px;border-bottom:1.5px solid var(--c-light)}
.acc-avatar{width:44px;height:44px;border-radius:50%;background:var(--c-dark);color:#fff;font-size:18px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.acc-avatar-name{font-size:13px;font-weight:700;color:var(--c-dark);line-height:1.3}
.acc-avatar-email{font-size:11.5px;color:var(--c-mid);margin-top:2px;word-break:break-all}
.acc-nav{display:flex;flex-direction:column;gap:2px}
.acc-nav-item{display:flex;align-items:center;gap:9px;padding:9px 12px;border-radius:8px;font-size:13px;font-weight:600;color:var(--c-mid);text-decoration:none;transition:all .15s}
.acc-nav-item:hover{background:var(--c-tag);color:var(--c-dark)}
.acc-nav-item.active{background:var(--c-dark);color:#fff}
.acc-signout-btn{width:100%;display:flex;align-items:center;gap:9px;padding:9px 12px;border-radius:8px;font-size:13px;font-weight:600;color:#e02020;background:none;border:none;cursor:pointer;transition:all .15s}
.acc-signout-btn:hover{background:#fff0f0}
.acc-main{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius-lg);padding:28px 32px}
.acc-section-title{font-size:16px;font-weight:800;color:var(--c-dark);margin-bottom:22px}
.acc-alert{padding:12px 16px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:20px}
.acc-alert-success{background:#eefbee;color:#22a35c;border:1px solid #b7efc5}
.acc-alert-error{background:#fff0f0;color:#e02020;border:1px solid #ffc9c9}
.acc-form{display:flex;flex-direction:column;gap:18px}
.acc-form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:500px){.acc-form-row{grid-template-columns:1fr}}
.acc-form-group{display:flex;flex-direction:column;gap:6px}
.acc-label{font-size:12px;font-weight:700;color:var(--c-dark);text-transform:uppercase;letter-spacing:.4px}
.acc-input{padding:10px 14px;border:1.5px solid var(--c-light);border-radius:8px;font-size:14px;color:var(--c-dark);background:var(--c-bg);outline:none;transition:border-color .15s}
.acc-input:focus{border-color:var(--c-dark);background:#fff}
.acc-input.error{border-color:#e02020}
.acc-field-error{font-size:12px;color:#e02020}
.acc-divider{border:none;border-top:1.5px solid var(--c-light);margin:8px 0}
/* ── ACCOUNT REVIEWS ── */
.acc-reviews-list{display:flex;flex-direction:column;gap:16px}
.acc-review-card{background:var(--c-bg);border:1.5px solid var(--c-light);border-radius:12px;padding:18px 20px}
.acc-review-top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:10px}
.acc-review-product{font-size:13px;font-weight:700;color:var(--c-dark);text-decoration:none}
.acc-review-product:hover{color:var(--c-orange)}
.acc-review-stars{display:flex;align-items:center;margin-top:4px}
.acc-review-title{font-size:14px;font-weight:700;color:var(--c-dark);margin-bottom:6px}
.acc-review-body{font-size:13px;color:var(--c-mid);line-height:1.6;margin:0}
.acc-review-footer{display:flex;justify-content:space-between;align-items:center;margin-top:12px;padding-top:10px;border-top:1px solid var(--c-light)}
.acc-review-badge{display:inline-block;font-size:11px;font-weight:700;padding:3px 9px;border-radius:20px;text-transform:uppercase;letter-spacing:.4px}
.acc-review-badge.approved{background:#eefbee;color:#22a35c}
.acc-review-badge.pending{background:#fff8ee;color:#d97706}
/* ── ORDER TRACKING TIMELINE ── */
.order-timeline{display:flex;align-items:flex-start;justify-content:space-between;position:relative;margin-bottom:32px;padding:0 4px}
.order-timeline::before{content:'';position:absolute;top:18px;left:0;right:0;height:3px;background:var(--c-light);z-index:0}
.order-timeline-fill{position:absolute;top:18px;left:0;height:3px;background:var(--c-dark);z-index:1;transition:width .4s ease}
.otl-step{display:flex;flex-direction:column;align-items:center;gap:10px;z-index:2;flex:1}
.otl-dot{width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid var(--c-light);background:#fff;transition:all .3s;flex-shrink:0}
.otl-dot svg{opacity:.35}
.otl-label{font-size:11.5px;font-weight:700;color:var(--c-mid);text-align:center;line-height:1.3;white-space:nowrap}
.otl-date{font-size:10.5px;color:var(--c-mid);text-align:center;margin-top:-6px}
.otl-step.done .otl-dot{background:var(--c-dark);border-color:var(--c-dark)}
.otl-step.done .otl-dot svg{opacity:1;stroke:#fff}
.otl-step.done .otl-label{color:var(--c-dark)}
.otl-step.current .otl-dot{background:var(--c-orange);border-color:var(--c-orange);box-shadow:0 0 0 4px rgba(255,107,0,.15)}
.otl-step.current .otl-dot svg{opacity:1;stroke:#fff}
.otl-step.current .otl-label{color:var(--c-orange);font-weight:800}
.otl-step.cancelled .otl-dot{background:#e02020;border-color:#e02020}
.otl-step.cancelled .otl-dot svg{opacity:1;stroke:#fff}
.otl-step.cancelled .otl-label{color:#e02020}
.acc-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px}
.orders-table-wrap{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius-lg);overflow:hidden}
.orders-table{width:100%;border-collapse:collapse;font-size:14px}
.orders-table th{padding:13px 18px;text-align:left;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--c-mid);background:var(--c-tag);border-bottom:1.5px solid var(--c-light)}
.orders-table td{padding:14px 18px;border-bottom:1px solid var(--c-light)}
.orders-table tr:last-child td{border-bottom:none}
.orders-table tr:hover td{background:var(--c-bg)}

/* ── AUTH ── */
.auth-card{background:var(--c-white);border:1.5px solid var(--c-light);border-radius:var(--radius-lg);padding:40px;margin-top:40px}
.auth-logo{font-size:22px;font-weight:800;margin-bottom:24px}
.auth-logo span{color:var(--c-orange)}
.auth-title{font-size:22px;font-weight:800;margin-bottom:6px}
.auth-sub{color:var(--c-mid);font-size:14px;margin-bottom:24px}
.form-check-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
.form-check{display:flex;align-items:center;gap:8px;font-size:13.5px;cursor:pointer}
.form-check input{width:16px;height:16px;cursor:pointer}
.auth-footer{text-align:center;margin-top:24px;font-size:14px;color:var(--c-mid)}
.auth-footer a{color:var(--c-orange);font-weight:600}

/* ── ALERTS ── */
.alert-box{padding:13px 16px;border-radius:10px;font-size:14px;font-weight:500;margin-bottom:16px}
.alert-ok{background:#eefbee;color:#22a35c;border:1px solid #c3f0d0}
.alert-err{background:#fff0f0;color:#e02020;border:1px solid #ffd0d0}

/* ── BREADCRUMB ── */
.breadcrumb{display:flex;align-items:center;gap:6px;font-size:13px;color:var(--c-mid);margin-bottom:28px;flex-wrap:wrap}
.breadcrumb a:hover{color:var(--c-dark)}
.breadcrumb span{color:#ccc}

/* ── EMPTY STATE ── */
.empty{text-align:center;padding:80px 20px;color:var(--c-mid)}
.empty .empty-icon{font-size:56px;margin-bottom:16px}
.empty h3{font-size:20px;font-weight:700;color:var(--c-dark);margin-bottom:8px}

/* ── TOAST ── */
.toast{position:fixed;bottom:24px;right:24px;background:var(--c-dark);color:#fff;padding:14px 20px;border-radius:10px;font-size:14px;font-weight:600;box-shadow:var(--shadow-md);transform:translateY(80px);opacity:0;transition:all .3s;z-index:9999;display:flex;align-items:center;gap:10px;max-width:320px}
.toast[hidden]{display:none}
.toast.show{transform:none;opacity:1}
.toast.toast-ok{background:#22a35c}
.toast.toast-err{background:#e02020}

/* ── ADDED-TO-CART DRAWER ── */
.atc-overlay{position:fixed;inset:0;background:rgba(20,20,20,.46);z-index:10000;opacity:0;visibility:hidden;transition:opacity .25s;backdrop-filter:blur(2px)}
.atc-overlay.show{opacity:1;visibility:visible}
.atc-drawer{position:fixed;top:0;right:0;height:100%;width:400px;max-width:92vw;background:#fff;box-shadow:-12px 0 34px rgba(0,0,0,.18);z-index:10001;transform:translateX(100%);transition:transform .3s cubic-bezier(.2,.9,.3,1);display:flex;flex-direction:column;visibility:hidden}
.atc-drawer.show{transform:translateX(0);visibility:visible}
.atc-drawer-grab{display:none}
.atc-drawer-head{display:flex;align-items:center;justify-content:space-between;padding:18px 22px 16px;border-bottom:1px solid var(--c-light);gap:12px}
.atc-drawer-title{display:flex;align-items:center;gap:10px;font-size:16px;font-weight:800;color:var(--c-dark);min-width:0}
.atc-drawer-title-wrap{display:flex;flex-direction:column;gap:2px;min-width:0}
.atc-drawer-subtitle{font-size:11px;font-weight:500;color:var(--c-mid)}
.atc-check{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#22a35c;color:#fff;font-size:13px;font-weight:900;flex:0 0 auto}
.atc-close{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-width:44px;height:44px;background:var(--c-bg);border:1px solid var(--c-light);border-radius:12px;color:var(--c-mid);font-size:11px;font-weight:700;cursor:pointer;padding:0 10px;flex:0 0 auto}
.atc-close svg{width:16px;height:16px}
.atc-close:hover,.atc-close:focus-visible{color:var(--c-dark);border-color:#aaa;background:#fff;outline:none}
.atc-items-list{flex:1;overflow-y:auto;padding:16px 22px;overscroll-behavior:contain}
.atc-item{display:flex;gap:14px;padding:12px 0;border-bottom:1px solid var(--c-light)}
.atc-item:first-child{padding-top:0}
.atc-item:last-child{border-bottom:none}
.atc-item.atc-item-new{background:#f6fbf8;margin:0 -12px;padding:12px;border-radius:12px;border:1px solid #d8f0df}
.atc-item img{width:68px;height:68px;object-fit:cover;border-radius:12px;background:var(--c-bg);flex-shrink:0}
.atc-item-info{display:flex;flex-direction:column;gap:5px;min-width:0;flex:1;justify-content:center}
.atc-item-name{font-size:13.5px;font-weight:700;color:var(--c-dark);overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.atc-item-meta{font-size:12px;color:var(--c-mid);line-height:1.35}
.atc-item-price{font-size:14px;font-weight:800;color:var(--c-dark);display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.atc-item-price-old{font-size:12px;font-weight:600;color:#aaa;text-decoration:line-through}
.atc-drawer-footer{padding:16px 22px 20px;border-top:1px solid var(--c-light);display:flex;flex-direction:column;gap:10px;flex-shrink:0;box-shadow:0 -6px 18px rgba(0,0,0,.04)}
.atc-subtotal-row{display:flex;justify-content:space-between;align-items:center;font-size:14.5px;font-weight:700;color:var(--c-dark)}
.atc-subtotal-row span:last-child{font-size:17px}
.atc-btn-checkout{display:block;text-align:center;padding:14px;background:var(--c-orange);color:#fff;border-radius:12px;font-size:14px;font-weight:800;box-shadow:0 6px 16px rgba(232,93,38,.22);transition:background .2s,transform .2s,box-shadow .2s}
.atc-btn-checkout:hover,.atc-btn-checkout:focus-visible{background:var(--c-accent-h);color:#fff;transform:translateY(-1px);box-shadow:0 8px 20px rgba(232,93,38,.3);outline:none}
.atc-btn-primary{display:block;text-align:center;padding:12px;background:#fff;color:var(--c-dark);border:1.5px solid var(--c-dark);border-radius:12px;font-size:13px;font-weight:800;transition:background .2s,color .2s,transform .2s}
.atc-btn-primary:hover,.atc-btn-primary:focus-visible{background:var(--c-dark);color:#fff;transform:translateY(-1px);outline:none}
.atc-btn-secondary{display:block;width:100%;text-align:center;padding:8px;background:transparent;color:var(--c-mid);border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;transition:color .2s,background .2s}
.atc-btn-secondary:hover,.atc-btn-secondary:focus-visible{color:var(--c-dark);background:var(--c-bg);outline:none}
@media(max-width:480px){
  .atc-overlay{background:rgba(20,20,20,.38)}
  .atc-drawer{top:auto;bottom:0;right:0;width:100%;max-width:100%;height:auto;max-height:min(82vh,680px);border-radius:22px 22px 0 0;transform:translateY(105%);box-shadow:0 -12px 34px rgba(0,0,0,.2);padding-bottom:env(safe-area-inset-bottom)}
  .atc-drawer.show{transform:translateY(0)}
  .atc-drawer-grab{display:block;width:38px;height:4px;border-radius:10px;background:#d4d4d4;margin:9px auto 0}
  .atc-drawer-head{padding:10px 16px 13px}
  .atc-drawer-title{font-size:15px}
  .atc-drawer-subtitle{font-size:10.5px}
  .atc-items-list{padding:14px 16px;max-height:42vh}
  .atc-item.atc-item-new{margin:0 -5px;padding:10px 5px}
  .atc-drawer-footer{padding:13px 16px 15px}
}

/* ── BOTTOM NAV ── */
@media(max-width:768px){
  :root{--mobile-nav-height:58px;--mobile-nav-viewport-offset:0px}
  body{padding-bottom:var(--mobile-nav-height)}
  /* Authentication controls must remain reachable when the mobile keyboard opens. */
  body.mobile-auth-screen{padding-bottom:0}
  body.mobile-auth-screen #mob-nav{display:none !important}
  body.mobile-auth-screen .auth-card{margin-top:24px;padding:28px 20px}
  footer{display:none}
  .toast{bottom:calc(var(--mobile-nav-height) + 14px + var(--mobile-nav-viewport-offset, 0px));right:14px;left:14px;max-width:none;justify-content:center}
  #mob-nav{
    display:flex !important;
    position:fixed;
    top:auto;
    right:0;
    bottom:var(--mobile-nav-viewport-offset, 0px);
    left:0;
    width:100%;
    height:var(--mobile-nav-height) !important;
    min-height:var(--mobile-nav-height) !important;
    max-height:var(--mobile-nav-height) !important;
    box-sizing:border-box;
    overflow:hidden;
    padding:0 !important;
    background:#fff;
    border-top:1px solid var(--c-light);
    box-shadow:0 -3px 12px rgba(0,0,0,.05);
    z-index:9999;
    align-items:stretch;
  }
  #mob-nav > :is(a,button){
    flex:1;
    min-inline-size:0;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:3px;
    color:#555;
    font-size:.6875rem;
    font-weight:600;
    font-family:inherit;
    text-decoration:none;
    border:none;
    background:none;
    padding:0;
    -webkit-tap-highlight-color:rgba(0,0,0,.08);
    touch-action:manipulation;
    cursor:pointer;
  }
  #mob-nav .mn-icon{
    position:relative;
    display:grid;
    place-items:center;
    inline-size:44px;
    block-size:28px;
    border-radius:999px;
    transition:background-color .16s ease,transform .16s ease;
  }
  #mob-nav .mn-icon svg{
    inline-size:22px;
    block-size:22px;
    fill:none;
    stroke:currentColor;
    stroke-width:1.75;
    stroke-linecap:round;
    stroke-linejoin:round;
  }
  #mob-nav .mn-label{line-height:1.15;white-space:nowrap}
  #mob-nav > :is(.on,.is-opening,[aria-expanded="true"]){
    color:#a53612;
    font-weight:750;
  }
  #mob-nav > :is(.on,.is-opening,[aria-expanded="true"]) .mn-icon{background:#fff0e7}
  #mob-nav > :is(a,button):active .mn-icon{transform:scale(.94);background:#f4eee9}
  #mob-nav > :is(a,button):focus-visible{outline:2px solid var(--c-orange);outline-offset:-4px;border-radius:10px}
  #mob-nav .mn-badge{
    position:absolute;
    inset-block-start:-1px;
    inset-inline-end:-1px;
    background:#b43a15;color:#fff;
    font-size:9px;font-weight:800;
    min-inline-size:17px;block-size:17px;border-radius:999px;
    display:flex;align-items:center;justify-content:center;
    padding:0 3px;border:2px solid #fff;pointer-events:none;
  }
  #mob-nav .mn-badge[hidden]{display:none}
}
@media(prefers-reduced-motion:reduce){
  #mob-nav .mn-icon{transition:none}
  #mob-nav > :is(a,button):active .mn-icon{transform:none}
}

/* ── FOOTER ── */
footer{background:var(--c-dark);color:rgba(255,255,255,.6);padding:40px 24px;margin-top:auto}
.footer-inner{max-width:1280px;margin:auto;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px}
.footer-logo{font-size:18px;font-weight:800;color:#fff}
.footer-logo span{color:var(--c-orange)}
.footer-links{display:flex;gap:20px;font-size:13px;flex-wrap:wrap}
.footer-links a:hover{color:#fff}
.footer-note{font-size:12px}

/* ── MOBILE NAV ── */
.nav-hamburger{display:none;flex-direction:column;align-items:center;justify-content:center;gap:5px;width:42px;height:42px;border:1px solid transparent;background:transparent;cursor:pointer;padding:9px;border-radius:12px;transition:background .18s,border-color .18s,transform .18s;flex-shrink:0;margin:0}
.nav-hamburger:hover,.nav-hamburger:focus-visible{background:var(--c-tag);border-color:var(--c-light);outline:none;transform:translateY(-1px)}
.nav-hamburger:focus-visible{box-shadow:0 0 0 3px rgba(232,93,38,.16)}
.nav-hamburger span{display:block;width:22px;height:1.8px;background:var(--c-dark);border-radius:2px;transition:all .28s}
.nav-hamburger.open span:nth-child(1){transform:translateY(7px) rotate(45deg)}
.nav-hamburger.open span:nth-child(2){opacity:0;transform:scaleX(0)}
.nav-hamburger.open span:nth-child(3){transform:translateY(-7px) rotate(-45deg)}
.nav-mobile-menu{display:none;position:fixed;top:64px;left:0;right:0;bottom:0;z-index:99}
.nav-mobile-menu.open{display:block}
.nav-mobile-backdrop{position:absolute;inset:0;background:rgba(0,0,0,.4)}
.nav-mobile-panel{position:relative;background:#fff;padding:16px 20px 24px;z-index:1;overflow-y:auto;max-height:calc(100vh - 64px);border-bottom:1px solid var(--c-light);box-shadow:0 8px 32px rgba(0,0,0,.12)}
	.nav-mobile-search-wrap{margin:0 0 20px}
	.nav-mobile-search-label{display:block;margin:0 2px 8px;font-size:10.5px;line-height:1;font-weight:800;letter-spacing:.095em;text-transform:uppercase;color:var(--c-mid)}
	.nav-mobile-search{display:flex;align-items:center;min-height:56px;padding:4px;background:linear-gradient(135deg,#fff 0%,#fafafa 100%);border:1.5px solid #e7e7e7;border-radius:18px;box-shadow:0 5px 14px rgba(24,24,24,.055);overflow:hidden;transition:border-color .18s,box-shadow .18s,background .18s}
	.nav-mobile-search:focus-within{background:#fff;border-color:rgba(232,93,38,.62);box-shadow:0 0 0 4px rgba(232,93,38,.11),0 7px 18px rgba(24,24,24,.075)}
	.nav-mobile-search>svg{width:19px;height:19px;margin-left:13px!important;color:#777!important;flex-shrink:0}
	.nav-mobile-search input{flex:1 1 auto;min-width:0;box-sizing:border-box;height:46px;padding:0 12px;background:none;border:none;outline:none;font-size:16px;font-weight:500;color:var(--c-dark)}
	.nav-mobile-search input::placeholder{color:#969696;opacity:1}
	.nav-mobile-search button{display:flex!important;align-items:center;justify-content:center;width:46px!important;height:46px!important;margin:0!important;border-radius:14px!important;background:var(--c-dark)!important;border:none!important;color:#fff!important;cursor:pointer;flex-shrink:0;box-shadow:0 3px 8px rgba(24,24,24,.18);transition:transform .16s,background .16s,box-shadow .16s}
	.nav-mobile-search button:hover,.nav-mobile-search button:focus-visible{background:var(--c-orange)!important;box-shadow:0 5px 12px rgba(232,93,38,.28);transform:translateY(-1px)}
	.nav-mobile-search button svg{width:17px;height:17px}
.nav-mobile-links{display:flex;flex-direction:column;gap:2px}
.nav-mobile-links a{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:10px;font-size:15px;font-weight:600;color:var(--c-dark);transition:background .12s;text-decoration:none}
.nav-mobile-links a:hover,.nav-mobile-links a.active{background:var(--c-tag)}
.nav-mobile-divider{border:none;border-top:1.5px solid var(--c-light);margin:10px 0}
.nav-mobile-signout{width:100%;text-align:left;background:none;border:none;display:flex;align-items:center;gap:10px;padding:12px 14px;font-size:15px;font-weight:600;color:#e02020;border-radius:10px;cursor:pointer;font-family:inherit;transition:background .12s}
	.nav-mobile-signout:hover{background:#fff0f0}
	.nav-mobile-menu--rtl .nav-mobile-panel,.nav-mobile-menu--rtl .nav-mobile-links{direction:rtl;text-align:right}
	.nav-mobile-menu--rtl .nav-mobile-search>svg{margin-left:0!important;margin-right:13px!important}
	.nav-mobile-menu--rtl .nav-mobile-search input{direction:rtl;unicode-bidi:plaintext;text-align:right;padding-inline-start:28px;padding-inline-end:18px;text-indent:2px;box-sizing:border-box;min-width:0}
	.nav-mobile-menu--rtl .nav-mobile-search button svg{transform:scaleX(-1)}
	.nav-mobile-menu--rtl .nav-mobile-signout{text-align:right}
	.nav-mobile-menu--rtl .nav-mobile-links span[style*="margin-left"]{margin-left:0!important;margin-right:4px!important}
	.nav-mobile-language-link{border:1px solid var(--c-light);margin:8px 0 10px;color:var(--c-orange)!important;font-weight:800!important;justify-content:center}
	.nav-mobile-language-link:hover{border-color:var(--c-orange);background:#fff5ef!important}
	#mob-nav.mob-nav--rtl{direction:rtl}

/* ── SHOP FILTER TOGGLE (mobile only) ── */
.shop-filter-toggle{display:none;align-items:center;gap:8px;padding:10px 18px;background:var(--c-white);border:1.5px solid var(--c-light);border-radius:50px;font-size:13.5px;font-weight:700;cursor:pointer;color:var(--c-dark);margin-bottom:14px;transition:all .15s;width:auto}
.shop-filter-toggle:hover{border-color:#999;background:var(--c-tag)}

@media(max-width:1024px){
  .checkout-layout{grid-template-columns:1fr}
  .cart-layout{grid-template-columns:1fr}
  .cart-summary{position:static;order:-1;padding:14px 16px}
  .cart-summary h3{font-size:15px;margin-bottom:12px}
  .summary-row{font-size:12px;margin-bottom:8px}
  .summary-divider{margin:8px 0}
  .total-row{font-size:14px}
  .coupon-box{padding:4px 4px 4px 12px;margin-bottom:10px;font-size:12px}
  .checkout-btn{padding:12px;font-size:13px;margin-top:14px}
  .payment-icons{font-size:11px;gap:8px;margin-top:10px}
  .ck-summary{position:static}
}
@media(max-width:900px){
  .hero{padding:48px 32px;min-height:auto;margin-bottom:56px}.hero-title{font-size:32px}.hero-sub{font-size:14.5px;margin-bottom:26px}
  .cat-grid{margin-bottom:44px}
  .sec-head{margin-bottom:20px}
  .page{padding-top:32px}
  .shop-layout{grid-template-columns:1fr}
  .sidebar{position:static;display:none}
  .sidebar.mobile-open{display:block}
  .shop-filter-toggle{display:flex}
  .product-layout{grid-template-columns:minmax(0,1fr)}
  .gallery-wrap{flex-direction:column-reverse}
  .gallery-thumbs{flex-direction:row;width:100%;max-height:none;overflow-x:auto;overflow-y:hidden}
  .gallery-thumb{flex-shrink:0}
  .product-grid.cols-4{grid-template-columns:repeat(2,1fr)}
  .cart-row{flex-direction:column;align-items:stretch;padding:16px 0}
  .cart-prod{flex:unset;width:100%}
  .cart-row-price{text-align:left;padding-top:12px;margin-left:96px}
  .cart-price{width:auto;font-size:13px}
}
@media(min-width:769px) and (max-width:1100px){
  .nav-inner{gap:12px}
  .nav-links{display:none}
  .nav-hamburger{display:flex}
  .nav-search{flex:1 1 280px;min-width:180px;max-width:480px}
  .nav-mobile-menu{top:72px}
  .nav-mobile-panel{max-height:calc(100vh - 72px)}
}
@media(max-width:768px){
  .nav{background:rgba(255,255,255,.97);border-bottom-color:#e8e5df;box-shadow:0 4px 18px rgba(17,17,17,.055)}
  /* Keep the customer account header visible while the account list scrolls. */
  body.account-page .nav{position:fixed;top:0;right:0;left:0;width:100%;}
  body.mobile-auth-login .nav{position:fixed;inset-block-start:0;inset-inline:0;width:100%;}
  .nav-inner{height:68px;padding:0 14px;gap:8px}
  .nav-logo{font-size:18px;letter-spacing:.45px;padding:7px 10px;border-radius:10px;line-height:1}
  .nav-logo span{color:var(--c-orange)}
  .nav-links{display:none}
  .nav-search{display:none}
  .nav-hamburger{display:flex}
  .nav-actions{gap:2px;margin-inline-start:auto}
  .nav-actions .nav-icon-btn{width:38px;height:38px;border-radius:11px}
  .nav-actions .nav-action-icon{width:18px;height:18px}
  .nav-language-btn{display:none}
  .nav-mobile-language-link{display:flex}
  .nav-badge{top:2px;right:1px;min-width:15px;height:15px;font-size:8px;border-width:1.5px}
  .nav--rtl .nav-actions{margin-inline-start:auto}
  .nav--rtl .nav-hamburger{margin:0}
  /* The open drawer owns the whole area between the sticky header and bottom nav.
     Otherwise the auto-height panel leaves the page visible through the backdrop. */
  .nav-mobile-menu{top:69px;bottom:calc(var(--mobile-nav-height) + var(--mobile-nav-viewport-offset, 0px));}
  .nav-mobile-panel{height:100%;min-height:100%;max-height:none;box-shadow:0 8px 32px rgba(0,0,0,.12);}
  /* 58px bottom nav + 16px breathing room = 74px so nothing scrolls behind the nav */
  .page{padding:20px 14px 74px}
  body.account-page .page{padding-top:88px}
  body.mobile-auth-login .page{padding-top:88px}
}
/* At very narrow phones the "Sign In" text overflows — hide it since bottom nav has it */
@media(max-width:390px){
  .nav-user-btn{display:none !important}
  .acc-main{padding:22px 16px}
  /* Hide admin/vendor portal buttons from top nav — use bottom nav instead */
  .nav-portal{display:none}
}
@media(max-width:360px){
  .product-grid:not(.all-products-grid,.search-product-grid),.product-grid.cols-4:not(.all-products-grid,.search-product-grid){grid-template-columns:1fr !important;gap:10px}
}
@media(max-width:600px){
  /* On phones, cart belongs in the bottom navigation; keep the wishlist heart in the header. */
  .tl-cat-strip{gap:8px !important;padding:14px 8px 16px;margin:0 -4px 28px;border:1px solid #eee9e2;border-radius:20px;background:linear-gradient(180deg,#fff 0%,#fbf8f4 100%);box-shadow:0 8px 24px rgba(35,25,16,.06)}
  .tl-cat-item{flex:0 0 calc((100% - 24px)/4);min-width:0;gap:8px;padding:2px 2px 0;border-radius:16px;transition:transform .18s ease,background .18s ease}
  .tl-cat-item:active{transform:scale(.97)}
  .tl-cat-img-wrap{width:66px !important;height:66px !important;min-width:66px;min-height:66px;padding:3px;border:1px solid #e7e0d8;box-shadow:0 5px 16px rgba(17,17,17,.13);background:#f7f3ee}
  .tl-cat-img-wrap img{width:100% !important;height:100% !important;max-width:none !important;object-fit:cover}
  .tl-cat-chip{width:100%;height:100%;font-size:20px;border:0;box-shadow:none}
  .tl-cat-label{font-size:11px;font-weight:800;line-height:1.25;color:#292929;max-width:100%;padding:0 2px}

  .nav-top-cart{display:none !important}
  .hero{padding:32px 20px;border-radius:10px}.hero-title{font-size:24px;letter-spacing:-.4px}.hero-sub{font-size:13.5px;margin-bottom:22px}
  .btn{padding:12px 24px;font-size:12px}
  .product-grid{grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:14px}
  .product-card-body{padding:10px 2px 2px}
  .product-card-name{font-size:12.5px}
  .price-main{font-size:13.5px}
  .card-add-btn{padding:9px 10px;font-size:11px}
  .card-details-btn{padding:9px 10px;font-size:11px}
  .sec-title{font-size:19px}
  .cat-chip{padding:9px 16px;font-size:12.5px}
  .form-grid-2{grid-template-columns:1fr}
  .acc-sidebar{padding:14px;border-radius:12px}
  .acc-avatar-block{display:none}
  .acc-nav{flex-direction:row;flex-wrap:nowrap;overflow-x:auto;gap:4px;padding-bottom:6px;scrollbar-width:none;-webkit-overflow-scrolling:touch}
  .acc-nav::-webkit-scrollbar{display:none}
  .acc-nav-item{flex-shrink:0;padding:8px 14px;font-size:12.5px;white-space:nowrap;border-radius:50px}
  .acc-nav-item svg{display:none}
  .acc-signout-btn{display:none}
  .orders-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:var(--radius-lg)}
  .orders-table{min-width:520px}
  .breadcrumb{font-size:12px;margin-bottom:18px}
  footer{padding:28px 16px}
  .footer-inner{flex-direction:column;align-items:flex-start;gap:12px}
  .footer-links{gap:12px}
  .btn{padding:11px 20px;font-size:13.5px}
  .cart-row{border-radius:12px}
  .product-layout{gap:24px}
  /* Product details must stay inside the phone viewport for every product,
     including long names and wide sale-price combinations. */
  .product-layout > *,
  .product-info,
  .pi-title-row,
  .pi-price-row,
  .pi-cart-row,
  .pi-coupon-row{min-width:0;max-width:100%}
  .coupon-card{min-width:200px}
}

/* ── PRODUCT CARD VARIATION SWATCHES ── */
.pc-swatches{display:flex;gap:5px;flex-wrap:wrap;margin:6px 0 4px}
.pc-selected{font-size:11px;line-height:1.3;color:var(--c-mid);min-height:0}
.pc-selected:empty{display:none}
.pc-swatch{width:20px;height:20px;border-radius:50%;border:2px solid rgba(0,0,0,.12);cursor:pointer;transition:all .15s;flex-shrink:0;padding:0;outline:2.5px solid transparent;outline-offset:2px}
.pc-swatch:hover{outline-color:#aaa}
.pc-swatch.selected{outline-color:var(--c-dark);border-color:transparent}
.pc-sizes{display:flex;gap:4px;flex-wrap:wrap;margin:4px 0}
.pc-size{padding:3px 9px;font-size:11px;font-weight:600;border:1.5px solid var(--c-light);border-radius:6px;background:var(--c-white);color:var(--c-mid);cursor:pointer;transition:all .12s;line-height:1.4}
.pc-size:hover,.pc-size.selected{border-color:var(--c-dark);color:var(--c-dark);background:var(--c-tag)}
.pc-size.unavail{opacity:.35;text-decoration:line-through;cursor:not-allowed}
/* ── HOMEPAGE TIMELINE SECTIONS ── */
.tl-banner-slider{position:relative;overflow:hidden;border-radius:8px;margin-bottom:32px}
.tl-slides{display:flex;direction:ltr;transition:transform .5s cubic-bezier(.4,0,.2,1)}
.tl-slide{min-width:100%;position:relative;direction:rtl}
.tl-slide img{width:100%;display:block;object-fit:cover}
@media(max-width:640px){
  .tl-banner-slider{max-height:none !important;touch-action:pan-y;user-select:none;-webkit-user-select:none}
  .tl-banner-slider.is-touching{cursor:grabbing}
  .tl-slide img{height:56vw !important;max-height:none !important}
}
.tl-slide-link{display:block;position:relative}
.tl-dots{position:absolute;bottom:10px;left:50%;transform:translateX(-50%);display:flex;gap:6px}
.tl-dot{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.5);cursor:pointer;transition:.2s}
.tl-dot.active{background:#fff;width:20px;border-radius:4px}
.tl-arrow{position:absolute;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.45);color:#fff;border:none;width:38px;height:38px;border-radius:50%;cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center;z-index:2;transition:.2s}
.tl-arrow:hover{background:rgba(0,0,0,.7)}
.tl-arrow.prev{left:10px}
.tl-arrow.next{right:10px}
.tl-static-banner{display:block;margin-bottom:28px}
.tl-static-banner img{width:100%;object-fit:cover;border-radius:6px}
/* Category strip */
.tl-cat-strip{display:flex;gap:18px;overflow-x:auto;padding:14px 10px 16px;margin:0 -4px 32px;border-top:1px solid #eee9e2;border-bottom:1px solid #eee9e2;scrollbar-width:none;-webkit-overflow-scrolling:touch;background:#fff}
.tl-cat-strip::-webkit-scrollbar{display:none}
.tl-cat-item{display:flex;flex-direction:column;align-items:center;gap:8px;flex-shrink:0;text-decoration:none;color:inherit;transition:transform .18s ease,background .18s ease}
.tl-cat-item:hover{transform:translateY(-2px)}
.tl-cat-item:hover .tl-cat-img{transform:scale(1.04)}
.tl-cat-img-wrap{width:74px !important;height:74px !important;min-width:74px;min-height:74px;padding:3px;border-radius:50%;overflow:hidden;border:1px solid #e7e0d8;flex-shrink:0;background:#f7f3ee;box-shadow:0 6px 18px rgba(17,17,17,.11)}
.tl-cat-img-wrap img{width:100% !important;height:100% !important;max-width:none !important;object-fit:cover;display:block;border-radius:50%;transition:transform .25s ease}
.tl-cat-chip{width:100%;height:100%;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:22px}
.tl-cat-label{font-size:11.5px;font-weight:750;color:#292929;text-align:center;max-width:80px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
/* Category Cards */
.cc-card{display:block;text-decoration:none;position:relative;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.13);transition:transform .22s ease,box-shadow .22s ease}
.cc-card:hover{transform:scale(1.025);box-shadow:0 10px 36px rgba(0,0,0,.22)}
.cc-card:hover .cc-img{transform:scale(1.07)}
.cc-img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s ease}
.cc-placeholder{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:48px}
.cc-overlay{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.72) 0%,rgba(0,0,0,.22) 55%,transparent 100%)}
.cc-label{position:absolute;bottom:0;left:0;right:0;padding:16px 18px}
.cc-name{color:#fff;font-size:16px;font-weight:800;text-shadow:0 1px 8px rgba(0,0,0,.55);line-height:1.3}
.cc-count{color:rgba(255,255,255,.75);font-size:12px;margin-top:4px;font-weight:500}
@media(max-width:640px){.cc-name{font-size:13px}.cc-label{padding:12px 12px}}
/* Scroll sections */
.tl-scroll-section{overflow-x:auto;scrollbar-width:none;padding-bottom:4px;-webkit-overflow-scrolling:touch}
.tl-scroll-section::-webkit-scrollbar{display:none}
.tl-scroll-track{display:flex;gap:12px}
.tl-scroll-card{flex-shrink:0;width:140px}
.tl-scroll-card .product-card-img{height:196px}
.tl-scroll-wrap{position:relative}
.tl-scroll-arrow{position:absolute;top:calc(50% - 14px);transform:translateY(-50%);background:rgba(0,0,0,.5);color:#fff;border:none;width:36px;height:36px;border-radius:50%;cursor:pointer;font-size:20px;line-height:1;display:flex;align-items:center;justify-content:center;z-index:2;transition:background .2s,opacity .2s;box-shadow:0 2px 8px rgba(0,0,0,.25)}
.tl-scroll-arrow:hover{background:rgba(0,0,0,.75)}
.tl-scroll-arrow.prev{left:-6px}
.tl-scroll-arrow.next{right:-6px}
.tl-scroll-arrow:disabled{opacity:.25;cursor:default;pointer-events:none}
@media(hover:none){.tl-scroll-arrow{display:none !important}}
@media(max-width:768px){.tl-scroll-arrow{display:none !important}}
/* Utility */
.tl-spacer{display:block}
.tl-divider{border:none;border-top:1px solid var(--c-light);margin:8px 0}
.brand-strip{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:32px}
.brand-chip{padding:8px 18px;border:1px solid var(--c-light);border-radius:24px;font-size:13px;font-weight:600;color:var(--c-mid);background:var(--c-white);transition:.15s}
.brand-chip:hover{border-color:var(--c-dark);color:var(--c-dark)}

/* ── Vendor Cards (homepage strip) ─────────────────────────── */
.vendor-card{
  display:flex;flex-direction:column;align-items:center;
  width:120px;flex-shrink:0;text-decoration:none;color:inherit;
  background:#fff;border:1px solid var(--c-light);border-radius:14px;
  padding:14px 10px 12px;transition:box-shadow .2s,transform .15s;
  text-align:center;
}
.vendor-card:hover{box-shadow:0 6px 24px rgba(0,0,0,.1);transform:translateY(-2px);border-color:#ddd}
.vendor-card-logo{
  width:64px;height:64px;border-radius:12px;overflow:hidden;
  background:#f5f5f2;margin-bottom:10px;flex-shrink:0;
  display:flex;align-items:center;justify-content:center;
}
.vendor-card-logo img{width:100%;height:100%;object-fit:cover}
.vendor-card-logo-placeholder{font-size:28px}
.vendor-card-name{font-size:12px;font-weight:700;color:var(--c-dark);line-height:1.3;margin-bottom:4px}
.vendor-card-count{font-size:11px;color:var(--c-mid);margin-bottom:2px}
.vendor-card-rating{font-size:11px;color:var(--c-mid)}

/* ── Vendor banner on product page ──────────────────────────── */
.vendor-banner-card{
  display:flex;align-items:center;justify-content:space-between;
  padding:16px 20px;background:#fafaf8;border:1px solid var(--c-light);
  border-radius:14px;gap:12px;
}
.vendor-banner-left{display:flex;align-items:center;gap:14px;flex:1;min-width:0}
.vendor-banner-logo{
  width:52px;height:52px;border-radius:10px;object-fit:cover;
  border:1px solid var(--c-light);flex-shrink:0;
}
.vendor-banner-logo-ph{
  width:52px;height:52px;border-radius:10px;background:#f0f0ec;
  display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;
}
.vendor-banner-info{min-width:0}
.vendor-banner-name{font-size:15px;font-weight:700;color:var(--c-dark);margin-bottom:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.vendor-banner-meta{font-size:12px;color:var(--c-mid);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.vendor-banner-btn{
  padding:9px 18px;background:var(--c-orange);color:#fff;border-radius:8px;
  font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap;flex-shrink:0;
  transition:background .2s;
}
.vendor-banner-btn:hover{background:#d44f1a}
#storefront-content{display:contents}
#storefront-content[hidden],#nav-loading-shell[hidden],#storefront-content footer[hidden]{display:none!important}
.catalog-view{display:contents}
html.catalog-keep-alive body{height:100dvh;min-height:0;overflow:hidden}
html.catalog-keep-alive body>.nav{flex:none}
html.catalog-keep-alive #storefront-content{display:block;position:relative;flex:1;min-height:0;overflow:hidden}
/* Child transitions can retain inherited visibility briefly. Opacity hides the
   entire old view immediately without unmounting it or resetting its scroll. */
html.catalog-keep-alive .catalog-view{display:block;position:absolute;inset:0;overflow:auto;overscroll-behavior-y:contain;background:var(--c-bg);isolation:isolate;opacity:0;visibility:hidden;pointer-events:none;z-index:0;transition:none}
html.catalog-keep-alive .catalog-view[data-catalog-active="1"]{opacity:1;visibility:visible;pointer-events:auto;z-index:1}
.catalog-view-loading{padding:28px 16px}
.catalog-transient-frame{position:fixed;inset:0;display:block;width:100%;height:100%;border:0;background:var(--c-bg);z-index:100000;visibility:hidden;pointer-events:none}
.catalog-transient-frame[data-ready="1"]{visibility:visible;pointer-events:auto}
.catalog-transient-loading{position:absolute;inset:0;z-index:2;overflow:auto;background:var(--c-bg);padding:28px 16px 96px}
.catalog-transient-loading h1{font-size:22px;margin:0 0 20px;color:var(--c-dark)}
.catalog-transient-loading>*{width:100%;max-width:720px;margin-inline:auto}
.catalog-transient-loading .nav-shell-status a{color:inherit;text-decoration:underline}
.catalog-transient-loading--product{padding:0}
.catalog-transient-loading--product>.catalog-product-preview{max-inline-size:var(--page-max)}
.catalog-product-breadcrumb{align-items:baseline}
.catalog-product-breadcrumb strong{min-inline-size:0;overflow-wrap:anywhere}
.catalog-product-breadcrumb a:hover{text-decoration:underline}
.catalog-product-preview .gallery-arrow{display:grid;place-items:center}
.catalog-product-info{min-inline-size:0}
.catalog-product-info h1{font-size:26px;line-height:1.28;overflow-wrap:anywhere;margin-block-end:16px}
.catalog-product-details{border-block-start:1px solid var(--c-light);padding-block-start:12px}
.catalog-product-details .nav-shell-block{block-size:12px;margin-block:10px;border-radius:4px}
.catalog-product-details .nav-shell-block:nth-child(2){inline-size:85%}
.catalog-product-details .nav-shell-block:nth-child(3){inline-size:55%}
@media(max-width:600px){
  .catalog-product-info h1{font-size:20px}
}
#nav-loading-shell{box-sizing:border-box;width:100%;max-width:1280px;margin:0 auto;padding:28px 16px 96px;min-height:65vh}
#nav-loading-shell h1{font-size:22px;margin:0 0 20px;color:var(--c-dark)}
.nav-shell-shapes{display:grid;width:100%;gap:14px}
.nav-shell-shapes--home,.nav-shell-shapes--shop{grid-template-columns:repeat(2,minmax(0,1fr))}
.nav-shell-block{height:90px;border-radius:14px;background:linear-gradient(100deg,#f3f3f1 20%,#fafafa 40%,#f3f3f1 60%);background-size:200% 100%;animation:nav-shell-pulse 1.5s ease-in-out infinite}
.nav-shell-shapes--home .nav-shell-block:first-child,.nav-shell-shapes--shop .nav-shell-block:first-child{grid-column:1/-1;height:70px}
.nav-shell-shapes--home .nav-shell-block:not(:first-child),.nav-shell-shapes--shop .nav-shell-block:not(:first-child){height:180px}
.nav-shell-shapes--cart .nav-shell-block{height:106px;position:relative;border:1px solid #eaeaea;background:#fff;animation:none}
.nav-shell-shapes--cart .nav-shell-block::before{content:'';position:absolute;inset-block:14px;inset-inline-start:14px;width:76px;border-radius:10px;background:#f1f1ef}
.nav-shell-shapes--cart .nav-shell-block::after{content:'';position:absolute;inset-block-start:24px;inset-inline-start:104px;inset-inline-end:18px;height:55px;background:linear-gradient(#ededeb,#ededeb) 0 0/80% 12px no-repeat,linear-gradient(#f4f4f2,#f4f4f2) 0 22px/55% 9px no-repeat,linear-gradient(#ededeb,#ededeb) 0 43px/38% 10px no-repeat}
.nav-shell-status{margin:20px 0;color:var(--c-mid);font-size:13px}
.nav-shell-status button{border:0;background:none;padding:0;text-decoration:underline;cursor:pointer;font:inherit;color:inherit}
@keyframes nav-shell-pulse{to{background-position:-200% 0}}
@media(prefers-reduced-motion:reduce){.nav-shell-block{animation:none}}
.cart-button-content{display:inline-flex;align-items:center;justify-content:center;gap:.5em;max-inline-size:100%;vertical-align:middle}
.cart-button-spinner{flex:none;inline-size:clamp(12px,1em,18px);block-size:clamp(12px,1em,18px);border:2px solid currentColor;border-inline-end-color:transparent;border-radius:50%;animation:cart-button-spin .7s linear infinite}
button.cart-button-pending:disabled{opacity:1!important;cursor:progress!important}
.cart-request-status{position:absolute;inline-size:1px;block-size:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
@keyframes cart-button-spin{to{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.cart-button-spinner{animation:none}}
</style>
@stack('styles')
<link rel="stylesheet" href="{{ asset('css/shop-product-card.css') }}?v={{ filemtime(public_path('css/shop-product-card.css')) }}">
<link rel="stylesheet" href="{{ asset('css/product-card-sizing.css') }}?v={{ filemtime(public_path('css/product-card-sizing.css')) }}">
<link rel="stylesheet" href="{{ asset('css/product-gallery.css') }}?v={{ filemtime(public_path('css/product-gallery.css')) }}">
<link rel="stylesheet" href="{{ asset('css/storefront-header.css') }}?v={{ filemtime(public_path('css/storefront-header.css')) }}-4">
<link rel="stylesheet" href="{{ asset('css/storefront-search.css') }}?v={{ filemtime(public_path('css/storefront-search.css')) }}">
<link rel="stylesheet" href="{{ asset('css/page-loading.css') }}?v={{ filemtime(public_path('css/page-loading.css')) }}">
<script src="{{ asset('js/storefront-header.js') }}?v={{ filemtime(public_path('js/storefront-header.js')) }}" defer></script>
<script src="{{ asset('js/storefront-search.js') }}?v={{ filemtime(public_path('js/storefront-search.js')) }}" defer></script>
</head>
<body class="{{ trim(($suppressMobileNav ? 'mobile-auth-screen ' : '') . ($isLoginPage ? 'mobile-auth-login ' : '') . ($isAccountPage ? 'account-page' : '')) }}">

<svg width="0" height="0" style="position:absolute;pointer-events:none" aria-hidden="true" focusable="false">
  <defs>
    <filter id="liquid-glass" x="0" y="0" width="100%" height="100%">
      <feTurbulence type="fractalNoise" baseFrequency="0.008 0.012" numOctaves="2" seed="3" result="noise"/>
      <feGaussianBlur in="noise" stdDeviation="3" result="softNoise"/>
      <feDisplacementMap in="SourceGraphic" in2="softNoise" scale="45" xChannelSelector="R" yChannelSelector="G"/>
    </filter>
  </defs>
</svg>

<!-- NAV -->
<nav class="nav storefront-header{{ $headerIsArabic ? ' nav--rtl' : '' }}" aria-label="{{ $headerIsArabic ? 'التنقل الرئيسي' : 'Main navigation' }}" dir="{{ $headerIsArabic ? 'rtl' : 'ltr' }}">
  <div class="nav-inner">
    <span class="nav-glass" aria-hidden="true"></span>
    <button type="button" class="nav-hamburger" id="nav-hamburger" onclick="toggleMobileMenu(this)" aria-label="{{ $mobileMenuLabel }}" aria-controls="nav-mobile-menu" aria-expanded="false" aria-haspopup="dialog">
      <span></span><span></span><span></span>
    </button>
    <a href="{{ route('home') }}" class="nav-logo">Ramo<span>Store</span></a>
    <div class="nav-links">
      <a href="{{ route('home') }}"  class="{{ request()->routeIs('home') ? 'active' : '' }}">{{ $headerHomeLabel }}</a>
      <a href="{{ route('shop') }}"  class="{{ request()->routeIs('shop') ? 'active' : '' }}">{{ $headerShopLabel }}</a>
      <a href="{{ route('offers') }}" class="{{ request()->routeIs('offers') ? 'active' : '' }}">{{ $headerOffersLabel }}</a>
      <a href="{{ route('order.track') }}" class="{{ request()->routeIs('order.track*') ? 'active' : '' }}">{{ $headerTrackOrderLabel }}</a>
    </div>
    <form action="{{ route('search') }}" method="GET" class="search-form header-search-form" role="search">
      <div class="search-field">
        <span class="nav-glass" aria-hidden="true"></span>
        <button type="submit" aria-label="{{ $headerSearchActionLabel }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></svg>
        </button>
        <input type="search" name="q" dir="auto" aria-label="{{ $headerSearchActionLabel }}"
               placeholder="{{ $headerSearchActionLabel }}" autocomplete="off" enterkeyhint="search"
               required pattern=".*\S.*" maxlength="120">
      </div>
      <ul class="search-suggestions" data-suggestions-url="{{ route('search.suggestions', [], false) }}"
          aria-label="{{ $headerIsArabic ? 'منتجات مقترحة' : 'Suggested products' }}" hidden></ul>
    </form>
    <a class="header-search-link" href="{{ route('search') }}" aria-label="{{ $headerSearchActionLabel }}" @if(request()->routeIs('search')) aria-current="page" @endif>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></svg>
      <span>{{ $headerSearchActionLabel }}</span>
    </a>
    <div class="nav-actions">
      <a
        href="{{ route('language.switch', ['lang' => $timelineNextLocale]) }}?redirect={{ urlencode(request()->fullUrl()) }}"
        class="nav-language-btn"
        target="_top"
        lang="{{ $timelineNextLocale }}"
        dir="ltr"
        title="{{ $timelineSwitchTitle }}"
        aria-label="{{ $timelineSwitchTitle }}"
      >{{ $timelineSwitchLabel }}</a>

      {{-- Offers & Coupons --}}
      <a href="{{ route('offers') }}" class="nav-icon-btn nav-offers-shortcut" title="{{ $headerOffersLabel }}" aria-label="{{ $headerOffersLabel }}">
        <svg class="nav-action-icon nav-offers-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7"/><path d="M2 7h20v5H2z"/><path d="M12 7v14"/><path d="M12 7H8.5a2.5 2.5 0 1 1 2.5-2.5V7Z"/><path d="M12 7h3.5A2.5 2.5 0 1 0 13 4.5V7Z"/></svg>
      </a>

      {{-- Wishlist --}}
      <a href="{{ route('wishlist') }}" class="nav-icon-btn nav-wishlist-shortcut" title="{{ $headerWishlistLabel }}" aria-label="{{ $headerWishlistLabel }}">
        <svg class="nav-action-icon nav-wishlist-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z"/></svg>
        @php
          $wCount = Auth::check()
            ? \Illuminate\Support\Facades\DB::table('wishlists')->where('user_id', Auth::id())->count()
            : count(session('ramo_wishlist', []));
        @endphp
        <span class="nav-badge" id="wishlist-badge" style="display:{{ $wCount ? 'flex' : 'none' }}">{{ $wCount }}</span>
      </a>

      <a href="{{ route('account.notifications') }}" class="nav-icon-btn nav-notifications-top"
         title="{{ $headerNotificationsLabel }}" aria-label="{{ $headerNotificationsLabel }}" data-notifications-link
         @if(request()->routeIs('account.notifications')) aria-current="page" @endif>
        @include('web.partials.notification-bell')
        <span class="nav-badge nav-notifications-badge" data-notifications-count hidden aria-hidden="true"></span>
      </a>

      {{-- Cart --}}
      <a href="{{ route('cart') }}" class="nav-icon-btn nav-top-cart" title="{{ $headerCartLabel }}" aria-label="{{ $headerCartLabel }}">
        <svg class="nav-action-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><path d="M10 8V5m0 0L8.5 6.5M10 5l1.5 1.5"/></svg>
        @php
          $cCount = Auth::check()
            ? \Illuminate\Support\Facades\DB::table('cart_items')->where('user_id', Auth::id())->count()
            : count(session('ramo_cart', []));
        @endphp
        @if($cCount)<span class="nav-badge" id="cart-badge">{{ $cCount }}</span>@endif
      </a>

      {{-- Admin dropdown --}}
      @auth
        @php
          $__u = Auth::user();
          $__isAdmin = $__u->email === 'adminramoui@gmail.com'
            || str_contains((string)$__u->role, 'admin');
        @endphp
        @if($__isAdmin)
          <div class="nav-portal" id="admin-portal">
            <button class="nav-dashboard-btn" onclick="togglePortal('admin-portal',event)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
              {{ $headerAdminPanelLabel }}
              <svg class="caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="11" height="11"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div class="nav-portal-dropdown">
              <span class="nav-glass" aria-hidden="true"></span>
              <a href="{{ route('admin.dashboard') }}" class="nav-portal-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                Dashboard
              </a>
              <a href="/api-guide.html" target="_blank" class="nav-portal-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                API Docs
              </a>
              <hr class="nav-portal-divider">
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-portal-item danger">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                  Sign Out
                </button>
              </form>
            </div>
          </div>
        @endif
      @endauth

      {{-- Vendor dropdown --}}
      @if(auth()->guard('vendor_web')->check())
        @php $__vw = auth()->guard('vendor_web')->user(); @endphp
        <div class="nav-portal" id="vendor-portal">
          <button class="nav-dashboard-btn nav-dashboard-vendor" onclick="togglePortal('vendor-portal',event)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            {{ Str::limit($__vw->shop_name, 14) }}
            <svg class="caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="11" height="11"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
          <div class="nav-portal-dropdown">
              <span class="nav-glass" aria-hidden="true"></span>
            <a href="{{ route('vendor.dashboard') }}" class="nav-portal-item">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
              My Dashboard
            </a>
            <a href="{{ route('vendor.store', $__vw->id) }}" target="_blank" class="nav-portal-item">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
              My Store
            </a>
            <hr class="nav-portal-divider">
            <form method="POST" action="{{ route('vendor.logout') }}">
              @csrf
              <button type="submit" class="nav-portal-item danger">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Sign Out
              </button>
            </form>
          </div>
        </div>
      @endif

      {{-- Account --}}
      @auth
        @php
          $__au = Auth::user();
          $__accountDisplayName = Str::limit($__au->first_name ?: $__au->name, 12);
        @endphp
        <div class="nav-portal" id="account-portal">
          <button class="nav-user-btn nav-account-btn" onclick="togglePortal('account-portal',event)" style="padding:7px 12px">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            {{ $__accountDisplayName }}
            <svg class="caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="11" height="11"><polyline points="6 9 12 15 18 9"/></svg>
          </button>
          <div class="nav-portal-dropdown" style="right:0;left:auto">
            <span class="nav-glass" aria-hidden="true"></span>
            <a href="{{ route('account.profile') }}" class="nav-portal-item">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              {{ $headerProfileLabel }}
            </a>
            <a href="{{ route('account.orders') }}" class="nav-portal-item">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>
              {{ $headerMyOrdersLabel }}
            </a>
            <a href="{{ route('wishlist') }}" class="nav-portal-item">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
              {{ $headerWishlistLabel }}
            </a>
            <hr class="nav-portal-divider">
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="nav-portal-item danger">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                {{ $headerSignOutLabel }}
              </button>
            </form>
          </div>
        </div>
      @else
        <a href="{{ route('login') }}" class="nav-user-btn nav-signin-btn">{{ $headerSignInLabel }}</a>
      @endauth
    </div>
  </div>
</nav>

<!-- SHARED MENU -->
@include('web.partials.storefront-menu')

@if($catalogKeepAlive)
  <template id="storefront-search-entry" data-title="{{ $headerIsArabic ? 'البحث' : 'Search' }} — Ramo Store">
    <div class="page search-page search-entry-page" dir="{{ $headerIsArabic ? 'rtl' : 'ltr' }}">
      @include('web.partials.search-form', ['searchRtl' => $headerIsArabic, 'q' => '', 'filters' => [], 'searchFormId' => 'search-entry'])
    </div>
  </template>
@endif

<div id="storefront-content">
@if($catalogKeepAlive)<div id="catalog-view-initial" class="catalog-view" data-catalog-view="{{ request()->getRequestUri() }}" data-catalog-active="1">@endif
@yield('content')

<!-- FOOTER -->
<footer dir="{{ $headerIsArabic ? 'rtl' : 'ltr' }}">
  <div class="footer-inner">
    <div class="footer-logo">Ramo<span>Store</span></div>
    <div class="footer-links">
      <a href="{{ route('home') }}">{{ $headerHomeLabel }}</a>
      <a href="{{ route('shop') }}">{{ $headerShopLabel }}</a>
      <a href="{{ route('wishlist') }}">{{ $headerWishlistLabel }}</a>
      <a href="{{ route('cart') }}">{{ $headerCartLabel }}</a>
      @auth<a href="{{ route('account.orders') }}">{{ $headerMyOrdersLabel }}</a>@endauth
      <a href="{{ route('policy.shipping') }}">{{ $headerIsArabic ? 'الشحن والتوصيل' : 'Shipping' }}</a>
      <a href="{{ route('policy.returns') }}">{{ $headerIsArabic ? 'الاسترجاع والاستبدال' : 'Returns' }}</a>
      <a href="{{ route('policy.payment') }}">{{ $headerIsArabic ? 'معلومات الدفع' : 'Payment' }}</a>
      <a href="{{ route('policy.privacy') }}">{{ $headerIsArabic ? 'الخصوصية' : 'Privacy' }}</a>
      <a href="{{ route('policy.terms') }}">{{ $headerIsArabic ? 'الشروط والأحكام' : 'Terms' }}</a>
      <a href="{{ route('policy.contact') }}">{{ $headerIsArabic ? 'تواصل معانا' : 'Contact' }}</a>
      <a href="{{ route('vendor.register') }}" target="_blank" rel="noopener noreferrer" onclick="event.preventDefault(); window.open(this.href, '_blank', 'noopener,noreferrer');" style="color:var(--c-orange);font-weight:600">{{ $headerIsArabic ? 'بيع على رامو' : 'Sell on Ramo' }}</a>
    </div>
    <div class="footer-note">© {{ date('Y') }} RamoStore. {{ $headerIsArabic ? 'كل الحقوق محفوظة.' : 'All rights reserved.' }}</div>
  </div>
</footer>
@if($catalogKeepAlive)</div>@endif
</div>
<div id="nav-loading-shell" hidden role="status" aria-live="polite" aria-busy="true"></div>

<!-- TOAST -->
<div id="cart-request-status" class="cart-request-status" role="status" aria-live="polite" aria-atomic="true"></div>
<div class="toast" id="toast" role="status" hidden>
  <span id="toast-icon" aria-hidden="true">🛍️</span>
  <span id="toast-msg"></span>
</div>

<!-- ADDED-TO-CART DRAWER -->
<div class="atc-overlay" id="atc-overlay" onclick="closeAtcDrawer()"></div>
<div class="atc-drawer" id="atc-drawer" role="dialog" aria-modal="true" aria-labelledby="atc-title" aria-hidden="true" dir="{{ $headerIsArabic ? 'rtl' : 'ltr' }}">
  <div class="atc-drawer-grab" aria-hidden="true"></div>
  <div class="atc-drawer-head">
    <div class="atc-drawer-title" id="atc-title"><span class="atc-check">✓</span><span class="atc-drawer-title-wrap"><span>{{ $headerIsArabic ? 'اتضاف للسلة' : 'Added to cart' }}</span><span class="atc-drawer-subtitle">{{ $headerIsArabic ? 'المنتج جاهز تراجعه' : 'Your item is ready to review' }}</span></span></div>
    <button class="atc-close" onclick="closeAtcDrawer()" aria-label="{{ $headerIsArabic ? 'اقفل نافذة السلة' : 'Close added to cart panel' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg><span>{{ $headerIsArabic ? 'قفل' : 'Close' }}</span></button>
  </div>
  <div class="atc-items-list" id="atc-items-list"></div>
  <div class="atc-drawer-footer">
    <div class="atc-subtotal-row">
      <span>{{ $headerIsArabic ? 'الإجمالي الفرعي' : 'Subtotal' }}</span>
      <span id="atc-subtotal">EGP 0.00</span>
    </div>
    <a href="{{ route('checkout') }}" class="atc-btn-checkout" id="atc-checkout-now">{{ $headerIsArabic ? 'إتمام الطلب' : 'Checkout Now' }}</a>
    <a href="{{ route('cart') }}" class="atc-btn-primary" id="atc-go-cart">{{ $headerIsArabic ? 'روح للسلة' : 'Go to Cart' }}</a>
    <button class="atc-btn-secondary" onclick="closeAtcDrawer()">{{ $headerIsArabic ? 'كمّل تسوّق' : 'Continue Shopping' }}</button>
  </div>
</div>

<!-- MOBILE BOTTOM NAV -->
<nav id="mob-nav" class="{{ $headerIsArabic ? 'mob-nav--rtl' : '' }}" style="display:none" dir="{{ $headerIsArabic ? 'rtl' : 'ltr' }}"
     aria-label="{{ $headerIsArabic ? 'التنقل السفلي' : 'Bottom navigation' }}">
  <span class="nav-glass" aria-hidden="true"></span>
  <a href="{{ route('home') }}" @if(request()->routeIs('home')) class="on" aria-current="page" @endif>
    <span class="mn-icon">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="m3 10 9-7 9 7M5 9v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9M10 20v-6h4v6"/></svg>
    </span>
    <span class="mn-label">{{ $mobileHomeLabel }}</span>
  </a>
  <a href="{{ route('shop') }}" @if(request()->routeIs('shop')) class="on" aria-current="page" @endif>
    <span class="mn-icon">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M5 10v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-9M9 20v-6h6v6M3 8l2-4h14l2 4v2H3zM9 4l-1 6m7-6 1 6"/></svg>
    </span>
    <span class="mn-label">{{ $mobileShopLabel }}</span>
  </a>
  <a href="{{ route('cart') }}" @if(request()->routeIs('cart')) class="on" aria-current="page" @endif>
    <span class="mn-icon">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M3 4h2l2.6 10.4A2 2 0 0 0 9.5 16h8.8a2 2 0 0 0 1.9-1.5L22 8H6"/><circle cx="9.5" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
      <span class="mn-badge" id="mn-cart-badge" @if(!($cCount ?? 0)) hidden @endif>{{ $cCount ?? 0 }}</span>
    </span>
    <span class="mn-label">{{ $mobileCartLabel }}</span>
  </a>
  @auth
  <a href="{{ route('account.hub') }}" @if(request()->routeIs('account.*')) class="on" aria-current="page" @endif>
    <span class="mn-icon">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="9" r="2.75"/><path d="M6.5 19a6 6 0 0 1 11 0"/></svg>
    </span>
    <span class="mn-label">{{ $mobileAccountLabel }}</span>
  </a>
  @else
  <a href="{{ route('login') }}" @if(request()->routeIs('login')) class="on" aria-current="page" @endif>
    <span class="mn-icon">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M13 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5M3 12h12m-4-4 4 4-4 4"/></svg>
    </span>
    <span class="mn-label">{{ $mobileSignInLabel }}</span>
  </a>
  @endauth
</nav>

<script>
function fetchStorefrontJson(url) {
  return fetch(url, { cache: 'no-store', headers: { Accept: 'application/json' } })
    .then(response => response.ok ? response.json() : null)
    .catch(() => null);
}
// One authenticated request supplies all three badges on a full page load.
const initialStorefrontState = fetchStorefrontJson(@json(route('storefront.state', [], false)));
</script>
@auth
<script>
(() => {
  const label = @json($headerNotificationsLabel);
  const unreadLabel = @json($headerIsArabic ? 'غير مقروء' : 'unread');
  const storageKey = @json('notifications:unread:' . auth()->id());
  let loading = false;
  let readVersion = 0;
  let snapshot = null;

  try { snapshot = JSON.parse(sessionStorage.getItem(storageKey)); } catch {}

  function rememberUnreadCount(unread) {
    snapshot = { unread, expiresAt: Date.now() + 25000 };
    try { sessionStorage.setItem(storageKey, JSON.stringify(snapshot)); } catch {}
    showUnreadCount(unread);
  }

  function showUnreadCount(unread) {
    document.querySelectorAll('[data-notifications-link]').forEach(link => {
      const badge = link.querySelector('[data-notifications-count]');
      badge.hidden = !unread;
      badge.textContent = unread > 99 ? '99+' : unread;
      link.setAttribute('aria-label', unread ? label + ', ' + unread + ' ' + unreadLabel : label);
    });
  }

  async function refreshUnreadCount(initial = false) {
    if (document.hidden || loading) return;
    if (snapshot && Date.now() < snapshot.expiresAt) {
      showUnreadCount(snapshot.unread);
      return;
    }
    loading = true;
    const version = readVersion;
    try {
      const state = initial === true ? await initialStorefrontState
        : await fetchStorefrontJson(@json(route('account.notifications.unread', [], false)));
      if (version === readVersion && Number.isInteger(state?.unread)) rememberUnreadCount(state.unread);
    } catch {
      // The inbox link remains available if the unread count cannot be loaded.
    } finally {
      loading = false;
    }
  }

  // Keep the request in the outer document so navigating away from an embedded
  // inbox cannot discard the confirmed badge update.
  window.markStorefrontNotificationsRead = async (url, token, payload) => {
    const response = await fetch(url, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
      body: JSON.stringify(payload),
      keepalive: true,
    });
    if (!response.ok) throw new Error('Unable to mark notifications as read');
    const { unread } = await response.json();
    if (!Number.isInteger(unread) || unread < 0) throw new Error('Invalid unread count');
    document.dispatchEvent(new CustomEvent('notifications:read', { detail: unread }));
    return unread;
  };

  refreshUnreadCount(true);
  document.addEventListener('notifications:read', event => {
    readVersion++;
    rememberUnreadCount(event.detail);
  });
  window.addEventListener('storage', event => {
    if (event.storageArea !== sessionStorage || event.key !== storageKey
        || event.newValue !== sessionStorage.getItem(storageKey)) return;
    try {
      const latest = JSON.parse(event.newValue);
      if (!Number.isInteger(latest?.unread) || latest.unread < 0) return;
      readVersion++;
      snapshot = latest;
      showUnreadCount(latest.unread);
    } catch {}
  });
  window.addEventListener('pageshow', event => { if (event.persisted) refreshUnreadCount(); });
  document.addEventListener('catalog:shown', refreshUnreadCount);
  document.addEventListener('visibilitychange', refreshUnreadCount);
  window.setInterval(refreshUnreadCount, 30000);
})();
</script>
@endauth

<script src="{{ asset('js/cart-feedback.js') }}?v={{ filemtime(public_path('js/cart-feedback.js')) }}"></script>
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const STOREFRONT_IS_AR = {{ $headerIsArabic ? 'true' : 'false' }};
const STOREFRONT_COPY = STOREFRONT_IS_AR ? {
  addError: 'مش قادرين نضيف المنتج للسلة دلوقتي.',
  networkError: 'في مشكلة في الاتصال، جرّب تاني.',
  adding: 'بنضيف للسلة…',
  added: 'اتضاف للسلة.',
  slowCart: 'الطلب واخد وقت أطول من المعتاد. راجع السلة قبل ما تحاول تاني.',
  sessionExpired: 'الجلسة انتهت. حدّث الصفحة وحاول تاني.',
  cart: 'روح للسلة',
  sku: 'كود المنتج',
  quantity: 'الكمية',
  color: 'اللون',
  size: 'المقاس',
  add: 'ضيف للسلة',
  addedPartial: 'في اختيارات ما اتضافتش.',
  unavailable: 'مش متاح',
  saved: 'اتحفظ في المفضلة',
  removed: 'اتشال من المفضلة',
  addWishlist: 'ضيف للمفضلة',
  removeWishlist: 'شيل من المفضلة'
} : {
  addError: 'Could not add to cart.',
  networkError: 'Network error. Try again.',
  adding: 'Adding…',
  added: 'Added to cart.',
  slowCart: 'This is taking longer than expected. Check your cart before trying again.',
  sessionExpired: 'Your session expired. Refresh the page and try again.',
  cart: 'Go to Cart',
  sku: 'SKU',
  quantity: 'Qty',
  color: 'Color',
  size: 'Size',
  add: 'Add to Cart',
  addedPartial: 'Some selected variations could not be added.',
  unavailable: 'Out of Stock',
  saved: 'Saved to Wishlist',
  removed: 'Removed from Wishlist',
  addWishlist: 'Add to Wishlist',
  removeWishlist: 'Remove from Wishlist'
};

// ── Device-side page cache (Home + Shop) ──────────────────────────────────
// Registers a Service Worker that caches these two pages in the browser's
// own Cache Storage (nothing stored on the backend). Repeat visits render
// instantly from that cache while a background request refreshes it for
// next time. See public/sw.js for the caching strategy.
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function () {
    navigator.serviceWorker.register('/sw.js?v=cache-disabled-v9').catch(function () {});
  });
}

// Whatever the page shipped with for the cart badge count may be a stale
// cached copy — always reconcile it against the live count right after paint.
(function () {
  let cartRefreshVersion = 0;
  async function refreshCartBadgeFromServer(initial = false) {
    const version = ++cartRefreshVersion;
    const data = initial === true ? (await initialStorefrontState)?.cart
      : await fetchStorefrontJson(@json(route('cart.count', [], false)));
    if (version === cartRefreshVersion && Number.isInteger(data?.count)) updateCartBadge(data.count);
  }
  refreshCartBadgeFromServer(true);
  window.addEventListener('pageshow', event => { if (event.persisted) refreshCartBadgeFromServer(); });
  window.addEventListener('cart:updated', event => {
    if (Number.isInteger(event.detail?.count)) {
      ++cartRefreshVersion;
      updateCartBadge(event.detail.count);
    } else {
      refreshCartBadgeFromServer();
    }
  });
  document.addEventListener('catalog:shown', refreshCartBadgeFromServer);
})();

// Keep fixed mobile controls attached to the visible page edge while Chrome's
// address bar expands or collapses during scrolling on Android.
(function syncMobileNavigationToVisualViewport() {
  if (!window.visualViewport) return;

  const root = document.documentElement;
  let frameId = null;
  const sync = function () {
    if (frameId) cancelAnimationFrame(frameId);
    frameId = requestAnimationFrame(function () {
      const visualBottom = window.visualViewport.offsetTop + window.visualViewport.height;
      const compensation = Math.max(0, Math.round(root.clientHeight - visualBottom));
      root.style.setProperty('--mobile-nav-viewport-offset', compensation + 'px');
      frameId = null;
    });
  };

  window.visualViewport.addEventListener('resize', sync);
  window.visualViewport.addEventListener('scroll', sync);
  window.addEventListener('resize', sync, { passive: true });
  window.addEventListener('pageshow', sync, { passive: true });
  sync();
})();

function toggleMobileMenu(opener = null) {
  if (window.RamoHeader) return window.RamoHeader.toggle(opener);
  const menu = document.getElementById('nav-mobile-menu');
  const btn  = document.getElementById('nav-hamburger');
  const open = menu.classList.toggle('open');
  btn.classList.toggle('open', open);
  menu.inert = !open;
  menu.setAttribute('aria-hidden', String(!open));
  [btn, document.getElementById('mobile-menu-trigger')].filter(Boolean).forEach(button => button.setAttribute('aria-expanded', String(open)));
  document.body.style.overflow = open ? 'hidden' : '';
}
function closeMobileMenu() {
  if (window.RamoHeader) return window.RamoHeader.setOpen(false);
  const menu = document.getElementById('nav-mobile-menu');
  menu.classList.remove('open');
  menu.inert = true;
  menu.setAttribute('aria-hidden', 'true');
  [document.getElementById('nav-hamburger'), document.getElementById('mobile-menu-trigger')].filter(Boolean).forEach(button => {
    button.classList.remove('open');
    button.setAttribute('aria-expanded', 'false');
  });
  document.body.style.overflow = '';
}
document.getElementById('nav-mobile-menu')?.querySelectorAll('a').forEach(a => a.addEventListener('click', closeMobileMenu));

function togglePortal(id, e) {
  if (e) e.stopPropagation();
  const el = document.getElementById(id);
  const isOpen = el.classList.contains('open');
  document.querySelectorAll('.nav-portal.open').forEach(p => p.classList.remove('open'));
  if (!isOpen) el.classList.add('open');
}
document.addEventListener('click', function(e) {
  if (!e.target.closest('.nav-portal')) {
    document.querySelectorAll('.nav-portal.open').forEach(p => p.classList.remove('open'));
  }
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    document.querySelectorAll('.nav-portal.open').forEach(p => p.classList.remove('open'));
  }
});

function notifyProductCartAddFinished(success, failedItems = []) {
  if (typeof window.productCartAddFinished === 'function') {
    window.productCartAddFinished(Boolean(success), failedItems);
  }
}

function showToast(msg, type = 'default') {
  const t = document.getElementById('toast');
  const message = document.getElementById('toast-msg');
  t.hidden = false;
  t.className = 'toast show' + (type === 'ok' ? ' toast-ok' : type === 'err' ? ' toast-err' : '');
  message.textContent = msg;
  clearTimeout(t._timer);
  t._timer = setTimeout(() => {
    t.hidden = true;
    t.classList.remove('show');
    message.textContent = '';
  }, 3200);
}

// Cart badge update (top nav + bottom nav)
function updateCartBadge(count) {
  // Top nav badge
  let badge = document.getElementById('cart-badge');
  if (!badge && count > 0) {
    const btn = document.querySelector('a.nav-top-cart');
    if (btn) { badge = document.createElement('span'); badge.id='cart-badge'; badge.className='nav-badge'; btn.appendChild(badge); }
  }
  if (badge) { badge.textContent = count; badge.style.display = count > 0 ? 'flex' : 'none'; }
  // Mobile bottom-nav cart badge
  const mnBadge = document.getElementById('mn-cart-badge');
  if (mnBadge) {
    mnBadge.textContent = count;
    mnBadge.hidden = count <= 0;
  }
}

function showCartErrors(messages) {
  CartFeedback.announce(messages.join(' • '));
  if (window.showProductCartErrors?.(messages)) return;
  showToast(messages.join(' • '), 'err');
}

function cartRequestError(error) {
  if (error.name === 'AbortError') return STOREFRONT_COPY.slowCart;
  if (error.status === 401 || error.status === 419) return STOREFRONT_COPY.sessionExpired;
  return STOREFRONT_COPY.networkError;
}

// Add to cart (AJAX)
async function addToCart(productId, name, price, image, variationId = null, qty = 1, varLabel = null, oldPrice = null, source = null) {
  if (!CartFeedback.begin(source, STOREFRONT_COPY.adding)) return;
  try {
    const data = await CartFeedback.request('/cart/add', { product_id: productId, variation_id: variationId, qty }, CSRF_TOKEN);
    if (Array.isArray(data.items)) window.dispatchEvent(new CustomEvent('cart:updated', { detail: data }));
    if (data.success) {
      updateCartBadge(data.count);
      CartFeedback.announce(STOREFRONT_COPY.added);
      openAtcDrawer({ image, oldPrice, varLabel, items: data.items, count: data.count, cartTotal: data.cart_total, rowId: data.row_id });
      notifyProductCartAddFinished(true);
    } else {
      showCartErrors([data.message || STOREFRONT_COPY.addError]);
      notifyProductCartAddFinished(false);
    }
  } catch(e) {
    showCartErrors([cartRequestError(e)]);
    notifyProductCartAddFinished(false);
  } finally {
    CartFeedback.end(source);
  }
}

function showBulkAddFailures(data) {
  const failures = Array.isArray(data.failed_items) ? data.failed_items : [];
  if (!failures.length) {
    showCartErrors([data.message || STOREFRONT_COPY.addError]);
    return;
  }

  const messages = failures.map((failed) => {
    const attrs = failed.attributes && typeof failed.attributes === 'object'
      ? Object.entries(failed.attributes).filter(([key]) => !key.trim().startsWith('_')).map(([k, v]) => `${k}: ${v}`).join(', ')
      : '';
    return attrs ? `${attrs}: ${failed.message || STOREFRONT_COPY.addError}` : (failed.message || STOREFRONT_COPY.addError);
  });

  // The backend message contains the actual reason for every rejected variation
  // (stock, minimum, or per-order limit), including when none could be added.
  showCartErrors(messages);
}

// Add multiple variations to cart in one request.
async function addMultipleToCart(productId, items) {
  try {
    const data = await CartFeedback.request('/cart/add-multiple', { product_id: productId, items }, CSRF_TOKEN);
    if (Array.isArray(data.items)) window.dispatchEvent(new CustomEvent('cart:updated', { detail: data }));
    if (data.success) {
      updateCartBadge(data.count);
      CartFeedback.announce(STOREFRONT_COPY.added);
      openAtcDrawer({ items: data.items, count: data.count, cartTotal: data.cart_total, rowIds: data.row_ids || [] });
      if (data.failed_items && data.failed_items.length) showBulkAddFailures(data);
      notifyProductCartAddFinished(true, data.failed_items);
    } else {
      showBulkAddFailures(data);
      notifyProductCartAddFinished(false);
    }
  } catch (e) {
    showCartErrors([cartRequestError(e)]);
    notifyProductCartAddFinished(false);
  }
}

// ── Added-to-cart drawer ─────────────────────────────────────────────
function openAtcDrawer({ image, oldPrice, varLabel, items, count, cartTotal, rowId, rowIds = [] }) {
  const list = document.getElementById('atc-items-list');
  list.innerHTML = '';

  (items || []).slice().reverse().forEach(item => {
    const isNew = (rowId && item.rowId === rowId) || rowIds.includes(item.rowId);
    const attributeLabels = @json(\App\Support\StorefrontPresentation::attributeLabels($headerIsArabic));
    const valueLabels = @json(\App\Support\StorefrontPresentation::valueLabels($headerIsArabic));
    const attrs = item.attrs && typeof item.attrs === 'object' ? Object.entries(item.attrs).filter(([key]) => !key.trim().startsWith('_')).map(([k,v]) => `${attributeLabels[k.toLowerCase()] || k}: ${valueLabels[String(v).toLowerCase()] || v}`).join(' · ') : (varLabel && isNew ? varLabel : '');
    const metaParts = [];
    if (attrs) metaParts.push(attrs);
    if (item.qty > 1) metaParts.push(STOREFRONT_COPY.quantity + ': ' + item.qty);

    const row = document.createElement('div');
    row.className = 'atc-item' + (isNew ? ' atc-item-new' : '');

    const image = document.createElement('img');
    const imageUrl = typeof item.image === 'string' && /^(?:https?:\/\/|\/)/i.test(item.image) ? item.image : '';
    if (imageUrl) image.src = imageUrl;
    image.alt = String(item.name ?? '');

    const info = document.createElement('div');
    info.className = 'atc-item-info';

    const nameEl = document.createElement('div');
    nameEl.className = 'atc-item-name';
    nameEl.textContent = String(item.name ?? '');

    const metaEl = document.createElement('div');
    metaEl.className = 'atc-item-meta';
    metaEl.textContent = metaParts.join(' • ');

    const priceEl = document.createElement('div');
    priceEl.className = 'atc-item-price';
    const currentPriceEl = document.createElement('span');
    currentPriceEl.textContent = 'EGP ' + Number(item.price).toFixed(2);
    priceEl.appendChild(currentPriceEl);

    if (isNew && oldPrice && Number(oldPrice) > Number(item.price)) {
      const oldPriceEl = document.createElement('span');
      oldPriceEl.className = 'atc-item-price-old';
      oldPriceEl.textContent = 'EGP ' + Number(oldPrice).toFixed(2);
      priceEl.appendChild(oldPriceEl);
    }

    info.append(nameEl, metaEl, priceEl);
    row.append(image, info);
    list.appendChild(row);
  });

  document.getElementById('atc-subtotal').textContent = 'EGP ' + Number(cartTotal || 0).toFixed(2);
  document.getElementById('atc-go-cart').textContent = STOREFRONT_COPY.cart + ' (' + (count ?? '') + ')';

  const drawer = document.getElementById('atc-drawer');
  document.getElementById('atc-overlay').classList.add('show');
  drawer.classList.add('show');
  drawer.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
  requestAnimationFrame(() => drawer.querySelector('.atc-close')?.focus());
}

function closeAtcDrawer() {
  const drawer = document.getElementById('atc-drawer');
  document.getElementById('atc-overlay').classList.remove('show');
  drawer.classList.remove('show');
  drawer.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
}

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeAtcDrawer();
});

// ── Product card variation helpers ──────────────────────────────────
function _pcGetCard(pid, source = null) {
  const sourceCard = source?.closest?.('.product-card');
  if (sourceCard && String(sourceCard.dataset.pid) === String(pid)) return sourceCard;
  return document.querySelector('.product-card[data-pid="' + String(pid).replace(/"/g, '\\"') + '"]');
}
function _pcGetVars(pid, source = null) {
  const card = _pcGetCard(pid, source);
  if (!card) return [];
  try { return JSON.parse(card.dataset.vars || '[]'); } catch(e){ return []; }
}
function _pcGetSel(pid, source = null) {
  const card = _pcGetCard(pid, source);
  if (!card) return {};
  return { color: card.dataset.selColor||'', size: card.dataset.selSize||'' };
}

function _pcVariationIsSellable(v) {
  const stockStatus = String(v?.stockStatus ?? '').toLowerCase().replace(/[\s_-]+/g, '');
  const status = String(v?.status ?? '').toLowerCase().trim();
  return status === 'publish'
    && ['instock', 'available'].includes(stockStatus)
    && Number(v?.stock || 0) > 0;
}

function _pcSelectInitialVariation(pid, source = null) {
  const card = _pcGetCard(pid, source);
  if (!card || (card.dataset.selColor && card.dataset.selSize && card.dataset.selVar)) return;

  const vars = _pcGetVars(pid, card);
  const currentColor = card.dataset.selColor || '';
  const currentSize = card.dataset.selSize || '';
  // Complete partially initialized cards using an in-stock variant that
  // respects any choice already present (for example, a color without size).
  const firstAvailable = vars.find(v => {
    if (!_pcVariationIsSellable(v)) return false;
    const attrs = v.attrs || {};
    return (!currentColor || attrs['Color'] === currentColor)
      && (!currentSize || attrs['Size'] === currentSize);
  }) || vars.find(_pcVariationIsSellable);
  if (!firstAvailable) return;

  const attrs = firstAvailable.attrs || {};
  const color = attrs['Color'] || '';
  const size = attrs['Size'] || '';

  if (color) {
    const swatch = Array.from(card.querySelectorAll('.pc-swatch'))
      .find(btn => btn.dataset.color === color);
    card.dataset.selColor = color;
    card.dataset.selColorLabel = swatch?.dataset.display || color;
    if (swatch) {
      card.querySelectorAll('.pc-swatch').forEach(btn => btn.classList.remove('selected'));
      swatch.classList.add('selected');
    }
  }

  if (size) {
    card.dataset.selSize = size;
    card.querySelectorAll('.pc-size').forEach(btn => {
      btn.classList.toggle('selected', btn.dataset.size === size);
    });
  }
}

function _pcUpdateColors(pid, source = null) {
  const card = _pcGetCard(pid, source);
  if (!card) return;
  const vars = _pcGetVars(pid, card);
  const hasColorAttrs = vars.some(v => v.attrs?.['Color']);
  if (!hasColorAttrs) return;

  card.querySelectorAll('.pc-swatch').forEach(btn => {
    const color = btn.dataset.color || '';
    const exists = vars.some(v => v.attrs?.['Color'] === color);
    const available = vars.some(v => v.attrs?.['Color'] === color && _pcVariationIsSellable(v));
    btn.classList.toggle('unavail', exists && !available);
    btn.setAttribute('aria-disabled', available ? 'false' : 'true');
    btn.setAttribute('aria-pressed', card.dataset.selColor === color ? 'true' : 'false');
  });
}

function pcPickColor(pid, colorVal, btn) {
  const card = _pcGetCard(pid, btn);
  if (!card) return;
  if (btn.classList.contains('unavail')) {
    showToast(STOREFRONT_COPY.unavailable, 'err');
    return;
  }
  if (card.dataset.selColor === colorVal) return;
  card.dataset.selColor = colorVal;
  card.dataset.selColorLabel = btn.dataset.display || colorVal;
  card.querySelectorAll('.pc-swatch').forEach(b => b.classList.remove('selected'));
  btn.classList.add('selected');
  card.querySelectorAll('.pc-swatch').forEach(b => b.setAttribute('aria-pressed', card.dataset.selColor === b.dataset.color ? 'true' : 'false'));
  _pcUpdateColors(pid, card);
  _pcUpdateSizes(pid, card);
  _pcSelectInitialVariation(pid, card);
  _pcUpdateSizes(pid, card);
  _pcUpdatePrice(pid, card);
  _pcUpdateSummary(pid, card);
}

function pcPickSize(pid, sizeVal, btn) {
  const card = _pcGetCard(pid, btn);
  if (!card) return;
  if (btn.classList.contains('unavail')) {
    showToast(STOREFRONT_COPY.unavailable, 'err');
    return;
  }
  const vars = _pcGetVars(pid, card);
  const color = card.dataset.selColor || '';
  const matching = vars.filter(v => v.attrs?.['Size'] === sizeVal && (!color || v.attrs?.['Color'] === color));
  if (matching.length && !matching.some(_pcVariationIsSellable)) {
    showToast(STOREFRONT_COPY.unavailable, 'err');
    return;
  }
  if (card.dataset.selSize === sizeVal) return;
  card.dataset.selSize = sizeVal;
  card.querySelectorAll('.pc-size').forEach(b => b.classList.remove('selected'));
  btn.classList.add('selected');
  _pcUpdateSizes(pid, card);
  _pcUpdatePrice(pid, card);
  _pcUpdateSummary(pid, card);
}

function _pcUpdateSizes(pid, source = null) {
  const card = _pcGetCard(pid, source);
  if (!card) return;
  const vars   = _pcGetVars(pid, card);
  const color  = card.dataset.selColor;
  const hasColorAttrs = vars.some(v => v.attrs?.['Color']);
  const sizeEl = card.querySelector('.pc-sizes');
  if (!sizeEl) return;
  if (hasColorAttrs && !color) {
    sizeEl.querySelectorAll('.pc-size').forEach(btn => {
      btn.hidden = true;
      btn.setAttribute('aria-pressed', 'false');
      btn.classList.remove('selected', 'unavail');
    });
    card.dataset.selSize = '';
    return;
  }
  // Show only sizes that exist for the selected color, or for the product when
  // size is the only visible variation dimension.
  sizeEl.querySelectorAll('.pc-size').forEach(btn => {
    const size = btn.dataset.size;
    const matches = vars.filter(v => v.attrs?.['Size'] === size && (!color || v.attrs?.['Color'] === color));
    const avail = matches.some(_pcVariationIsSellable);
    const exists = matches.length > 0;
    btn.classList.toggle('unavail', !avail && exists);
    btn.classList.toggle('selected', card.dataset.selSize === size && avail);
    btn.hidden = !exists;
    btn.setAttribute('aria-disabled', String(!avail));
    btn.setAttribute('aria-pressed', String(card.dataset.selSize === size && avail));
  });
  // Deselect size if it is not present for the selected color anymore.
  const selSize = card.dataset.selSize;
  if (selSize) {
    const matching = vars.filter(v => v.attrs?.['Size'] === selSize && (!color || v.attrs?.['Color'] === color));
    const stillSellable = matching.some(_pcVariationIsSellable);
    if (!matching.length || !stillSellable) {
      card.dataset.selSize = '';
      card.querySelectorAll('.pc-size').forEach(b => b.classList.remove('selected'));
    }
  }
}

function _pcUpdatePrice(pid, source = null) {
  const card = _pcGetCard(pid, source);
  if (!card) return;
  const vars  = _pcGetVars(pid, card);
  const color = card.dataset.selColor;
  const size  = card.dataset.selSize;
  const priceEl = card.querySelector('.product-card-price .price-main');
  const origEl  = card.querySelector('.product-card-price .price-old');
  const addControl = card.querySelector('.pc-actions button.card-add-btn');
  if (!priceEl || !vars.length) return;

  const isSellable = _pcVariationIsSellable;

  const hasColorAttrs = vars.some(v => v.attrs['Color']);
  const hasSizeAttrs  = vars.some(v => v.attrs['Size']);
  // Find exactly one variation for the current selection. If multiple rows
  // share the same visible attributes, the choice is ambiguous and quick-add
  // must remain unavailable instead of silently choosing the wrong row.
  let match = null;
  if (color && size) {
    const matches = vars.filter(v => v.attrs['Color'] === color && v.attrs['Size'] === size);
    match = matches.length === 1 ? matches[0] : null;
  } else if (color && !hasSizeAttrs) {
    const matches = vars.filter(v => v.attrs['Color'] === color);
    match = matches.length === 1 ? matches[0] : null;
  } else if (size && !hasColorAttrs) {
    const matches = vars.filter(v => v.attrs['Size'] === size);
    match = matches.length === 1 ? matches[0] : null;
  }

  // A variation-bearing card starts hidden until the customer identifies a
  // sellable choice. When both color and size exist, require the full pair;
  // when only one dimension exists, that single selection is sufficient.
  let selectionAvailable = false;
  if (hasColorAttrs && hasSizeAttrs) {
    selectionAvailable = !!match && isSellable(match);
  } else if (color && !size && hasColorAttrs && !hasSizeAttrs) {
    selectionAvailable = !!match && isSellable(match);
  } else if (size && !color && hasSizeAttrs && !hasColorAttrs) {
    selectionAvailable = !!match && isSellable(match);
  } else if (!hasColorAttrs && !hasSizeAttrs) {
    selectionAvailable = card.dataset.hasAvailableStock === '1';
  }

  const currency = card.dataset.currency || 'EGP';
  const money = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const hasDiscount = match && match.sale > 0 && match.sale < match.price;
  const effectivePrice = (variation) => variation.sale > 0 && variation.sale < variation.price
    ? variation.sale
    : variation.price;

  if (match) {
    const displayPrice = effectivePrice(match);
    priceEl.textContent = money.format(displayPrice) + ' ' + currency;
    card.dataset.selVar = isSellable(match) ? String(match.id) : '';
    card.dataset.selPrice = isSellable(match) ? displayPrice : '';
  } else if (hasColorAttrs || hasSizeAttrs) {
    const prices = vars.filter(isSellable).map(effectivePrice);
    if (prices.length) {
      const low = Math.min(...prices);
      const high = Math.max(...prices);
      priceEl.textContent = (low === high ? money.format(low) : money.format(low) + ' – ' + money.format(high)) + ' ' + currency;
    }
    card.dataset.selVar = '';
    card.dataset.selPrice = '';
  }

  if (match || ((hasColorAttrs || hasSizeAttrs) && vars.some(isSellable))) {
    priceEl.classList.toggle('sale', Boolean(hasDiscount));
    if (origEl) {
      origEl.hidden = !hasDiscount;
      origEl.textContent = hasDiscount ? money.format(match.price) : '';
    }
    const badge = card.querySelector('[data-pc-discount]');
    if (badge) {
      badge.hidden = !hasDiscount;
      const percent = hasDiscount ? Math.round(100 * (match.price - match.sale) / match.price) : 0;
      const label = document.createElement('bdi');
      label.textContent = percent ? '-' + percent + '%' : card.dataset.saleLabel;
      badge.replaceChildren(label);
    }
  }

  const img = card.querySelector('.product-card-img img');
  if (img) {
    const selectedSwatch = card.querySelector('.pc-swatch.selected');
    const source = match?.img || selectedSwatch?.dataset.img || card.dataset.baseImg || img.dataset.fallback;
    if (img.dataset.requestedSrc !== source) {
      img.dataset.requestedSrc = source;
      if (img.hasAttribute('data-photo-src')) {
        img.dataset.photoSrc = source;
      } else if (img.getAttribute('src') !== source) {
        img.setAttribute('data-photo-pending', '');
        img.src = source;
      }
    }
  }
  if (addControl) addControl.disabled = !selectionAvailable || addControl.dataset.adding === 'true';
}

function _pcUpdateSummary(pid, source = null) {
  const card = _pcGetCard(pid, source);
  if (!card) return;
  const el = card.querySelector('.pc-selected');
  if (!el) return;
  const color = card.dataset.selColor || '';
  const colorLabel = card.dataset.selColorLabel || color;
  const size = card.dataset.selSize || '';
  if (!color && !size) {
    el.textContent = '';
    return;
  }
  const parts = [];
  if (color) parts.push(STOREFRONT_COPY.color + ': ' + colorLabel);
  if (size) parts.push(STOREFRONT_COPY.size + ': ' + size);
  el.textContent = parts.join(' • ');
}

// Reserve space for the card controls by capping the photo against the
// body's natural height. Tall content can still grow beyond the target.
const productCardBodyObserver = typeof ResizeObserver === 'function'
  ? new ResizeObserver(entries => {
      entries.forEach(({ target, borderBoxSize }) => {
        const card = target.closest('.product-card--shared');
        if (!card || !target.isConnected) {
          productCardBodyObserver.unobserve(target);
          return;
        }
        const height = borderBoxSize?.[0]?.blockSize ?? target.offsetHeight;
        card.style.setProperty('--pc-body-height', Math.ceil(height) + 'px');
      });
    })
  : null;

function _pcInitializeVariations(root = document) {
  // DOMContentLoaded passes an Event object to listeners. Normalize that call
  // as well as direct page/fragment calls to one queryable component root.
  const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
  scope.querySelectorAll('.product-card[data-vars]').forEach(card => {
    const pid = card.dataset.pid;
    _pcSelectInitialVariation(pid, card);
    _pcUpdateColors(pid, card);
    _pcUpdateSizes(pid, card);
    _pcUpdatePrice(pid, card);
    _pcUpdateSummary(pid, card);
    if (productCardBodyObserver && card.matches('.product-card--shared:not(.pc-horizontal)')) {
      const body = card.querySelector('.product-card-body');
      if (body) productCardBodyObserver.observe(body, { box: 'border-box' });
    }
  });
  window.prepareProductImages?.(scope);
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', _pcInitializeVariations);
} else {
  _pcInitializeVariations();
}

async function pcAddToCart(pid, source = null) {
  const card    = _pcGetCard(pid, source);
  if (!card) return;
  const button = card.querySelector('button.card-add-btn');
  if (!button || button.disabled) return;
  const name = button.dataset.name || '';
  const baseImg = card.dataset.baseImg || '';
  const curImg  = card.querySelector('.product-card-img img')?.src || baseImg;
  const varId   = card.dataset.selVar   ? parseInt(card.dataset.selVar) : null;
  const vars    = _pcGetVars(pid, card);
  const selectedVariation = varId ? vars.find(v => Number(v.id) === varId) : null;
  if (card.dataset.requiresVariationSelection === '1'
      && (!selectedVariation || !_pcVariationIsSellable(selectedVariation))) {
    showToast(STOREFRONT_COPY.unavailable, 'err');
    return;
  }
  const price   = card.dataset.selPrice ? parseFloat(card.dataset.selPrice) : parseFloat(card.dataset.basePrice);
  try {
    await addToCart(pid, name, price, curImg, varId, 1, null, null, button);
  } finally {
    _pcUpdatePrice(pid, card);
  }
}

// ── Wishlist state ────────────────────────────────────────────────────────
// Home and shop can be restored from the device cache. Reconcile their heart
// controls with the current session/account value after each page load.
let wishlistStateVersion = 0;

function setWishlistButtonState(btn, wished) {
  btn.classList.toggle('wished', wished);
  btn.title = wished ? STOREFRONT_COPY.removeWishlist : STOREFRONT_COPY.addWishlist;
  btn.setAttribute('aria-label', btn.title);
  btn.setAttribute('aria-pressed', String(wished));
  if (!btn.querySelector('[data-wishlist-icon]')) btn.textContent = wished ? '♥' : '♡';
}

function updateWishlistBadge(count) {
  const normalizedCount = Math.max(0, Number.isFinite(Number(count)) ? Math.trunc(Number(count)) : 0);

  ['wishlist-badge', 'mn-wishlist-badge'].forEach((id) => {
    const badge = document.getElementById(id);
    if (!badge) return;
    badge.textContent = normalizedCount;
    badge.style.display = normalizedCount > 0 ? 'flex' : 'none';
  });
}

function renderWishlistState(productIds, count = null) {
  const ids = new Set((Array.isArray(productIds) ? productIds : [])
    .map((id) => Number(id))
    .filter((id) => Number.isInteger(id) && id > 0));

  document.querySelectorAll('[data-wishlist-product-id]').forEach((button) => {
    setWishlistButtonState(button, ids.has(Number(button.dataset.wishlistProductId)));
  });
  updateWishlistBadge(count === null ? ids.size : count);
}

let wishlistStateRequest = null;
let wishlistState = null;
let wishlistStateExpiresAt = 0;

function refreshWishlistState(initial = false) {
  if (wishlistState && Date.now() < wishlistStateExpiresAt) {
    renderWishlistState(wishlistState.product_ids, wishlistState.count);
    return;
  }
  if (wishlistStateRequest) return wishlistStateRequest;

  const requestVersion = wishlistStateVersion;
  const source = initial === true ? initialStorefrontState.then(state => state?.wishlist)
    : fetchStorefrontJson(@json(route('wishlist.state', [], false)));
  const request = source
    .then((data) => {
      if (data && requestVersion === wishlistStateVersion && wishlistStateRequest === request) {
        wishlistState = data;
        wishlistStateExpiresAt = Date.now() + 30000;
        renderWishlistState(data.product_ids, data.count);
      }
    })
    .catch(() => {})
    .finally(() => {
      if (wishlistStateRequest === request) wishlistStateRequest = null;
    });
  wishlistStateRequest = request;
  return request;
}

// Toggle wishlist and update every visible button for this product, not only
// the control that was clicked.
async function toggleWishlist(btn, productId) {
  const requestVersion = ++wishlistStateVersion;
  try {
    const res = await fetch('/wishlist/toggle', {
      method: 'POST',
      headers: {'Content-Type':'application/json','X-CSRF-TOKEN': CSRF_TOKEN},
      body: JSON.stringify({ product_id: productId })
    });
    const data = await res.json();
    if (data.success && requestVersion === wishlistStateVersion) {
      wishlistState = null;
      wishlistStateRequest = null;
      const wished = data.action === 'added';
      document.querySelectorAll('[data-wishlist-product-id]').forEach((button) => {
        if (Number(button.dataset.wishlistProductId) === Number(productId)) {
          setWishlistButtonState(button, wished);
        }
      });
      // Preserve compatibility for any custom heart control that has not yet
      // adopted the shared data attribute.
      setWishlistButtonState(btn, wished);
      updateWishlistBadge(data.count);
      showToast(wished ? '♥ ' + STOREFRONT_COPY.saved : STOREFRONT_COPY.removed);
    }
  } catch(e) {}
}

refreshWishlistState(true);

// Render a neutral local shell immediately while the browser requests the real page.
(function () {
  const nav = document.getElementById('mob-nav');
  const content = document.getElementById('storefront-content');
  const shell = document.getElementById('nav-loading-shell');
  const footer = document.querySelector('#storefront-content footer');
  const arabic = @json($headerIsArabic);
  let timer;
  let previousActive;
  function clearOpening() {
    nav.querySelector('.is-opening')?.classList.remove('is-opening');
    previousActive?.classList.add('on');
    previousActive = null;
    content.hidden = false;
    shell.hidden = true;
    shell.replaceChildren();
    if (footer) footer.hidden = false;
    clearTimeout(timer);
  }
  nav.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    if (!link || link.target || link.hasAttribute('download')) return;
    const target = new URL(link.href, location.href);
    if (target.origin !== location.origin) return;
    clearOpening();
    previousActive = nav.querySelector('a.on');
    previousActive?.classList.remove('on');
    link.classList.add('is-opening');
    const path = target.pathname.replace(/\/$/, '') || '/';
    const kind = path === '/shop' ? 'shop' : path === '/cart' ? 'cart' : path === '/' ? 'home' : path === '/login' ? 'login' : path === '/account/notifications' ? 'notifications' : 'account';
    const labels = arabic ? { home:'الرئيسية', shop:'المتجر', cart:'السلة', account:'الحساب', login:'تسجيل الدخول', notifications:'الإشعارات', loading:'جارٍ التحميل…', slow:'التحميل يستغرق وقتًا أطول من المعتاد.', retry:'حاول مرة أخرى', back:'العودة' }
      : { home:'Home', shop:'Shop', cart:'Your Cart', account:'Account', login:'Sign In', notifications:'Notifications', loading:'Loading…', slow:'This is taking longer than expected.', retry:'Try again', back:'Go back' };
    const heading = document.createElement('h1');
    heading.textContent = labels[kind];
    const status = document.createElement('p');
    status.className = 'nav-shell-status';
    status.textContent = labels.loading;
    const shapes = document.createElement('div');
    shapes.className = 'nav-shell-shapes nav-shell-shapes--' + kind;
    shapes.setAttribute('aria-hidden', 'true');
    for (let i = 0; i < (kind === 'home' || kind === 'shop' ? 5 : 3); i++) {
      const block = document.createElement('div');
      block.className = 'nav-shell-block';
      shapes.appendChild(block);
    }
    shell.replaceChildren(heading, shapes, status);
    content.hidden = true;
    if (footer) footer.hidden = true;
    shell.hidden = false;
    window.scrollTo(0, 0);
    timer = setTimeout(() => {
      status.textContent = labels.slow + ' ';
      const retry = document.createElement('a');
      retry.href = link.href;
      retry.textContent = labels.retry;
      const back = document.createElement('button');
      back.type = 'button';
      back.textContent = labels.back;
      back.addEventListener('click', () => { window.stop(); clearOpening(); });
      status.append(retry, document.createTextNode(' · '), back);
    }, 15000);
  });
  window.addEventListener('pageshow', clearOpening);
})();

</script>
<div id="storefront-page-scripts" hidden>@stack('scripts')</div>
<script>
function saveCouponAndGo(code, cartUrl) {
  try { localStorage.setItem('pending_coupon', code); } catch(e) {}
  window.location.href = cartUrl;
}
if (window !== window.top) window.parent.postMessage({ type: 'storefront:ready' }, window.location.origin);
</script>
</body>
</html>

@extends('layouts.app')
@php
  $isAr = session('locale') === 'ar';
  $manualPayment = \App\Helpers\PaymentConfig::isManualMethod($order->payment_method ?? null);
  $paymentExpired = $order->payment_status === 'expired';
  $orderClosed = in_array($order->status, ['cancelled', 'canceled', 'refunded'], true);
  $awaitingPayment = !$orderClosed && $manualPayment && in_array($order->payment_status, \App\Services\OrderPaymentExpiryService::AWAITING_PAYMENT_STATUSES, true);
  $receiptUnderReview = !$orderClosed && $manualPayment && $order->payment_status === 'pending_verification';
  $uploadWindowClosed = \App\Services\OrderPaymentExpiryService::deadlinePassed($order);
  $payLater = $awaitingPayment && request()->query('pay') === 'later';
  $paymentDeadline = $awaitingPayment && $order->payment_due_at
    ? \Carbon\Carbon::parse($order->payment_due_at)->setTimezone('Africa/Cairo')->locale($isAr ? 'ar' : 'en')->translatedFormat($isAr ? 'j F Y، g:i A' : 'M d, Y · g:i A')
    : null;
  $pageHeading = match (true) {
    $paymentExpired => $isAr ? 'انتهت مهلة الدفع' : 'Payment window expired',
    $awaitingPayment => $isAr ? 'طلبك في انتظار الدفع' : 'Order awaiting payment',
    $receiptUnderReview => $isAr ? 'الإيصال في انتظار المراجعة' : 'Receipt under review',
    default => $isAr ? 'طلبك اتسجل!' : 'Order placed!',
  };
@endphp
@section('title', $pageHeading.' — Ramo Store')

@push('styles')
<style>
  .order-success-page-ar{font-family:'Cairo','Tahoma',sans-serif;text-align:right;direction:rtl}.order-success-page-ar .od-row,.order-success-page-ar .order-item-row,.order-success-page-ar .success-actions{direction:rtl}.order-success-page-ar .order-item-attr{letter-spacing:0}
</style>
@endpush

@section('content')
<div class="page order-success-page {{ $isAr ? 'order-success-page-ar' : '' }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}" style="max-width:700px;margin:0 auto">

  <div class="success-card">
    <div class="success-icon">{{ $paymentExpired ? '⌛' : (($awaitingPayment || $receiptUnderReview) ? '⏳' : '✅') }}</div>
    <h1 class="success-title">{{ $pageHeading }}</h1>
    <p class="success-sub">
      @if($paymentExpired)
        {{ $isAr ? 'الطلب اتلغى تلقائيًا بعد انتهاء مهلة الدفع.' : 'This order was cancelled automatically when the payment deadline passed.' }}
      @elseif($payLater)
        {{ $isAr ? 'طلبك محفوظ. ارجع لطلباتي عشان تدفع وترفع الإيصال قبل الموعد الموضح تحت.' : 'Your order is saved. Return to My Orders to pay and upload your receipt by the deadline below.' }}
      @elseif($awaitingPayment)
        {{ $isAr ? 'استخدم تعليمات الدفع تحت وارفع الإيصال قبل انتهاء المهلة.' : 'Follow the payment instructions below and upload your receipt before the deadline.' }}
      @elseif($receiptUnderReview)
        {{ $isAr ? 'استلمنا إيصالك. هنراجع الدفع ونبعتلك تحديث لما يتأكد.' : 'We received your receipt. We will review it and update you when payment is confirmed.' }}
      @else
        {{ $isAr ? 'شكرًا إنك اشتريت من RamoStore. استلمنا طلبك.' : 'Thank you for shopping with RamoStore. Your order has been received.' }}
      @endif
    </p>
    <div class="success-badge">{{ $isAr ? 'طلب رقم' : 'Order' }} #{{ $order->id }}</div>
    <div class="success-overview">
      <div>
        <span>{{ $isAr ? ($order->payment_method === 'cod' ? 'المبلغ عند الاستلام' : 'إجمالي الطلب') : ($order->payment_method === 'cod' ? 'Amount due on delivery' : 'Order total') }}</span>
        <strong><bdi>{{ number_format($order->final_total, 2) }} EGP</bdi></strong>
      </div>
      <div>
        <span>{{ $isAr ? 'طريقة الدفع' : 'Payment method' }}</span>
        <strong>{{ \App\Support\StorefrontPresentation::paymentMethod($order->payment_method, $order->payment_method_title, $isAr) }}</strong>
      </div>
      @unless($paymentExpired || $orderClosed)
      <div>
        <span>{{ $isAr ? 'التوصيل المتوقع' : 'Estimated delivery' }}</span>
        <strong>{{ $isAr ? 'من يومين لـ 4 أيام' : '2–4 days' }}</strong>
      </div>
      @endunless
    </div>
    @if($payLater)
      <div style="margin-block-start:14px">
        <a class="btn btn-dark" href="{{ route('account.order', $order->id) }}#order-payment">{{ $isAr ? 'كمّل الدفع' : 'Complete payment' }}</a>
      </div>
    @endif
  </div>

  <div class="order-detail-card">
    @php
      $displayOrderStatus = $order->general_order_status ?? $order->status ?? 'pending';
      $displayOrderLabel = $isAr
        ? match(strtolower($displayOrderStatus)) {
            'pending', 'pending_payment' => 'في الانتظار', 'processing' => 'جاري التجهيز', 'shipped' => 'اتشحن', 'completed', 'delivered' => 'اتسلّم',
            'cancelled' => 'اتلغى', 'refunded' => 'اترجع', 'failed', 'payment_failed' => 'فشل الدفع',
            'partially_shipped' => 'اتشحن جزء من الطلب', 'partially_delivered' => 'اتسلّم جزء من الطلب', 'partially_cancelled' => 'اتلغى جزء من الطلب',
            default => $displayOrderStatus,
          }
        : match($displayOrderStatus) {
            'partially_shipped' => 'Partially Shipped',
            'partially_delivered' => 'Partially Delivered',
            'partially_cancelled' => 'Partially Cancelled',
            default => ucfirst($displayOrderStatus),
          };
    @endphp
    @php
      $rawFeeLines = $order->fee_lines ?? [];
      $feeLines = is_string($rawFeeLines) ? (json_decode($rawFeeLines, true) ?: []) : (is_array($rawFeeLines) ? $rawFeeLines : []);
      $codFeeLine = collect($feeLines)->first(fn ($line) => ($line['code'] ?? null) === 'cod_fee' || ($line['name'] ?? null) === 'Cash on Delivery fee');
      $codFee = (float) ($codFeeLine['total'] ?? 0);
    @endphp
    <div class="od-row"><span class="od-label">{{ $isAr ? 'حالة الطلب' : 'Status' }}</span><span class="status-badge status-{{ $displayOrderStatus }}">{{ $displayOrderLabel }}</span></div>
    @if(\App\Helpers\PaymentConfig::isManualMethod($order->payment_method ?? null) || $order->payment_method === 'cod')
      <div class="od-row"><span class="od-label">{{ $isAr ? 'حالة الدفع' : 'Payment status' }}</span><span class="status-badge" style="background:{{ $order->payment_status === 'expired' ? '#fef2f2;color:#991b1b' : '#fff7ed;color:#9a3412' }}">{{ $isAr ? match(strtolower($order->payment_status ?? 'pending_payment')) { 'pending_collection' => 'في انتظار التحصيل عند الاستلام', 'confirmed' => 'تم التأكيد', 'pending_verification' => 'في انتظار مراجعة الإيصال', 'expired' => 'انتهت المهلة', 'rejected' => 'الإيصال مرفوض', 'failed' => 'فشل', default => 'في انتظار الدفع' } : ucwords(str_replace('_', ' ', $order->payment_status ?? 'pending_payment')) }}</span></div>
    @endif
    <div class="od-row"><span class="od-label">{{ $isAr ? 'طريقة الدفع' : 'Payment' }}</span><span>{{ \App\Support\StorefrontPresentation::paymentMethod($order->payment_method, $order->payment_method_title, $isAr) }}</span></div>
    <div class="od-row"><span class="od-label">{{ $isAr ? 'التاريخ' : 'Date' }}</span><span>{{ \App\Support\StorefrontDate::format($order->date_created) }}</span></div>
    @if(($order->payment_method ?? null) === 'cod' && $codFee > 0)
      <div class="od-row"><span class="od-label">{{ $isAr ? 'رسوم الدفع عند الاستلام' : 'Cash on Delivery fee' }}</span><span>{{ number_format($codFee, 2) }} EGP</span></div>
    @endif
    @if((float) ($order->total_tax ?? 0) > 0)
      <div class="od-row"><span class="od-label">{{ $isAr ? 'الضريبة' : 'Tax' }}</span><span>{{ number_format($order->total_tax, 2) }} EGP</span></div>
    @endif
    <div class="od-row"><span class="od-label">{{ $isAr ? 'الإجمالي' : 'Total' }}</span><span class="od-total">{{ number_format($order->final_total, 2) }} EGP</span></div>
    @if($paymentDeadline)
      <div class="od-row"><span class="od-label">{{ $isAr ? 'آخر موعد للدفع بتوقيت القاهرة' : 'Payment deadline (Cairo time)' }}</span><strong style="color:#9a3412">{{ $paymentDeadline }}</strong></div>
    @endif
  </div>

  @if(($awaitingPayment && !$payLater) || $receiptUnderReview)
    @php
      $paymentMethod = \App\Helpers\PaymentConfig::detailsFor($order->payment_method);
      $successBilling = json_decode($order->billing ?? '{}', true) ?: [];
      $successReceiptUploadLimit = \App\Http\Controllers\Web\PaymentReceiptController::MAX_UPLOADS_PER_ORDER;
      $successReceiptUploadCount = $paymentReceiptCount ?? 0;
      $successReceiptUploadsRemaining = max(0, $successReceiptUploadLimit - $successReceiptUploadCount);
      $successCanUploadReceipt = $successReceiptUploadCount < $successReceiptUploadLimit;
    @endphp
    @if($paymentMethod)
    <div class="order-detail-card" style="margin-top:16px;background:#fffaf5;border:1.5px solid #fed7aa">
      <h3 style="font-size:15px;font-weight:800;margin-bottom:7px">{{ $isAr ? 'كمّل الدفع' : 'Complete your payment' }}</h3>
      @if($awaitingPayment && !$uploadWindowClosed)
      <p style="font-size:13px;color:#6b7280;line-height:1.6;margin-bottom:12px">
        {{ $isAr ? 'حوّل' : 'Transfer' }} <strong>{{ number_format($order->final_total, 2) }} EGP</strong> {{ $isAr ? 'باستخدام' : 'using' }} {{ $paymentMethod['title'] }} {{ $isAr ? 'إلى:' : 'to:' }}
      </p>
      <div style="padding:12px;background:#fff;border-radius:9px;font-size:15px;font-weight:800;color:#9a3412;word-break:break-word">
        {{ $paymentMethod['destination'] }}
        @if(!empty($paymentMethod['link']))
          · <a href="{{ $paymentMethod['link'] }}" target="_blank" rel="noopener" style="font-size:12px;color:#e85d26">{{ $isAr ? 'افتح رابط إنستاباي' : 'Open InstaPay link' }}</a>
        @endif
      </div>
      @endif
      @if($receiptUnderReview && $order->payment_receipt_path)
        <div style="margin-top:14px;padding:12px 14px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:9px;color:#065f46">
          <div style="font-size:13px;font-weight:800">✓ {{ $isAr ? 'الإيصال اترفع بنجاح' : 'Receipt uploaded successfully' }}</div>
          <div style="font-size:12px;line-height:1.5;margin-top:4px">
            {{ $isAr ? 'إيصالك' : 'Your receipt is' }} <strong>{{ $isAr ? 'في انتظار المراجعة' : 'pending verification' }}</strong>.
            @if($order->payment_receipt_name)
              {{ $isAr ? 'الملف:' : 'File:' }} <strong>{{ $order->payment_receipt_name }}</strong>
            @endif
            @unless($uploadWindowClosed)
              <div style="margin-top:4px">{{ $isAr ? 'متاح لك '.$successReceiptUploadsRemaining.' من أصل '.$successReceiptUploadLimit.' محاولات رفع.' : $successReceiptUploadsRemaining.' of '.$successReceiptUploadLimit.' upload attempts remain.' }}</div>
            @endunless
          </div>
          <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($order->payment_receipt_path) }}"
             target="_blank" rel="noopener" style="display:inline-block;margin-top:7px;font-size:12px;font-weight:700;color:#047857">
            {{ $isAr ? 'شوف الإيصال المرفوع ←' : 'View uploaded receipt →' }}
          </a>
        </div>
      @endif
      @if($uploadWindowClosed)
        <p style="font-size:13px;color:#6b7280;margin-top:12px">{{ $isAr ? 'مهلة رفع الإيصال انتهت.' : 'The receipt upload window has closed.' }}</p>
      @elseif($successCanUploadReceipt)
        <p style="font-size:12px;color:#6b7280;margin:12px 0">
          {{ $order->payment_receipt_path ? ($isAr ? 'عاوز تغيّر الإيصال؟ اختار صورة جديدة تحت. متبقي '.$successReceiptUploadsRemaining.' من '.$successReceiptUploadLimit.'.' : 'Need to replace the receipt? Choose a new image below. '.$successReceiptUploadsRemaining.' of '.$successReceiptUploadLimit.' attempts remain.') : ($isAr ? 'بعد التحويل، ارفع سكرين شوت أو صورة للإيصال. متبقي '.$successReceiptUploadsRemaining.' من '.$successReceiptUploadLimit.'.' : 'After transferring, upload a screenshot or photo of the receipt. '.$successReceiptUploadsRemaining.' of '.$successReceiptUploadLimit.' attempts remain.') }}
        </p>
        <form method="POST" action="{{ auth()->check() ? route('account.order.payment-receipt', $order->id) : route('guest.order.payment-receipt', $order->id) }}" enctype="multipart/form-data">
          @csrf
          @guest
            <input type="hidden" name="email" value="{{ $successBilling['email'] ?? '' }}">
          @endguest
          <div style="font-size:12px;font-weight:700;color:#6b7280;margin-bottom:7px">
            {{ $order->payment_receipt_path ? ($isAr ? 'لو عايز تغيّر الإيصال الحالي، اختار صورة بديلة.' : 'Choose a replacement image only if you need to change the current receipt.') : ($isAr ? 'اختار صورة الإيصال وسيتم رفعها تلقائياً.' : 'Choose the receipt image and it will upload automatically.') }}
          </div>
          <input id="success-receipt-{{ $order->id }}" type="file" name="receipt" accept="image/jpeg,image/png,image/webp" required style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0" onchange="if(this.files.length){document.getElementById('success-receipt-status-{{ $order->id }}').textContent='{{ $isAr ? 'جارٍ رفع الإيصال…' : 'Uploading receipt…' }}';this.form.requestSubmit();}">
          <label for="success-receipt-{{ $order->id }}" class="btn btn-dark" style="display:inline-flex;align-items:center;justify-content:center;font-size:12px;cursor:pointer">
            {{ $order->payment_receipt_path ? ($isAr ? 'ارفع إيصال بديل' : 'Upload replacement receipt') : ($isAr ? 'ارفع الإيصال' : 'Upload receipt') }}
          </label>
          <div id="success-receipt-status-{{ $order->id }}" aria-live="polite" style="display:inline-block;margin-inline-start:8px;font-size:12px;color:#6b7280"></div>
          <noscript><button class="btn btn-dark" style="font-size:12px;margin-top:8px">{{ $isAr ? 'ابعت الإيصال' : 'Submit receipt' }}</button></noscript>
          @error('receipt')<div class="err" style="margin-top:6px">{{ $message }}</div>@enderror
        </form>
      @else
        <div style="margin-top:12px;padding:12px 14px;border-radius:9px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-size:13px;line-height:1.6">
          <strong>{{ $isAr ? 'وصلت للحد الأقصى لرفع الإيصالات.' : 'You have reached the receipt upload limit.' }}</strong>
          <div>{{ $isAr ? 'تم استخدام 3 من 3 محاولات. من فضلك استنى مراجعة الدفع.' : 'All 3 of 3 upload attempts have been used. Please wait for payment review.' }}</div>
        </div>
      @endif
    </div>
    @endif
  @endif

  {{-- VENDOR SUB-ORDERS (if split) --}}
  @if(isset($subOrders) && $subOrders->count() > 1)
    <div class="order-detail-card" style="margin-top:16px">
      <h3 style="font-size:15px;font-weight:700;margin-bottom:4px">{{ $isAr ? 'طلبك هيوصلك في' : 'Your order ships in' }} {{ $subOrders->count() }} {{ $isAr ? 'شحنات منفصلة' : 'separate packages' }}</h3>
      <p style="font-size:13px;color:#6b7280;margin-bottom:16px">{{ $isAr ? 'كل متجر هيشحن لوحده، وهتقدر تتابع كل شحنة.' : "Each vendor will ship independently. You'll receive tracking per shipment." }}</p>

      @foreach($subOrders as $sub)
        <div style="border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;margin-bottom:12px">
          <div style="font-size:13px;font-weight:700;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center">
            <span>{{ $sub->vendor_shop_name ?: ($isAr ? 'المتجر' : 'Store') }}</span>
            <span style="font-size:11px;color:#6b7280;font-weight:400">{{ $isAr ? 'طلب فرعي رقم' : 'Sub-order' }} #{{ $sub->id }}</span>
          </div>
          @foreach($sub->items as $item)
            <div style="display:flex;justify-content:space-between;font-size:13px;padding:5px 0;border-bottom:1px solid #f3f4f6">
              <span>{{ $item['name'] }} <span style="color:#6b7280">× {{ $item['quantity'] }}</span></span>
              <span style="font-weight:600">{{ number_format($item['subtotal'],2) }} EGP</span>
            </div>
          @endforeach
          <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;padding-top:8px;color:#e85d26">
            <span>{{ $isAr ? 'إجمالي الشحنة' : 'Shipment Total' }}</span>
            <span>{{ number_format($sub->total,2) }} EGP</span>
          </div>
        </div>
      @endforeach
    </div>

  @elseif(isset($subOrders) && $subOrders->count() === 1)
    {{-- Single vendor: normal items view --}}
    <div class="order-detail-card" style="margin-top:16px">
      <h3 style="font-size:15px;font-weight:700;margin-bottom:16px">{{ $isAr ? 'منتجات الطلب' : 'Items Ordered' }}</h3>
      @foreach($subOrders->first()->items as $item)
        <div class="order-item-row">
          @if(!empty($item['image']))
            <img class="order-item-thumb" src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy">
          @else
            <div class="order-item-thumb-fallback" aria-hidden="true">🛍️</div>
          @endif
          <div class="order-item-info">
            <span class="order-item-name">{{ $item['name'] }}</span>
            @if(!empty($item['model_number']))<span class="order-item-attr">{{ $isAr ? 'رقم الموديل' : 'Model number' }}: {{ $item['model_number'] }}</span>@endif
            @if(!empty($item['attributes']))<span class="order-item-attr">@foreach(\App\Support\ProductAttributes::visible($item['attributes'] ?? []) as $k => $v) {{ \App\Support\StorefrontPresentation::attributeLabel((string) $k, $isAr) }}: {{ \App\Support\StorefrontPresentation::attributeValue((string) $v, $isAr) }} @endforeach</span>@endif
          </div>
          <span class="order-item-qty">× {{ $item['quantity'] }}</span>
          <span class="order-item-price">{{ number_format($item['subtotal'],2) }} EGP</span>
        </div>
      @endforeach
    </div>
  @else
    {{-- Fallback (legacy orders without sub-orders) --}}
    <div class="order-detail-card" style="margin-top:16px">
      <h3 style="font-size:15px;font-weight:700;margin-bottom:16px">{{ $isAr ? 'منتجات الطلب' : 'Items Ordered' }}</h3>
      @foreach($lineItems as $item)
        <div class="order-item-row">
          @if(!empty($item['image']))
            <img class="order-item-thumb" src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy">
          @else
            <div class="order-item-thumb-fallback" aria-hidden="true">🛍️</div>
          @endif
          <div class="order-item-info">
            <span class="order-item-name">{{ $item['name'] }}</span>
            @if(!empty($item['model_number']))<span class="order-item-attr">{{ $isAr ? 'رقم الموديل' : 'Model number' }}: {{ $item['model_number'] }}</span>@endif
            @if(!empty($item['attributes']))<span class="order-item-attr">@foreach(\App\Support\ProductAttributes::visible($item['attributes'] ?? []) as $k => $v) {{ \App\Support\StorefrontPresentation::attributeLabel((string) $k, $isAr) }}: {{ \App\Support\StorefrontPresentation::attributeValue((string) $v, $isAr) }} @endforeach</span>@endif
          </div>
          <span class="order-item-qty">× {{ $item['quantity'] }}</span>
          <span class="order-item-price">{{ number_format($item['subtotal'],2) }} EGP</span>
        </div>
      @endforeach
    </div>
  @endif

  @guest
  @php
    $billing = json_decode($order->billing ?? '{}', true) ?? [];
    $guestEmail = $billing['email'] ?? '';
  @endphp
  <div class="order-detail-card" style="margin-top:16px;background:linear-gradient(135deg,#f9fafb,#eff6ff);border-color:#bfdbfe">
    <div style="display:flex;align-items:flex-start;gap:14px">
      <div style="font-size:28px;line-height:1;flex-shrink:0">📧</div>
      <div>
        <div style="font-size:15px;font-weight:700;color:#1e40af;margin-bottom:4px">{{ $isAr ? 'احتفظ بتفاصيل طلبك' : 'Save your order details' }}</div>
        <p style="font-size:13px;color:#555;line-height:1.6;margin-bottom:14px">
          {{ $isAr ? 'كملت كضيف. احتفظ برقم طلبك' : 'You checked out as a guest. Note your order number' }} <strong>#{{ $order->id }}</strong> {{ $isAr ? 'عشان تقدر تدور عليه في أي وقت بالإيميل.' : '— you can look it up anytime using your email address.' }}
        </p>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <a href="{{ route('guest.order') }}?order_id={{ $order->id }}"
             style="display:inline-block;background:#1a1a1a;color:#fff;text-decoration:none;font-size:13px;font-weight:600;padding:9px 16px;border-radius:8px">
            🔍 {{ $isAr ? 'اتتبع الطلب ده' : 'Track This Order' }}
          </a>
          <a href="{{ route('register') }}"
             style="display:inline-block;background:#fff;border:1.5px solid #1a1a1a;color:#1a1a1a;text-decoration:none;font-size:13px;font-weight:600;padding:9px 16px;border-radius:8px">
            {{ $isAr ? 'اعمل حساب ←' : 'Create Account →' }}
          </a>
        </div>
      </div>
    </div>
  </div>
  @endguest

  <div class="success-actions">
    @auth
      <a href="{{ route('account.orders') }}" class="btn btn-dark">{{ $isAr ? 'شوف طلباتي' : 'View My Orders' }}</a>
    @endauth
    <a href="{{ route('shop') }}" class="btn btn-outline">{{ $isAr ? 'كمّل تسوّق' : 'Continue Shopping' }}</a>
  </div>

</div>
@endsection

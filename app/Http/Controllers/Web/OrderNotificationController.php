<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Traits\ReadsNotificationInbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OrderNotificationController extends Controller
{
    use ReadsNotificationInbox;

    public function index(Request $request)
    {
        $orders = $this->inbox($request)->select('id', 'status', 'read_at', 'event', 'order_id', 'created_at');
        $vendor = $this->vendorInbox($request)->select('id', 'status', 'read_at')
            ->selectRaw("'vendor_application' as event, null as order_id, created_at AT TIME ZONE 'UTC' as created_at");
        $notifications = DB::query()->fromSub($orders->unionAll($vendor), 'inbox')
            ->orderByRaw('created_at DESC NULLS LAST')->orderByDesc('id')->orderBy('event')->paginate(20);
        $unread = $this->unreadCount($request);

        return response()->view('web.account.notifications', compact('notifications', 'unread'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function unread(Request $request)
    {
        $unread = $this->cachedUnreadCount($request);

        return response()->json(['unread' => $unread])->header('Cache-Control', 'private, no-store');
    }

    public function markAllRead(Request $request)
    {
        $visibleOnly = $request->boolean('visible_only');
        $seen = $visibleOnly ? $request->validate([
            'order_notification_ids' => ['present', 'array', 'max:20'],
            'order_notification_ids.*' => ['integer', 'min:1'],
            'vendor_notification_ids' => ['present', 'array', 'max:20'],
            'vendor_notification_ids.*' => ['integer', 'min:1'],
        ]) : [];

        DB::transaction(function () use ($request, $visibleOnly, $seen) {
            $orders = $this->inbox($request)->whereNull('read_at');
            $vendor = $this->vendorInbox($request)->whereNull('read_at');
            if ($visibleOnly) {
                $orders->whereIn('id', $seen['order_notification_ids']);
                $vendor->whereIn('id', $seen['vendor_notification_ids']);
            }
            $readAt = now();
            $orders->update(['read_at' => $readAt]);
            $vendor->update(['read_at' => $readAt]);
        });

        Cache::forget($this->unreadCacheKey($request));

        return $request->expectsJson()
            ? response()->json(['unread' => $this->unreadCount($request)])->header('Cache-Control', 'private, no-store')
            : redirect()->route('account.notifications');
    }

    public function openVendor(Request $request, int $notification)
    {
        $entry = $this->vendorInbox($request)->where('id', $notification);
        abort_unless((clone $entry)->exists(), 404);
        $entry->whereNull('read_at')->update(['read_at' => now()]);
        Cache::forget($this->unreadCacheKey($request));
        return redirect()->route('vendor.register');
    }

    public function open(Request $request, int $notification)
    {
        $entry = $this->inbox($request)->where('id', $notification);
        $orderId = (clone $entry)->value('order_id');
        abort_if($orderId === null, 404);

        $entry->whereNull('read_at')->update(['read_at' => now()]);
        Cache::forget($this->unreadCacheKey($request));

        return redirect()->route('account.order', $orderId);
    }
}

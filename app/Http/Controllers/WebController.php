<?php

namespace App\Http\Controllers;

use App\Constants\AppConstants;
use App\Helpers\ShopDisplayConfig;
use App\Http\Middleware\SetInitialLocaleFromCountry;
use App\Http\Traits\CartTrait;
use App\Models\HomepageHero;
use App\Services\CartRules;
use App\Services\FlashSaleService;
use App\Services\StorefrontDataCache;
use App\Services\ShopBrandList;
use App\Services\ShopCategoryList;
use App\Services\ShopPriceRangeService;
use App\Services\TimelineLayoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WebController extends Controller
{
    use CartTrait;

    public function setLocale(Request $request, string $lang)
    {
        $lang = strtolower(trim($lang));
        $isAvailable = DB::table('app_configs')
            ->where('config_key', 'horizon_layout')
            ->where('lang', $lang)
            ->exists();

        abort_unless($isAvailable, 404);
        $request->session()->put('locale', $lang);
        $request->session()->put('locale_source', 'manual');

        $redirect = (string) $request->input('redirect', '');
        $baseUrl = rtrim(url('/'), '/');
        if ($redirect === '' || ! str_starts_with($redirect, $baseUrl)) {
            $redirect = route('home');
        }

        return redirect()->to($redirect);
    }

    private const TIMELINE_SECTIONS_PER_PAGE = 3;

    public function home(Request $request)
    {
        $lang = (string) session('locale', 'en');
        $allSections = $this->homeTimelineSections($lang);
        $announcements = array_filter($allSections, fn ($section) => ($section['layout'] ?? '') === 'announcement' && empty($section['hidden']));
        $preview = $request->has('tl_preview') || $request->has('tl_solo');
        $page = max(1, (int) $request->query('timeline_page', 1));
        $visible = array_filter($allSections, fn ($section) => empty($section['hidden']) && !in_array($section['layout'] ?? '', ['announcement', 'logo'], true));
        $sections = $preview ? $allSections : array_slice($visible, ($page - 1) * self::TIMELINE_SECTIONS_PER_PAGE, self::TIMELINE_SECTIONS_PER_PAGE, true);
        $hasMoreSections = !$preview && $page * self::TIMELINE_SECTIONS_PER_PAGE < count($visible);

        $hero = !$preview && $page === 1 ? HomepageHero::active() : null;
        return $this->renderHomeTimeline($sections, $lang, 'web.home', compact('announcements', 'hasMoreSections', 'page', 'preview', 'hero'));
    }

    public function homeSections(Request $request)
    {
        $validated = $request->validate(['page' => 'required|integer|min:2|max:100000']);
        $page = (int) $validated['page'];
        $lang = (string) $request->session()->get('locale', 'en');
        $visible = array_filter($this->homeTimelineSections($lang), fn ($section) => empty($section['hidden']) && !in_array($section['layout'] ?? '', ['announcement', 'logo'], true));
        $sections = array_slice($visible, ($page - 1) * self::TIMELINE_SECTIONS_PER_PAGE, self::TIMELINE_SECTIONS_PER_PAGE, true);
        $hasMore = $page * self::TIMELINE_SECTIONS_PER_PAGE < count($visible);

        $html = '';
        if ($sections) {
            $flashSale = FlashSaleService::getActive($lang);
            $load = fn () => $this->homeTimelineData($sections, $lang, $flashSale);
            $data = array_diff(array_keys($request->query()), ['page'])
                ? $load()
                : StorefrontDataCache::rememberTimeline($lang, $page, $flashSale, $load);
            $html = view('web.partials.timeline-sections', $data)->render();
        }

        return response()->json([
            'html' => $html,
            'hasMore' => $hasMore,
            'nextPage' => $hasMore ? $page + 1 : null,
        ]);
    }

    private function renderHomeTimeline(array $sections, string $lang, string $view, array $extra = [])
    {
        return view($view, array_merge(
            $this->homeTimelineData($sections, $lang, FlashSaleService::getActive($lang)),
            $extra
        ));
    }

    private function homeTimelineData(array $sections, string $lang, ?object $flashSale): array
    {

        // ── Pre-load product data for each section ────────────────
        $sectionProducts        = [];
        $sectionProductPaginators = [];
        $sectionVendors         = [];
        $sectionTestimonials    = [];
        $sectionStats           = [];
        $sectionCoupons         = [];
        $sectionTrending        = [];
        $sectionArrivals        = [];
        $sectionActivity        = [];
        $sectionReviewsCarousel = [];
        $sectionCategoryCards      = [];
        $sectionFeaturedProduct    = [];
        $sectionFeaturedVariations = [];

        foreach ($sections as $i => $section) {
            $layout = $section['layout'] ?? '';

            if ($layout === TimelineLayoutService::ALL_PRODUCTS_LAYOUT) {
                $perPage = (int) ($section['productsPerPage'] ?? 10);
                $page = $this->baseProductQuery()
                    ->orderByDesc('p.id')
                    ->paginate($perPage, ['*'], 'all_products_page')
                    ->withQueryString()
                    ->through(fn ($p) => $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $lang));

                $sectionProductPaginators[$i] = $page;
                $sectionProducts[$i] = $page->getCollection();
            }

            if (in_array($layout, ['twoColumn', 'saleImages', 'seupermarketstars'])) {
                $catId = $section['category'] ?? null;
                $max   = (int) ($section['maxItemsToShow'] ?? 8);
                $max   = max(1, min($max, 20));
                $query = $this->baseProductQuery();
                if ($section['showRating'] ?? ($layout === 'saleImages')) {
                    $query->selectSub(
                        DB::table('product_reviews')->selectRaw('AVG(rating)')
                            ->whereColumn('product_id', 'p.id')->where('approved', true),
                        'card_rating'
                    );
                }
                if ($catId) {
                    $query->join('product_category as tl_pc', function ($j) use ($catId) {
                        $j->on('tl_pc.product_id', '=', 'p.id')
                          ->where('tl_pc.category_id', (int)$catId);
                    });
                }
                $sectionProducts[$i] = $query->limit($max)->get()
                    ->map(fn($p) => $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $lang));
            }

            if ($layout === 'testimonials') {
                $max = (int) ($section['maxItemsToShow'] ?? 4);
                $max = max(1, min($max, 12));
                $sectionTestimonials[$i] = DB::table('product_reviews as r')
                    ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
                    ->leftJoin('products_data as p', 'p.id', '=', 'r.product_id')
                    ->where('r.approved', true)
                    ->where('r.rating', '>=', ($section['minRating'] ?? 4))
                    ->select(
                        'r.id', 'r.rating', 'r.body as comment', 'r.created_at',
                        DB::raw("COALESCE(
                            NULLIF(TRIM(COALESCE(u.first_name,'') || ' ' || COALESCE(u.last_name,'')), ''),
                            NULLIF(TRIM(COALESCE(u.firstname,'') || ' ' || COALESCE(u.lastname,'')), ''),
                            u.name, u.display_name, 'Customer'
                        ) as reviewer_name"),
                        'p.name as product_name'
                    )
                    ->orderByRaw('RANDOM()')
                    ->limit($max)
                    ->get();
            }

            if ($layout === 'statsBar') {
                $sectionStats[$i] = [
                    'products'   => DB::table('products_data')->where('status', 'publish')->where('acceptance_status', 'approved')->count(),
                    'vendors'    => DB::table('vendor_users')->where('status', 'approved')->count(),
                    'categories' => DB::table('categories2')->count(),
                    'brands'     => DB::table('brands')->count(),
                    'orders'     => DB::table('orders')->count(),
                    'reviews'    => DB::table('product_reviews')->where('approved', true)->count(),
                ];
            }

            if ($layout === 'coupons') {
                $max    = (int) ($section['maxItemsToShow'] ?? 6);
                $max    = max(1, min($max, 20));
                $sortBy = $section['sortBy'] ?? 'amount';
                $orderCol = $sortBy === 'newest' ? 'date_created' : 'amount';
                $couponsQuery = DB::table('coupons')
                    ->where('status', 'publish')
                    ->whereRaw("(date_expires IS NULL OR date_expires > NOW())")
                    ->orderBy($orderCol, 'desc')
                    ->limit($max)
                    ->get();
                if ($couponsQuery->isEmpty() && ($section['showExpiredFallback'] ?? true)) {
                    $couponsQuery = DB::table('coupons')
                        ->where('status', 'publish')
                        ->orderBy($orderCol, 'desc')
                        ->limit($max)
                        ->get();
                }
                $sectionCoupons[$i] = $couponsQuery;
            }

            if ($layout === 'trending' || $layout === 'recommended') {
                $max  = (int) ($section['count'] ?? 10);
                $max  = max(1, min($max, 20));
                $algo = $section['algo'] ?? 'sold7d';
                $orderCol = ($algo === 'rated') ? 'avg_rating' : 'p.total_sales';
                $q = DB::table('products_data as p')
                    ->join('product_variations as pv', 'pv.product_id', '=', 'p.id')
                    ->where('p.status', 'publish')
                    ->where('p.acceptance_status', 'approved')
                    ->select(
                        'p.id', 'p.name', 'p.slug', 'p.images', 'p.total_sales', 'p.translations',
                        'p.description', 'p.stock_quantity', 'p.unit', 'p.vendor_id',
                        DB::raw('MIN(pv.price) as price'),
                        DB::raw('MIN(pv.sale_price) as sale_price'),
                        DB::raw('MAX(p.discount_percentage) as discount_percentage')
                    )
                    ->addSelect($this->productCategoryIdsSelect())
                    ->groupBy('p.id','p.name','p.slug','p.images','p.total_sales','p.translations',
                              'p.description','p.stock_quantity','p.unit','p.vendor_id')
                    ->orderBy($orderCol === 'avg_rating' ? DB::raw('MIN(pv.price)') : DB::raw('p.total_sales'), 'desc')
                    ->limit($max)->get()->map(fn($p) => $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $lang));
                $sectionTrending[$i] = $q;
            }

            if ($layout === 'arrivals') {
                $max = (int) ($section['count'] ?? 8);
                $max = max(1, min($max, 20));
                $sectionArrivals[$i] = DB::table('products_data as p')
                    ->join('product_variations as pv', 'pv.product_id', '=', 'p.id')
                    ->where('p.status', 'publish')
                    ->where('p.acceptance_status', 'approved')
                    ->select(
                        'p.id', 'p.name', 'p.slug', 'p.images', 'p.date_created', 'p.translations',
                        'p.description', 'p.stock_quantity', 'p.unit', 'p.vendor_id',
                        DB::raw('MIN(pv.price) as price'),
                        DB::raw('MIN(pv.sale_price) as sale_price'),
                        DB::raw('MAX(p.discount_percentage) as discount_percentage')
                    )
                    ->addSelect($this->productCategoryIdsSelect())
                    ->groupBy('p.id','p.name','p.slug','p.images','p.date_created','p.translations',
                              'p.description','p.stock_quantity','p.unit','p.vendor_id')
                    ->orderBy('p.date_created', 'desc')
                    ->limit($max)->get()->map(fn($p) => $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $lang));
            }

            if ($layout === 'activity') {
                $window   = $section['window'] ?? '24h';
                $interval = match($window) {
                    '7d'    => '7 days',
                    'month' => '1 month',
                    default => '24 hours',
                };
                $sectionActivity[$i] = DB::table('orders')
                    ->whereRaw('date_created > NOW() - (?::interval)', [$interval])
                    ->count();
            }

            if ($layout === 'reviewsCarousel') {
                $max      = (int) ($section['count'] ?? 6);
                $max      = max(1, min($max, 20));
                $minStars = (int) ($section['minStars'] ?? 4);
                $sectionReviewsCarousel[$i] = DB::table('product_reviews as r')
                    ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
                    ->leftJoin('products_data as p', 'p.id', '=', 'r.product_id')
                    ->where('r.approved', true)
                    ->where('r.rating', '>=', $minStars)
                    ->select(
                        'r.id', 'r.rating', 'r.body as comment', 'r.created_at',
                        DB::raw("COALESCE(
                            NULLIF(TRIM(COALESCE(u.first_name,'') || ' ' || COALESCE(u.last_name,'')), ''),
                            NULLIF(TRIM(COALESCE(u.firstname,'') || ' ' || COALESCE(u.lastname,'')), ''),
                            u.name, u.display_name, 'Customer'
                        ) as reviewer_name"),
                        'p.name as product_name'
                    )
                    ->orderByRaw('RANDOM()')
                    ->limit($max)->get();
            }

            if ($layout === 'categoryCards') {
                $max         = (int) ($section['maxItemsToShow'] ?? 12);
                $max         = max(1, min($max, 24));
                $parentOnly  = $section['parentOnly'] ?? true;
                $q = DB::table('categories2 as c')
                    ->leftJoin('product_category as pc', 'c.id', '=', 'pc.category_id')
                    ->leftJoin('products_data as p', function ($join) {
                        $join->on('p.id', '=', 'pc.product_id')
                             ->where('p.status', '=', 'publish')
                             ->where('p.acceptance_status', '=', 'approved');
                    })
                    ->select('c.id', 'c.name', 'c.slug', 'c.image as cat_image')
                    ->selectRaw('COUNT(DISTINCT pc.product_id) as product_count')
                    ->selectRaw('MIN(p.images) as first_product_images')
                    ->groupBy('c.id', 'c.name', 'c.slug', 'c.image')
                    ->orderByRaw('COUNT(DISTINCT pc.product_id) DESC')
                    ->limit($max);
                if ($parentOnly) {
                    $q->where(fn($sq) => $sq->where('c.parent', 0)->orWhereNull('c.parent'));
                }
                $sectionCategoryCards[$i] = $q->get()->map(function ($c) {
                    $c->thumbnail_url = $c->cat_image
                        ? AppConstants::imageUrl($c->cat_image)
                        : AppConstants::productThumbnailUrl($c->first_product_images);
                    return $c;
                });
            }

            if ($layout === 'productCustomizer') {
                $productId = (int)($section['productId'] ?? 0);
                if ($productId > 0) {
                    $p = $this->baseProductQuery()->where('p.id', $productId)->first();
                    if ($p) {
                        $sectionFeaturedProduct[$i] = $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $lang);
                        $sectionFeaturedVariations[$i] = DB::table('product_variations')
                            ->where('product_id', $productId)
                            ->orderBy('main_variation', 'desc')
                            ->get()
                            ->map(function ($v) {
                                $v->attributes = is_string($v->attributes)
                                    ? (json_decode($v->attributes, true) ?? json_decode(stripslashes($v->attributes), true) ?? [])
                                    : (array) $v->attributes;
                                $v->images = is_string($v->images)
                                    ? (json_decode($v->images, true) ?? json_decode(stripslashes($v->images), true) ?? [])
                                    : (array) $v->images;
                                return $v;
                            });
                    }
                }
            }

            if ($layout === 'topVendors') {
                $max    = (int) ($section['maxItemsToShow'] ?? 6);
                $max    = max(1, min($max, 20));
                $sortBy = $section['sortBy'] ?? 'products';
                $orderCol = match($sortBy) {
                    'rating'  => 'rating',
                    'newest'  => 'created_at',
                    default   => 'product_count',
                };
                $sectionVendors[$i] = DB::table('vendor_users')
                    ->where('status', 'approved')
                    ->select('id','shop_name','shop_logo','rating','rating_count','product_count','shop_address')
                    ->orderBy($orderCol, 'desc')
                    ->limit($max)
                    ->get()
                    ->map(function ($v) {
                        $v->logo_url = AppConstants::imageUrl($v->shop_logo);
                        return $v;
                    });
            }
        }

        // ── Bulk-load variations for all section products ─────────
        $allProductIds = collect($sectionProducts)->merge($sectionTrending)->merge($sectionArrivals)->flatten(1)->pluck('id')->unique()->values()->toArray();
        $sectionVariations = $this->loadProductVariations($allProductIds);

        // ── Load categories for category-strip sections ───────────
        $layouts = array_column($sections, 'layout');
        $allCategories = in_array('category', $layouts, true) ? DB::table('categories2')->orderBy('name')->get(['id', 'name', 'slug'])->keyBy('id') : collect();

        // ── Brands ───────────────────────────────────────────────
        $brands = array_intersect($layouts, ['brands', 'brandLogos']) ? DB::table('brands')->orderBy('name')->get() : collect();

        return compact(
            'sections', 'sectionProducts', 'sectionProductPaginators', 'sectionVariations',
            'sectionVendors', 'allCategories', 'brands',
            'sectionTestimonials', 'sectionStats', 'sectionCoupons',
            'sectionTrending', 'sectionArrivals', 'sectionActivity', 'sectionReviewsCarousel',
            'sectionCategoryCards', 'sectionFeaturedProduct', 'sectionFeaturedVariations'
        );
    }

    public function homeProducts(Request $request)
    {
        if ($request->has('ids')) {
            $validated = $request->validate([
                'ids' => 'required|array|min:1|max:20',
                'ids.*' => 'required|integer|min:1|distinct',
                'section' => 'required|integer|min:0|max:100000',
            ]);
            $lang = (string) $request->session()->get('locale', 'en');
            $flashSale = FlashSaleService::getActive($lang);
            $products = $this->baseProductQuery()->whereIn('p.id', $validated['ids'])->get()
                ->map(fn ($p) => $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $lang))
                ->sortBy(fn ($p) => array_search($p->id, $validated['ids']));
            $variations = $this->loadProductVariations($products->pluck('id')->all());
            $html = '';
            foreach ($products as $product) {
                $html .= view('web.partials.product-card', [
                    'p' => $product,
                    'cardVariations' => $variations[$product->id] ?? [],
                    'cardOptions' => ['idPrefix' => 'recent-'.$validated['section']],
                ])->render();
            }
            return response()->json(['html' => $html, 'hasMore' => false, 'nextPage' => null]);
        }

        $lang = (string) $request->session()->get('locale', 'en');
        $sections = $this->homeTimelineSections($lang);
        $sectionIndex = array_key_last($sections);
        $section = $sectionIndex === null ? [] : $sections[$sectionIndex];
        $perPage = (int) ($section['productsPerPage'] ?? 10);
        $flashSale = FlashSaleService::getActive($lang);

        $page = $this->baseProductQuery()
            ->orderByDesc('p.id')
            ->paginate($perPage, ['*'], 'all_products_page')
            ->through(fn ($p) => $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $lang));

        $productIds = $page->getCollection()->pluck('id')->unique()->values()->toArray();
        $variations = $this->loadProductVariations($productIds);
        $cardOptions = ['idPrefix' => 'tl-all-products-'.($sectionIndex ?? 0)];
        $html = '';

        foreach ($page->getCollection() as $product) {
            $html .= view('web.partials.product-card', [
                'p' => $product,
                'cardVariations' => $variations[$product->id] ?? [],
                'cardOptions' => $cardOptions,
            ])->render();
        }

        return response()->json([
            'html' => $html,
            'hasMore' => $page->hasMorePages(),
            'nextPage' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
        ]);
    }

    public function offers()
    {
        $coupons = DB::table('coupons')
            ->where('status', 'publish')
            ->where(function ($query): void {
                $query->whereNull('date_expires')
                    ->orWhere('date_expires', '>', now());
            })
            ->where(function ($query): void {
                $query->whereNull('usage_limit')
                    ->orWhereColumn('usage_count', '<', 'usage_limit');
            })
            ->orderByDesc('free_shipping')
            ->orderByDesc('amount')
            ->orderByDesc('date_created')
            ->get();

        return view('web.offers', compact('coupons'));
    }

    public function shop(Request $request)
    {
        // Keep the navigation/filter shell fast. Product data is loaded by the
        // browser immediately after the shell paints via the AJAX branch below.
        $isProductRequest = $request->ajax();
        $locale = strtolower((string) session('locale', 'en'));
        $flashSale = $isProductRequest ? FlashSaleService::getActive($locale) : null;

        // Shop prices are the minimum variation prices shown on each product card.
        // Accept only plain non-negative decimal values; malformed or complex input
        // is ignored instead of being passed into the query.
        $parseShopPrice = static function ($value): ?float {
            if (! is_scalar($value)) {
                return null;
            }

            $value = trim((string) $value);
            if ($value === '' || strlen($value) > 18 || ! preg_match('/^\\d+(?:\\.\\d{1,2})?$/D', $value)) {
                return null;
            }

            $price = (float) $value;
            return is_finite($price) && $price >= 0 ? $price : null;
        };
        $minPrice = $parseShopPrice($request->input('min_price'));
        $maxPrice = $parseShopPrice($request->input('max_price'));

        // A reversed range is normalized consistently so a pasted/edited URL still
        // produces a useful result and a coherent pair of controls.
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        $priceRange = null;

        $query = $this->baseProductQuery();

        // Build category hierarchy for sidebar
        $allCats = ShopCategoryList::get();

        $childCats  = $allCats->filter(fn($c) => $c->parent > 0)->groupBy('parent');

        // Collect all child IDs for a given category ID (including itself)
        $requestedCategories = $request->input('categories', []);
        if (! is_array($requestedCategories)) {
            $requestedCategories = [$requestedCategories];
        }
        if ($request->filled('category')) {
            $requestedCategories[] = $request->input('category');
        }
        $selectedCategoryIds = collect($requestedCategories)
            ->map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT))
            ->filter(fn ($id) => $id !== false && $id > 0)
            ->unique()->values()->all();
        $activeCategoryId = $selectedCategoryIds[0] ?? null;
        $filterCategoryIds = [];

        foreach ($selectedCategoryIds as $selectedCategoryId) {
            $filterCategoryIds[] = $selectedCategoryId;
            if (isset($childCats[$selectedCategoryId])) {
                foreach ($childCats[$selectedCategoryId] as $child) {
                    $filterCategoryIds[] = (int) $child->id;
                }
            }
        }
        $filterCategoryIds = array_values(array_unique($filterCategoryIds));

        if (! $isProductRequest) {
            $priceRange = app(ShopPriceRangeService::class)->forCategories($filterCategoryIds);
            $rangeMin = max(0, (float) ($priceRange->min_price ?? 0));
            $rangeMax = max($rangeMin, (float) ($priceRange->max_price ?? $rangeMin));

            // A price selection from the previous category can sit entirely
            // outside the newly selected category's available range. Clearing
            // that stale interval restores the new category's full slider range
            // instead of pinning both handles to one endpoint.
            $rangeHasNoOverlap = ($minPrice !== null && $minPrice > $rangeMax)
                || ($maxPrice !== null && $maxPrice < $rangeMin);
            if ($rangeHasNoOverlap) {
                $minPrice = null;
                $maxPrice = null;
            }

            if ($minPrice !== null) {
                $minPrice = min($rangeMax, max($rangeMin, $minPrice));
            }
            if ($maxPrice !== null) {
                $maxPrice = min($rangeMax, max($rangeMin, $maxPrice));
            }
            if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
                [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
            }
        }

        if (!empty($filterCategoryIds)) {
            $ids = $filterCategoryIds;
            $query->join('product_category as pc', function ($j) use ($ids) {
                $j->on('pc.product_id', '=', 'p.id')
                  ->whereIn('pc.category_id', $ids);
            })->distinct();
        }

        if ($request->filled('brand')) {
            $brandName = $request->brand;
            $brandId = DB::table('brands')->where('name', $brandName)->value('id');
            if ($brandId) {
                $query->where('p.brand_id', (string) $brandId);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('p.name', 'ilike', "%$search%")
                  ->orWhere('p.description', 'ilike', "%$search%");
            });
        }

        // The selected card price is MIN(pv.price), so filter the grouped query
        // with HAVING rather than a row-level variation predicate.
        if ($minPrice !== null) {
            $query->havingRaw('MIN(CAST(pv.price AS DECIMAL)) >= ?', [$minPrice]);
        }
        if ($maxPrice !== null) {
            $query->havingRaw('MIN(CAST(pv.price AS DECIMAL)) <= ?', [$maxPrice]);
        }

        if ($request->sort === 'price_asc')  $query->orderBy('price', 'asc');
        elseif ($request->sort === 'price_desc') $query->orderBy('price', 'desc');
        else $query->orderBy('p.id', 'desc');

        // AJAX / infinite-scroll request — return JSON with rendered card HTML
        if ($isProductRequest) {
            $rawProducts = $query->paginate(16)->withQueryString();
            $products    = $rawProducts->through(fn($p) =>
                $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $locale)
            );
            $productIds  = $products->pluck('id')->all();
            $cardVariations = [];

            if (!empty($productIds)) {
                $cardVariations = DB::table('product_variations')
                    ->whereIn('product_id', $productIds)
                    ->orderBy('main_variation', 'desc')
                    ->get()
                    ->map(function ($variation) {
                        $variation->attributes = is_string($variation->attributes)
                            ? (json_decode($variation->attributes, true) ?? json_decode(stripslashes($variation->attributes), true) ?? [])
                            : (array) $variation->attributes;
                        $variation->images = is_string($variation->images)
                            ? (json_decode($variation->images, true) ?? json_decode(stripslashes($variation->images), true) ?? [])
                            : (array) $variation->images;
                        return $variation;
                    })
                    ->groupBy('product_id')
                    ->toArray();
            }

            $html = '';
            foreach ($products as $p) {
                $html .= view('web.partials.product-card', [
                    'p'              => $p,
                    'cardVariations' => $cardVariations[$p->id] ?? [],
                    'cardOptions'    => ['variant' => 'shop', 'idPrefix' => 'shop'],
                ])->render();
            }
            return response()->json([
                'html'     => $html,
                'hasMore'  => $products->hasMorePages(),
                'nextPage' => $products->currentPage() + 1,
                'total'    => $products->total(),
            ]);
        }

        $parentCats = $allCats->filter(fn($c) => $c->parent == 0 || $c->parent === null)->values();

        // Find active parent: if a child is selected, its parent is considered "open"
        $activeParentId = null;
        if ($activeCategoryId) {
            $activeCat = $allCats->firstWhere('id', $activeCategoryId);
            if ($activeCat && $activeCat->parent > 0) {
                $activeParentId = $activeCat->parent;
            } else {
                $activeParentId = $activeCategoryId;
            }
        }

        $activeBrandName = $request->filled('brand') ? $request->brand : null;
        $allBrands = ShopBrandList::get();

        // This setting changes only the narrow-phone card layout. The desktop and
        // tablet grid remain unchanged, and an invalid/missing value safely keeps
        // the existing horizontal mobile presentation.
        $shopMobileLayout = ShopDisplayConfig::mobileLayout();
        // Arabic shop mode uses the compact two-column phone grid so localized
        // product cards remain consistent with the Arabic storefront direction.
        if ($locale === 'ar') {
            $shopMobileLayout = 'grid';
        }

        // Deliberately leave $products null here. Rendering product cards in the
        // initial response was the main reason the shop felt stuck before paint.
        $products = null;

        return response()
            ->view('web.shop', compact(
                'products', 'parentCats', 'childCats',
                'activeCategoryId', 'selectedCategoryIds', 'activeParentId',
                'activeBrandName', 'allBrands', 'shopMobileLayout',
                'priceRange', 'minPrice', 'maxPrice'
            ) + ['shopDisplay' => ShopDisplayConfig::get()])
            ->header('Cache-Control', 'private, no-cache');
    }

    public function product($id)
    {
        return $this->renderProduct($id);
    }

    public function vendorPreview(int $id)
    {
        $vendor = app(\App\Services\VendorWorkspace::class)->vendor();
        abort_unless($vendor && DB::table('products_data')->where('id', $id)
            ->where('vendor_id', $vendor->id)->exists(), 404);

        return $this->previewResponse($id);
    }

    public function adminPreview(int $id)
    {
        abort_unless(app(\App\Services\VendorWorkspace::class)->isAdmin(Auth::user()), 403);
        abort_unless(DB::table('products_data')->where('id', $id)->exists(), 404);
        return $this->previewResponse($id);
    }

    private function previewResponse(int $id)
    {
        return $this->renderProduct($id, true)
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function renderProduct($id, bool $vendorPreview = false)
    {
        $locale = (string) session('locale', 'en');
        $flashSale = FlashSaleService::getActive($locale);
        $data = $vendorPreview ? $this->productPageData($id, $locale, $flashSale, true)
            : StorefrontDataCache::rememberProduct(
            $locale, (string) $id, $flashSale,
            fn () => $this->productPageData($id, $locale, $flashSale)
        );

        $userReview = Auth::check()
            ? DB::table('product_reviews')
                ->where('user_id', Auth::id())
                ->where('product_id', $id)
                ->first()
            : null;
        $userReviewed = (bool) $userReview;

        $helpfulVoted = session('review_helpful_voted', []);

        // Check wishlist state from DB (logged-in) or session (guest)
        $inWishlist = Auth::check()
            ? DB::table('wishlists')->where('user_id', Auth::id())->where('product_id', $id)->exists()
            : in_array((int)$id, session('ramo_wishlist', []));

        $cartQuantities = $this->cartVariationQuantities($this->getCart(), (int) $id);

        return response()->view('web.product', $data + compact(
            'userReviewed', 'userReview', 'helpfulVoted', 'inWishlist', 'cartQuantities', 'vendorPreview'
        ))->header('Cache-Control', 'private, no-cache');
    }

    private function productPageData($id, string $locale, ?object $flashSale, bool $vendorPreview = false): array
    {
        $raw = $this->baseProductQuery($vendorPreview)
            ->addSelect('p.status', 'p.acceptance_status', 'p.purchasable')
            ->groupBy('p.status', 'p.acceptance_status', 'p.purchasable')
            ->where('p.id', $id)
            ->first();

        // Keep the public detail page available for published products whose
        // variation rows have not been created yet. The catalog query above
        // intentionally requires variations, but this page is also used as a
        // seller preview while a product is being set up.
        if (! $raw) {
            $raw = DB::table('products_data as p')
                ->where('p.id', $id)
                ->when(!$vendorPreview, fn ($query) => $query->where('p.status', 'publish')
                    ->where('p.acceptance_status', 'approved'))
                ->select(
                    'p.id', 'p.name', 'p.slug', 'p.images', 'p.translations',
                    'p.description', 'p.stock_quantity', 'p.unit',
                    'p.minimum_order_qty', 'p.max_orders_per_person', 'p.sold_individually',
                    'p.status', 'p.acceptance_status', 'p.purchasable',
                    'p.vendor_id', 'p.min_price as price', 'p.min_price as regular_price',
                    'p.min_price as sale_price', 'p.discount_percentage',
                    $this->productCategoryIdsSelect()
                )
                ->first();
        }

        if (! $raw) abort(404);

        $product    = $this->localizeTimelineProductText($this->parseProduct($raw, $flashSale), $locale);
        $variations = DB::table('product_variations')
            ->where('product_id', $id)
            ->orderBy('main_variation', 'desc')
            ->get()
            ->map(function ($v) {
                if (is_string($v->attributes)) {
                    $v->attributes = json_decode($v->attributes, true)
                        ?? json_decode(stripslashes($v->attributes), true)
                        ?? [];
                } else {
                    $v->attributes = (array) $v->attributes;
                }
                $v->images = is_string($v->images)
                    ? (json_decode($v->images, true) ?? json_decode(stripslashes($v->images), true) ?? [])
                    : (array) $v->images;
                return $v;
            });

        // ── Vendor info + more products from this vendor ──────────
        $vendor = null;
        $vendorProducts = collect();
        if (!empty($raw->vendor_id)) {
            $vendor = DB::table('vendor_users')
                ->where('id', $raw->vendor_id)
                ->first(['id','shop_name','shop_logo','rating','rating_count','product_count','shop_address','status']);
            if ($vendor) {
                $vendor->logo_url = AppConstants::imageUrl($vendor->shop_logo);
                $vendorProducts = $this->baseProductQuery()
                    ->where('p.vendor_id', $raw->vendor_id)
                    ->where('p.id', '!=', $id)
                    ->limit(8)
                    ->get()
                    ->map(fn($p) => $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $locale));
            }
        }

        $productCanBePurchased = !$vendorPreview && CartRules::purchasable($raw, $vendor?->status === 'approved');

        $related = $this->baseProductQuery()
            ->where('p.id', '!=', $id)
            ->orderByRaw('RANDOM()')
            ->limit(4)
            ->get()
            ->map(fn($p) => $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $locale));
        $relatedVariations = $this->loadProductVariations($related->pluck('id')->all());

        $reviews = DB::table('product_reviews as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->where('r.product_id', $id)
            ->where('r.approved', true)
            ->select(
                'r.*',
                DB::raw("COALESCE(
                    NULLIF(TRIM(COALESCE(u.first_name,'') || ' ' || COALESCE(u.last_name,'')), ''),
                    NULLIF(TRIM(COALESCE(u.firstname,'') || ' ' || COALESCE(u.lastname,'')), ''),
                    u.name,
                    u.display_name,
                    'Customer'
                ) as reviewer_name"),
                'u.avatar'
            )
            ->orderBy('r.created_at', 'desc')
            ->get();

        // Rating distribution (5 down to 1)
        $distribution = $reviews->countBy('rating');

        return compact(
            'product', 'productCanBePurchased', 'variations', 'related', 'relatedVariations',
            'vendor', 'vendorProducts', 'reviews', 'distribution'
        );
    }

    public function vendor($id)
    {
        $locale = session('locale', 'en');
        $flashSale = FlashSaleService::getActive($locale);
        $vendor = DB::table('vendor_users')
            ->where('id', $id)
            ->where('status', 'approved')
            ->first(['id','shop_name','shop_logo','shop_banner','rating','rating_count','product_count','shop_address','created_at']);

        if (! $vendor) abort(404);

        $vendor->logo_url   = AppConstants::imageUrl($vendor->shop_logo);
        $vendor->banner_url = AppConstants::imageUrl($vendor->shop_banner);

        $query = $this->baseProductQuery()
            ->where('p.vendor_id', $id);

        if (request()->sort === 'price_asc')       $query->orderBy('price', 'asc');
        elseif (request()->sort === 'price_desc')  $query->orderBy('price', 'desc');
        else                                        $query->orderBy('p.id', 'desc');

        $rawProducts = $query->paginate(12)->withQueryString();
        $products    = $rawProducts->through(fn($p) => $this->localizeTimelineProductText($this->parseProduct($p, $flashSale), $locale));
        $productVariations = $this->loadProductVariations($products->pluck('id')->all());

        return view('web.vendor', compact('vendor', 'products', 'productVariations'));
    }

    private function homeTimelineSections(string $lang): array
    {
        return TimelineLayoutService::ensureAllProductsLast(TimelineLayoutService::sections($lang), $lang);
    }

    private function loadProductVariations(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        return DB::table('product_variations')
            ->whereIn('product_id', $productIds)
            ->orderBy('main_variation', 'desc')
            ->get()
            ->map(function ($variation) {
                $variation->attributes = is_string($variation->attributes)
                    ? (json_decode($variation->attributes, true) ?? json_decode(stripslashes($variation->attributes), true) ?? [])
                    : (array) $variation->attributes;
                $variation->images = is_string($variation->images)
                    ? (json_decode($variation->images, true) ?? json_decode(stripslashes($variation->images), true) ?? [])
                    : (array) $variation->images;

                return $variation;
            })
            ->groupBy('product_id')
            ->toArray();
    }

    private function baseProductQuery(bool $includeUnpublished = false)
    {
        return DB::table('products_data as p')
            ->select(
                'p.id', 'p.name', 'p.slug', 'p.images', 'p.translations',
                'p.description', 'p.stock_quantity', 'p.unit',
                'p.minimum_order_qty', 'p.max_orders_per_person', 'p.sold_individually',
                'p.vendor_id',
                DB::raw('MIN(pv.price) as price'),
                DB::raw('MIN(pv.regular_price) as regular_price'),
                DB::raw('MIN(pv.sale_price) as sale_price'),
                DB::raw('MAX(p.discount_percentage) as discount_percentage'),
                $this->productCategoryIdsSelect()
            )
            ->join('product_variations as pv', 'pv.product_id', '=', 'p.id')
            ->when(!$includeUnpublished, fn ($query) => $query->where('p.status', 'publish')
                ->where('p.acceptance_status', 'approved'))
            ->groupBy(
                'p.id', 'p.name', 'p.slug', 'p.images', 'p.translations',
                'p.description', 'p.stock_quantity', 'p.unit',
                'p.minimum_order_qty', 'p.max_orders_per_person', 'p.sold_individually',
                'p.vendor_id'
            );
    }

    private function productCategoryIdsSelect()
    {
        $aggregate = DB::connection()->getDriverName() === 'sqlite'
            ? "group_concat(pc_sub.category_id, ',')"
            : "string_agg(pc_sub.category_id::text, ',')";

        return DB::raw("(SELECT {$aggregate} FROM product_category pc_sub WHERE pc_sub.product_id = p.id) as product_cat_ids");
    }

    /**
     * Add Timeline-only product text for the active language. The main English
     * name and description are retained whenever the selected locale is absent.
     */
    private function localizeTimelineProductText($product, string $locale)
    {
        $product->timeline_name = $product->name;
        $product->timeline_description = $product->description;
        $product->tl_display_name = $product->name;
        $product->tl_display_description = $product->description;

        if (strtolower($locale) === 'en') {
            return $product;
        }

        $translations = $product->translations ?? [];
        if (is_string($translations)) {
            $translations = json_decode($translations, true) ?? [];
        }

        foreach ((array) $translations as $translation) {
            if (! is_array($translation) || strtolower((string) ($translation['locale'] ?? '')) !== strtolower($locale)) {
                continue;
            }

            if (filled($translation['name'] ?? null)) {
                $product->timeline_name = $translation['name'];
                $product->tl_display_name = $translation['name'];
            }
            if (filled($translation['description'] ?? null)) {
                $product->timeline_description = $translation['description'];
                $product->tl_display_description = $translation['description'];
            }
            break;
        }

        return $product;
    }

    private function parseProduct($p, $flashSale = null)
    {
        $imgs = [];
        if ($p->images) {
            $decoded = is_string($p->images) ? json_decode($p->images, true) : (array) $p->images;
            if (is_array($decoded)) $imgs = $decoded;
        }

        $p->thumbnail_url = AppConstants::productThumbnailUrl($p->images);
        $p->gallery_urls  = AppConstants::productGalleryUrls($p->images);

        // Separate image groups for the product detail page
        $imgArr = [];
        if ($p->images) {
            $decoded = is_string($p->images) ? json_decode($p->images, true) : (array) $p->images;
            if (is_array($decoded)) $imgArr = $decoded;
        }
        $p->other_images_urls   = array_values(array_filter(array_map(
            fn($path) => AppConstants::imageUrl($path),
            (array) ($imgArr['other_images'] ?? [])
        )));
        $p->natural_images_urls = array_values(array_filter(array_map(
            fn($path) => AppConstants::imageUrl($path),
            (array) ($imgArr['natural_images'] ?? [])
        )));

        $p->price         = (float) ($p->price ?? 0);
        $p->regular_price = (float) ($p->regular_price ?? 0);
        $p->sale_price    = (float) ($p->sale_price ?? 0);
        $discPct          = (float) ($p->discount_percentage ?? 0);

        // Use regular_price as the authoritative original (undiscounted) price when available
        $basePrice = $p->regular_price > 0 ? $p->regular_price : $p->price;

        // If discount_percentage is set but no valid sale price exists, compute from regular_price
        if ($discPct > 0 && ($p->sale_price <= 0 || $p->sale_price >= $basePrice) && $basePrice > 0) {
            $p->sale_price = round($basePrice * (1 - $discPct / 100), 2);
        }

        $p->on_sale       = $p->sale_price > 0 && $p->sale_price < $basePrice;
        $p->display_price = $p->on_sale ? $p->sale_price : $basePrice;

        // Set price to the original (regular) price so the strikethrough shows the correct value
        if ($p->on_sale) {
            $p->price = $basePrice;
        }

        // Flash sale discount — applied after existing product pricing
        $p->flash_sale         = false;
        $p->flash_discount_pct = 0;
        if ($flashSale) {
            $qualifies = false;
            if ($flashSale->applyTo === 'all') {
                $qualifies = true;
            } elseif ($flashSale->applyTo === 'products') {
                $qualifies = in_array((int) $p->id, $flashSale->targetProductIds);
            } elseif ($flashSale->applyTo === 'categories') {
                $catIds    = array_map('intval', array_filter(explode(',', $p->product_cat_ids ?? '')));
                $qualifies = !empty(array_intersect($catIds, $flashSale->targetCategories));
            }

            if ($qualifies && $flashSale->discount > 0) {
                $origBase   = $p->on_sale ? $p->sale_price : ($p->regular_price > 0 ? $p->regular_price : $p->price);
                $flashPrice = round($origBase * (1 - $flashSale->discount / 100), 2);
                if ($flashPrice > 0 && $flashPrice < $origBase) {
                    if (!$p->on_sale) {
                        $p->price = $origBase;
                    }
                    $p->sale_price         = $flashPrice;
                    $p->on_sale            = true;
                    $p->display_price      = $flashPrice;
                    $p->flash_sale         = true;
                    $p->flash_discount_pct = $flashSale->discount;
                }
            }
        }

        $p->unit_label = null;
        if (!empty($p->unit)) {
            $unitData = is_string($p->unit) ? json_decode($p->unit, true) : (array)$p->unit;
            if (is_array($unitData)) {
                $unitName  = array_key_first($unitData);
                $unitValue = $unitData[$unitName];
                $p->unit_label = $unitValue . ' ' . $unitName;
            }
        }

        // Attach any active coupon that targets this product
        static $couponMap = null;
        if ($couponMap === null) {
            $couponMap = [];
            $coupons = DB::table('coupons')
                ->where('status', 'publish')
                ->whereRaw("(date_expires IS NULL OR date_expires > NOW())")
                ->get(['id', 'code', 'amount', 'discount_type', 'product_ids']);
            foreach ($coupons as $coupon) {
                $pids = json_decode($coupon->product_ids ?? '[]', true) ?? [];
                foreach ($pids as $pid) {
                    if (!isset($couponMap[(int)$pid])) {
                        $couponMap[(int)$pid] = $coupon;
                    }
                }
            }
        }
        $p->coupon = $couponMap[$p->id] ?? null;

        return $p;
    }
}

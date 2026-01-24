<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Enums\ActivityEvent;
use App\Models\ProductPrice;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\ProductTranslation;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use App\Http\Resources\ProductResource;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class ProductController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $products = QueryBuilder::for(Product::class)
            ->where('user_id', $request->user()->id)
            // ->leftJoin('product_prices', 'products.id', '=', 'product_prices.product_id')
            ->with(['translations:locale,name,description', 'price:id,product_id,currency,price'])
            ->allowedFilters([
                AllowedFilter::partial('sku'),
                AllowedFilter::exact('user_id'),
                AllowedFilter::exact('status'),
                AllowedFilter::exact('currency', 'price.currency'),
                AllowedFilter::exact('weight_unit'),
                AllowedFilter::exact('dimensions_unit'),
                AllowedFilter::exact('locale', 'translations.locale'),
                AllowedFilter::partial('name', 'translations.name'),
                AllowedFilter::partial('description', 'translations.description'),
                AllowedFilter::scope('min_price', 'priceMin'),
                AllowedFilter::scope('max_price', 'priceMax'),
                AllowedFilter::scope('min_weight', 'weightMin'),
                AllowedFilter::scope('max_weight', 'weightMax'),
                AllowedFilter::scope('min_length', 'lengthMin'),
                AllowedFilter::scope('max_length', 'lengthMax'),
                AllowedFilter::scope('min_height', 'heightMin'),
                AllowedFilter::scope('max_height', 'heightMax'),
            ])
            ->allowedSorts([
                AllowedSort::field('sku'),
                AllowedSort::field('weight'),
                AllowedSort::field('length'),
                AllowedSort::field('height'),
                AllowedSort::field('created_at'),
                AllowedSort::field('updated_at'),
                AllowedSort::field('name', 'translations.name'),
                AllowedSort::field('price', 'product_prices.price'),
            ])
            ->defaultSort('-created_at')
            ->select('products.*')
            ->simplePaginate(min($request->get('per_page', 50), 100));

        return ProductResource::collection($products)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        /** @var Product */
        $product = DB::transaction(function () use ($request) {
            /** @var Product */
            $product = Product::create($request->productAttributes());

            /** @var Collection<ProductTranslation> */
            $translations = $product->createTranslations($request->translationsAttributes());

            /** @var ProductPrice */
            $price = $product->createPrice($request->priceAttributes());

            $product->user()->increment('products_count');

            activity()
                ->causedBy($request->user())
                ->on($product)
                ->event(ActivityEvent::PRODUCT_STORED->value)
                ->createdAt(now())
                ->log(__('messages.log.product_stored', ['time' => now()->toDateTimeString()]));

            return $product->setRelations([
                'user' => $request->user(),
                'translations' => $translations,
                'price' => $price,
            ]);
        });

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): JsonResponse
    {
        $this->authorize('view', $product);

        return (new ProductResource($product->load(['user', 'translations', 'price'])))->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        /** @var Product */
        $product = DB::transaction(function () use ($request, $product) {
            $product->update($request->productAttributes());

            $product->setRelation('user', $request->user());

            if ($request->has('translations')) {
                $product->setRelation('translations', $product->updateTranslations($request->translationsAttributes()));
            }

            if ($request->hasAny(['price', 'currency', 'tax_rate'])) {
                $product->updatePrice($request->priceAttributes());
            }

            activity()
                ->causedBy($request->user())
                ->on($product)
                ->event(ActivityEvent::PRODUCT_UPDATED->value)
                ->createdAt(now())
                ->log(__('messages.log.product_updated', ['time' => now()->toDateTimeString()]));

            return $product->load('price');
        });

        return (new ProductResource($product))->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->authorize('delete', $product);

        DB::transaction(function () use ($request, $product) {
            $product->user()->decrement('products_count');

            $logged = $product;

            $product->delete();

            activity()
                ->causedBy($request->user())
                ->on($logged)
                ->event(ActivityEvent::PRODUCT_DELETED->value)
                ->createdAt(now())
                ->log(__('messages.log.product_deleted', ['time' => now()->toDateTimeString()]));
        });

        return response()->json(['message' => __('messages.product_deleted')]);
    }
}

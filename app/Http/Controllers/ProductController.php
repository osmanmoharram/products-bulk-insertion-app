<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductTranslation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $products = Product::with('user:id,name,slug,products_count')->simplePaginate(50);

        return ProductResource::collection($products)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        /** @var Product */
        $product = DB::transaction(function () use ($request): Product {
            /** @var Product */
            $product = Product::create($request->productAttributes());

            /** @var Collection<ProductTranslation> */
            $translations = $product->createTranslations($request->translationsAttributes());

            /** @var ProductPrice */
            $price = $product->createPrice($request->priceAttributes());

            $product->user()->increment('products_count');

            return $product->setRelations([
                'user' => $request->user(),
                'translations' => $translations,
                'price' => $price,
            ]);
        });

        activity()
            ->withProperties([
                'product_id' => $product->id,
                'product_sku' => $product->sku,
            ])
            ->log('New product was created at ' . now()->toDateTimeString());

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product): JsonResponse
    {
        return (new ProductResource($product))->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product = DB::transaction(function () use ($request, $product) {
            $product->update($request->productAttributes());

            $product->setRelation('user', $request->user());

            if ($request->has('translations')) {
                $product->setRelation('translations', $product->updateTranslations($request->translationsAttributes()));
            }

            if ($request->hasAny(['price', 'currency', 'tax_rate'])) {
                $product->price()->update($request->priceAttributes());
            }

            return $product->load('price');
        });

        activity()
            ->withProperties([
                'product_id' => $product->id,
                'product_sku' => $product->sku,
            ])
            ->log('Product was updated at ' . now()->toDateTimeString());

        return (new ProductResource($product))->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): JsonResponse
    {
        DB::transaction(function () use ($product) {
            $product->user()->decrement('products_count');

            $product->delete();
        });

        activity()
            ->withProperties([
                'product_id' => $product->id,
                'product_sku' => $product->sku,
            ])
            ->log('Product was deleted at ' . now()->toDateTimeString());

        return response()->json(['message' => 'Product deleted successfully']);
    }
}

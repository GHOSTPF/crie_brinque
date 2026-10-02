<?php

namespace App\Services;

use App\Enums\PriceType;
use App\Models\Product;
use App\Support\CostBreakdown;
use App\Support\CostInput;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Casos de uso do catálogo: consulta, persistência, foto e preços.
 */
class ProductService
{
    public const PHOTO_DISK = 'public';

    public const PHOTO_DIRECTORY = 'products';

    public function __construct(
        private readonly PrintCostCalculator $calculator,
        private readonly SettingsService $settings,
    ) {}

    /**
     * @param  array{search?: ?string, category?: ?string, active?: bool, low_stock?: bool}  $filters
     * @return Collection<int, Product>
     */
    public function list(array $filters = []): Collection
    {
        return Product::query()
            ->with('material')
            ->withCount('orderItems')
            ->search($filters['search'] ?? null)
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->when($filters['active'] ?? false, fn ($q) => $q->active())
            ->when($filters['low_stock'] ?? false, fn ($q) => $q->lowStock())
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Categorias já usadas, para sugestões no formulário e filtro.
     *
     * @return list<string>
     */
    public function categories(): array
    {
        return Product::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        $product = Product::query()->create($data);

        return $this->fresh($product);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $this->fresh($product);
    }

    public function delete(Product $product): void
    {
        $path = $product->photo_path;

        $product->delete();

        if ($path) {
            Storage::disk(self::PHOTO_DISK)->delete($path);
        }
    }

    public function updatePhoto(Product $product, UploadedFile $photo): Product
    {
        $previous = $product->photo_path;

        $product->photo_path = $photo->store(self::PHOTO_DIRECTORY, self::PHOTO_DISK);
        $product->save();

        if ($previous) {
            Storage::disk(self::PHOTO_DISK)->delete($previous);
        }

        return $this->fresh($product);
    }

    public function removePhoto(Product $product): Product
    {
        if ($product->photo_path) {
            Storage::disk(self::PHOTO_DISK)->delete($product->photo_path);
            $product->photo_path = null;
            $product->save();
        }

        return $this->fresh($product);
    }

    public static function photoUrl(Product $product): ?string
    {
        return $product->photo_path
            ? Storage::disk(self::PHOTO_DISK)->url($product->photo_path)
            : null;
    }

    /**
     * Custos por unidade e preços sugeridos (margens globais).
     */
    public function costs(Product $product): CostBreakdown
    {
        return $this->calculator->calculate(CostInput::fromProduct($product), $this->settings->parameters());
    }

    /**
     * Preço de venda: o informado no produto ou, se vazio, o sugerido.
     */
    public function price(Product $product, PriceType $type, ?CostBreakdown $costs = null): float
    {
        $manual = $type === PriceType::Wholesale ? $product->wholesale_price : $product->retail_price;

        if ($manual !== null) {
            return (float) $manual;
        }

        $costs ??= $this->costs($product);

        return $type === PriceType::Wholesale ? $costs->wholesale : $costs->retail;
    }

    private function fresh(Product $product): Product
    {
        return $product->refresh()->load('material')->loadCount('orderItems');
    }
}

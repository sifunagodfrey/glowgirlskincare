<?php

namespace App\Services\Catalog;

use App\Models\Manage\Products\Media;
use App\Models\Manage\Products\Product;
use App\Rules\YouTubeProductUrl;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

final class ProductMerchandising
{
    private const DIRECTORY = 'uploads/products/videos';

    public static function available(): bool
    {
        return once(fn () => Schema::hasTable('su_product_relationships')
            && Schema::hasTable('su_product_purposes')
            && Schema::hasTable('su_product_purpose')
            && Schema::hasColumns('su_media', ['source', 'youtube_video_id']));
    }

    public function form(?Product $product = null): array
    {
        if (! self::available()) {
            return ['merchandisingAvailable' => false];
        }

        $relationships = $product
            ? DB::table('su_product_relationships')->where('product_id', $product->id)
                ->orderBy('position')->orderBy('related_product_id')->get()
            : collect();

        return [
            'merchandisingAvailable' => true,
            'purposeOptions' => DB::table('su_product_purposes')->orderBy('position')->orderBy('name')
                ->get(['id', 'name'])->map(fn ($row) => ['id' => (int) $row->id, 'name' => $row->name])->all(),
            'productOptions' => Product::query()->when($product, fn ($query) => $query->whereKeyNot($product->id))
                ->orderBy('name')->orderBy('id')->get(['id', 'name', 'sku', 'is_active'])->map(fn ($other) => [
                    'id' => (int) $other->id,
                    'name' => $other->name . ($other->sku ? ' · ' . $other->sku : '') . ($other->is_active ? '' : ' (draft)'),
                ])->all(),
            'selectedPurposes' => $product
                ? DB::table('su_product_purpose')->where('product_id', $product->id)->pluck('purpose_id')->all()
                : [],
            'selectedRelated' => $relationships->where('relationship_type', 'related')->pluck('related_product_id')->all(),
            'selectedComplementary' => $relationships->where('relationship_type', 'complementary')->pluck('related_product_id')->all(),
            'savedVideos' => $product ? $product->media->where('type', 'video')->whereNull('variant_id')->sortBy('position') : collect(),
        ];
    }

    public function transact(FormRequest $request, Closure $callback)
    {
        $path = null;
        if ($request->boolean('merchandising_present') && $request->hasFile('video_upload')) {
            $file = $request->file('video_upload');
            $extension = $file->getMimeType() === 'video/webm' ? 'webm' : 'mp4';
            $fileName = Str::uuid() . '.' . $extension;
            File::ensureDirectoryExists(public_path(self::DIRECTORY));
            $file->move(public_path(self::DIRECTORY), $fileName);
            $path = self::DIRECTORY . '/' . $fileName;
        }

        try {
            return DB::transaction(fn () => $callback($path));
        } catch (Throwable $failure) {
            if ($path !== null) {
                try {
                    $this->deleteUnusedUpload($path);
                } catch (Throwable $cleanupFailure) {
                    report($cleanupFailure);
                }
            }

            throw $failure;
        }
    }

    public function sync(Product $product, FormRequest $request, ?string $uploadedPath): void
    {
        if (! $request->boolean('merchandising_present')) {
            return;
        }

        $purposeLinks = DB::table('su_product_purpose');
        (clone $purposeLinks)->where('product_id', $product->id)->delete();
        $purposes = array_values($request->validated('purpose_ids') ?? []);
        if ($purposes !== []) {
            $purposeLinks->insert(array_map(fn ($id) => ['product_id' => $product->id, 'purpose_id' => (int) $id], $purposes));
        }

        $relationships = DB::table('su_product_relationships');
        (clone $relationships)->where('product_id', $product->id)->delete();
        $rows = [];
        foreach (['related' => 'related_ids', 'complementary' => 'complementary_ids'] as $type => $field) {
            foreach (array_values($request->validated($field) ?? []) as $position => $target) {
                $rows[] = [
                    'product_id' => $product->id,
                    'related_product_id' => (int) $target,
                    'relationship_type' => $type,
                    'position' => $position,
                ];
            }
        }
        if ($rows !== []) {
            $relationships->insert($rows);
        }

        $videos = $product->media()->where('type', 'video')->whereNull('variant_id');
        $this->removeVideos((clone $videos)->whereKey($request->validated('remove_video_ids') ?? [])->get());

        $videoId = YouTubeProductUrl::videoId($request->validated('video_youtube_url') ?? '');
        if ($videoId !== null || $uploadedPath !== null) {
            $existing = $videoId === null ? null : (clone $videos)->where('youtube_video_id', $videoId)->first();
            if ($existing) {
                $existing->update(['caption' => $request->validated('video_caption')]);
                return;
            }

            $product->media()->create([
                'type' => 'video',
                'source' => $videoId === null ? 'upload' : 'youtube',
                'file_path' => $uploadedPath,
                'youtube_video_id' => $videoId,
                'caption' => $request->validated('video_caption'),
                'position' => (int) $videos->max('position') + 1,
            ]);
        }
    }

    public function removeVideos(iterable $videos): void
    {
        foreach ($videos as $video) {
            $path = $video->file_path;
            $video->delete();

            if (is_string($path)) {
                DB::afterCommit(fn () => $this->deleteUnusedUpload($path));
            }
        }
    }

    private function deleteUnusedUpload(string $path): void
    {
        if (preg_match('~^' . self::DIRECTORY . '/[a-f0-9-]{36}\\.(?:mp4|webm)$~D', $path)
            && ! Media::where('file_path', $path)->exists()) {
            File::delete(public_path($path));
        }
    }
}

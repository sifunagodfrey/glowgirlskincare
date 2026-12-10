<?php

namespace App\Services\AiSeo;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Rules
{
    public function __construct(private Activity $activity) {}

    public function current(string $type, ?int $category = null): ?object
    {
        return DB::table('su_ai_seo_rules')->where('content_type', $type)
            ->whereIn('category_scope_id', array_unique([(int) $category, 0]))
            ->whereNotNull('published_at')->where('published_at', '<=', now())
            ->orderByDesc('category_scope_id')->orderByDesc('version')->first();
    }

    public function profiles()
    {
        $latest = DB::table('su_ai_seo_rules')->selectRaw('MAX(id) AS id')
            ->groupBy('content_type', 'category_scope_id')->whereNotNull('published_at')
            ->where('published_at', '<=', now());
        return DB::table('su_ai_seo_rules as rules')->whereIn('rules.id', $latest)
            ->leftJoin('su_product_categories as categories', function ($join) {
                $join->on('categories.id', '=', 'rules.category_scope_id')->where('rules.content_type', 'product');
            })
            ->select('rules.*', 'categories.name as category_name')
            ->orderBy('rules.content_type')->orderBy('rules.category_scope_id')->get();
    }

    public function publish(int $id, string $name, array $points, array $parameters, int $actor): void
    {
        DB::transaction(function () use ($id, $name, $points, $parameters, $actor) {
            $table = DB::table('su_ai_seo_rules');
            $base = (clone $table)->where('id', $id)->first();
            abort_unless($base, 404);
            $scope = (clone $table)->where('content_type', $base->content_type)
                ->where('category_scope_id', $base->category_scope_id);
            (clone $scope)->orderBy('version')->lockForUpdate()->first();
            $latest = (clone $scope)->orderByDesc('version')->lockForUpdate()->first();
            if ($latest->id !== $base->id) {
                $this->reject('This profile has a newer version. Open the latest version before editing.');
            }

            $criteria = json_decode($base->criteria, true, 512, JSON_THROW_ON_ERROR);
            $sum = 0;
            foreach ($criteria['groups'] as &$group) {
                $field = $group['field'];
                $weight = 0;
                foreach ($group['checks'] as &$check) {
                    $input = $points[$field][$check['key']] ?? null;
                    if (filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]) === false || $input === null) {
                        $this->reject('Enter a whole number from 1 to 100 for each check.');
                    }
                    $check['points'] = (int) $input;
                    $weight += $check['points'];
                }
                unset($check);
                $group['weight'] = $weight;
                $sum += $weight;
            }
            unset($group);
            if ($sum !== 100) {
                $this->reject('The check weights must add up to 100.');
            }

            foreach ($criteria['parameters'] as $field => &$values) {
                foreach ($values as $key => &$value) {
                    $fieldInput = $parameters[$field] ?? [];
                    if (!is_array($fieldInput) || !array_key_exists($key, $fieldInput)) {
                        continue;
                    }
                    $input = $fieldInput[$key];
                    if ($input !== null && is_int($value)) {
                        if (filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]) === false) {
                            $this->reject('Numeric rule limits must be whole numbers from 0 to 10,000.');
                        }
                        $value = (int) $input;
                    } elseif ($key === 'required_fields' && ($input === null || is_string($input))) {
                        $value = $this->requiredSpecifications($input ?? '');
                    } elseif ($key === 'required_sections' && ($input === null || is_string($input))) {
                        $value = array_values(array_unique(array_filter(array_map('trim', explode(',', $input ?? '')))));
                        if (count($value) > 15 || collect($value)->contains(fn ($section) => mb_strlen($section) > 90)) {
                            $this->reject('Use up to 15 section names with at most 90 characters each.');
                        }
                    }
                }
                unset($value);
                foreach (['words', 'characters'] as $unit) {
                    if (isset($values['min_'.$unit], $values['max_'.$unit]) && $values['min_'.$unit] > $values['max_'.$unit]) {
                        $this->reject('A minimum length cannot be longer than its maximum.');
                    }
                }
            }
            unset($values);

            $newId = $table->insertGetId([
                'content_type' => $base->content_type, 'category_scope_id' => $base->category_scope_id,
                'version' => $latest->version + 1, 'name' => $name,
                'criteria' => json_encode($criteria, JSON_THROW_ON_ERROR),
                'created_by' => $actor, 'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->activity->add($actor, 'rule.published', ['id' => $newId, 'previous' => $base->id]);
        }, 3);
    }

    private function requiredSpecifications(string $text): array
    {
        $result = [];
        foreach (preg_split('/\\R/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $line) {
            $parts = explode(':', $line, 2);
            $key = trim($parts[0]);
            $aliases = array_values(array_unique(array_filter(array_map('trim', explode(',', $parts[1] ?? '')))));
            if (!preg_match('/^[a-z][a-z0-9_]{0,49}$/D', $key) || isset($result[$key])
                || $aliases === [] || count($aliases) > 12
                || collect($aliases)->contains(fn ($name) => mb_strlen($name) > 100)) {
                $this->reject('Use unique specification keys followed by a colon and up to 12 comma-separated labels.');
            }
            $result[$key] = ['key' => $key, 'aliases' => $aliases];
            if (count($result) > 30) {
                $this->reject('This profile can contain up to 30 required specifications.');
            }
        }

        return array_values($result);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['rules' => $message]);
    }
}

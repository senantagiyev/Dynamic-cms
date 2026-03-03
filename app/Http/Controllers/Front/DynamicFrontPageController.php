<?php

namespace App\Http\Controllers\Front;

use App\Cms\Services\TranslationService;
use App\Http\Controllers\Controller;
use App\Models\Cms\CmsEntry;
use App\Models\Cms\CmsEntryRelation;
use App\Models\Cms\CmsEntity;
use App\Models\Cms\CmsRoute;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class DynamicFrontPageController extends Controller
{
    public function __construct(private readonly TranslationService $translations)
    {
    }

    public function show(Request $request, ?string $path = null)
    {
        $normalizedPath = $this->normalizePath($path);

        if (!Schema::hasTable('cms_routes')) {
            return $normalizedPath === '/' ? view('welcome') : abort(404);
        }

        [$route, $routeParams] = $this->resolveRoute($normalizedPath);

        if (!$route) {
            if ($normalizedPath === '/') {
                return view('welcome');
            }

            abort(404);
        }

        abort_unless(view()->exists($route->view), 404, 'View tapilmadi');

        $payload = [
            'cmsRoute' => $route,
            'routeConfig' => $route->config ?? [],
            'routeParams' => $routeParams,
            'entity' => null,
            'entries' => collect(),
            'entry' => null,
            'paginator' => null,
            'isDetail' => false,
            'modelsData' => [],
        ];

        if ($route->entity_id) {
            [$entity, $entries, $paginator, $singleEntry, $isDetail] = $this->loadEntityData($route, $routeParams);

            $payload['entity'] = $entity;
            $payload['entries'] = $entries;
            $payload['entry'] = $singleEntry;
            $payload['paginator'] = $paginator;
            $payload['isDetail'] = $isDetail;
        }

        $bindings = data_get($route->config, 'bindings');
        if (is_array($bindings) && $bindings !== []) {
            $modelsData = $this->loadBindingsData($bindings);
            $payload['modelsData'] = $modelsData;

            foreach ($modelsData as $alias => $dataset) {
                $payload[$alias] = $dataset['entries'];
                $payload[$alias . '_entity'] = $dataset['entity'];
                $payload[$alias . '_paginator'] = $dataset['paginator'];
            }
        }

        return view($route->view, $payload);
    }

    private function loadBindingsData(array $bindings): array
    {
        $result = [];

        foreach ($bindings as $binding) {
            $alias = trim((string) data_get($binding, 'alias'));
            $entityId = (int) data_get($binding, 'entity_id');

            if ($alias === '' || $entityId <= 0) {
                continue;
            }

            $entity = CmsEntity::query()->with('fields')->find($entityId);
            if (!$entity) {
                continue;
            }

            $limit = max(1, min((int) data_get($binding, 'limit', 20), 500));
            $status = (string) data_get($binding, 'status', 'all');
            $orderBy = in_array(data_get($binding, 'order_by', 'id'), ['id', 'created_at', 'updated_at'], true)
                ? data_get($binding, 'order_by', 'id')
                : 'id';
            $orderDirection = data_get($binding, 'order_direction', 'desc') === 'asc' ? 'asc' : 'desc';
            $paginate = (bool) data_get($binding, 'paginate', false);

            $query = CmsEntry::query()
                ->where('entity_id', $entity->id)
                ->orderBy($orderBy, $orderDirection);

            if ($status !== 'all') {
                $query->where('status', $status);
            }

            if ($paginate) {
                $paginator = $query->paginate($limit)->withQueryString();
                $entries = $paginator->getCollection()->map(fn(CmsEntry $entry) => $this->transformEntry($entry));
                $paginator->setCollection($entries);

                $result[$alias] = [
                    'entity' => $entity,
                    'entries' => $entries,
                    'paginator' => $paginator,
                ];

                continue;
            }

            $entries = $query->limit($limit)->get()->map(fn(CmsEntry $entry) => $this->transformEntry($entry));

            $result[$alias] = [
                'entity' => $entity,
                'entries' => $entries,
                'paginator' => null,
            ];
        }

        return $result;
    }

    private function loadEntityData(CmsRoute $route, array $routeParams): array
    {
        $entity = CmsEntity::query()->with('fields')->findOrFail($route->entity_id);
        $config = is_array($route->config) ? $route->config : [];

        $limit = max(1, min((int) ($config['limit'] ?? 20), 500));
        $status = (string) ($config['status'] ?? 'all');
        $orderBy = in_array(($config['order_by'] ?? 'id'), ['id', 'created_at', 'updated_at'], true)
            ? $config['order_by']
            : 'id';
        $orderDirection = ($config['order_direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $paginate = (bool) ($config['paginate'] ?? false);

        $query = CmsEntry::query()
            ->where('entity_id', $entity->id)
            ->orderBy($orderBy, $orderDirection);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $detailConfig = is_array($config['detail'] ?? null) ? $config['detail'] : [];
        $detailEnabled = (bool) ($detailConfig['enabled'] ?? false);

        if ($detailEnabled) {
            $paramName = (string) ($detailConfig['param'] ?? 'slug');
            $lookupField = (string) ($detailConfig['lookup_field'] ?? $paramName);
            $paramValue = $routeParams[$paramName] ?? null;

            abort_if(!$paramValue, 404, 'Detala aid parametr tapilmadi');

            $entryQuery = clone $query;
            $this->applyLookupFilter($entryQuery, $lookupField, $paramValue);
            $entry = $entryQuery->first();

            abort_if(!$entry, 404, 'Kontent tapilmadi');

            $transformed = $this->transformEntry($entry);

            return [$entity, collect([$transformed]), null, $transformed, true];
        }

        if ($paginate) {
            $paginator = $query->paginate($limit)->withQueryString();
            $entries = $paginator->getCollection()->map(fn(CmsEntry $entry) => $this->transformEntry($entry));
            $paginator->setCollection($entries);

            return [$entity, $entries, $paginator, null, false];
        }

        $entries = $query->limit($limit)->get()->map(fn(CmsEntry $entry) => $this->transformEntry($entry));

        return [$entity, $entries, null, null, false];
    }

    private function applyLookupFilter($query, string $lookupField, mixed $paramValue): void
    {
        $nativeColumns = ['id', 'status', 'created_at', 'updated_at'];

        if (in_array($lookupField, $nativeColumns, true)) {
            $query->where($lookupField, $paramValue);

            return;
        }

        $query->where("data->{$lookupField}", $paramValue);
    }

    private function transformEntry(CmsEntry $entry): array
    {
        $data = $this->localizeValue($entry->data ?? []);
        $relations = $this->loadEntryRelations($entry);

        foreach ($relations as $slug => $value) {
            if (array_key_exists($slug, $data)) {
                continue;
            }

            if (is_array($value) && isset($value['items'])) {
                $items = $value['items'];
                $data[$slug] = $value['is_multiple']
                    ? collect($items)->pluck('id')->all()
                    : data_get($items, '0.id');
            }
        }

        return [
            'id' => $entry->id,
            'status' => $entry->status,
            'data' => $data,
            'relations' => $relations,
            'created_at' => $entry->created_at,
            'updated_at' => $entry->updated_at,
        ];
    }

    private function loadEntryRelations(CmsEntry $entry): array
    {
        $rows = CmsEntryRelation::query()
            ->with(['relationField:id,slug,options', 'targetEntry'])
            ->where('entry_id', $entry->id)
            ->orderBy('position')
            ->get();

        return $rows
            ->groupBy(fn(CmsEntryRelation $row) => $row->relationField?->slug)
            ->map(function (Collection $items): array {
                $first = $items->first();
                $relationType = data_get($first?->relationField?->options, 'relation.relation_type');
                $isMultiple = in_array($relationType, ['hasMany', 'manyToMany', 'morphMany'], true);

                $mapped = $items
                    ->filter(fn(CmsEntryRelation $row) => $row->targetEntry)
                    ->map(function (CmsEntryRelation $row): array {
                        $target = $row->targetEntry;
                        $targetData = $this->localizeValue($target->data ?? []);

                        return [
                            'id' => $target->id,
                            'label' => $this->resolveEntryLabel($targetData, $target->id),
                            'data' => $targetData,
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'is_multiple' => $isMultiple,
                    'items' => $mapped,
                ];
            })
            ->all();
    }

    private function resolveEntryLabel(array $data, int $id): string
    {
        foreach (['title', 'name', 'label', 'slug'] as $key) {
            $value = data_get($data, $key);
            if (filled($value) && !is_array($value)) {
                return (string) $value;
            }
        }

        return '#' . $id;
    }

    private function localizeValue(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (array_intersect(array_keys($value), $this->translations->locales()) !== []) {
            return $this->translations->resolveLocaleValue($value);
        }

        foreach ($value as $key => $child) {
            $value[$key] = $this->localizeValue($child);
        }

        return $value;
    }

    private function normalizePath(?string $path): string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return '/';
        }

        return '/' . trim($path, '/');
    }

    private function resolveRoute(string $normalizedPath): array
    {
        $exact = CmsRoute::query()
            ->where('is_active', true)
            ->where('path', $normalizedPath)
            ->first();

        if ($exact) {
            return [$exact, []];
        }

        $patternRoutes = CmsRoute::query()
            ->where('is_active', true)
            ->where('path', 'like', '%{%')
            ->get();

        foreach ($patternRoutes as $candidate) {
            $params = $this->matchPattern($candidate->path, $normalizedPath);

            if ($params !== null) {
                return [$candidate, $params];
            }
        }

        return [null, []];
    }

    private function matchPattern(string $routePath, string $currentPath): ?array
    {
        $routeSegments = array_values(array_filter(explode('/', trim($routePath, '/')), fn($s) => $s !== ''));
        $currentSegments = array_values(array_filter(explode('/', trim($currentPath, '/')), fn($s) => $s !== ''));

        if (count($routeSegments) !== count($currentSegments)) {
            return null;
        }

        $params = [];

        foreach ($routeSegments as $index => $routeSegment) {
            $currentSegment = $currentSegments[$index];

            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $routeSegment, $matches)) {
                $params[$matches[1]] = urldecode((string) $currentSegment);
                continue;
            }

            if ($routeSegment !== $currentSegment) {
                return null;
            }
        }

        return $params;
    }
}

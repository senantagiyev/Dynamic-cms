<?php

namespace App\Http\Controllers\Api\Cms;

use App\Cms\Services\EntryService;
use App\Cms\Services\SchemaCacheService;
use App\Cms\Services\TranslationService;
use App\Cms\Services\ValidationCompilerService;
use App\Http\Controllers\Controller;
use App\Models\Cms\CmsEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DynamicEntityApiController extends Controller
{
    public function __construct(
        private readonly SchemaCacheService $schemaCache,
        private readonly ValidationCompilerService $validationCompiler,
        private readonly EntryService $entryService,
        private readonly TranslationService $translations,
    ) {
    }

    public function index(Request $request, string $entitySlug): JsonResponse
    {
        $entity = $this->schemaCache->getEntityBySlug($entitySlug);

        abort_if(!$entity, 404, 'Entity not found');

        $perPage = min((int) $request->integer('per_page', config('cms.api.pagination', 20)), (int) config('cms.api.max_pagination', 100));
        $query = CmsEntry::query()->where('entity_id', $entity->id);

        foreach ((array) $request->query('filter', []) as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where("data->{$field}", 'like', '%' . $value . '%');
        }

        if ($sort = $request->query('sort')) {
            $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
            $column = ltrim((string) $sort, '-');

            if (in_array($column, ['id', 'created_at', 'updated_at', 'status'], true)) {
                $query->orderBy($column, $direction);
            }
        }

        $entries = $query->paginate($perPage);

        return response()->json([
            'data' => $entries->getCollection()->map(fn(CmsEntry $entry) => $this->transformEntry($entry))->all(),
            'meta' => [
                'current_page' => $entries->currentPage(),
                'per_page' => $entries->perPage(),
                'total' => $entries->total(),
                'last_page' => $entries->lastPage(),
            ],
        ]);
    }

    public function show(string $entitySlug, int $id): JsonResponse
    {
        $entity = $this->schemaCache->getEntityBySlug($entitySlug);

        abort_if(!$entity, 404, 'Entity not found');

        $entry = CmsEntry::query()
            ->where('entity_id', $entity->id)
            ->findOrFail($id);

        return response()->json(['data' => $this->transformEntry($entry)]);
    }

    public function store(Request $request, string $entitySlug): JsonResponse
    {
        $entity = $this->schemaCache->getEntityBySlug($entitySlug);

        abort_if(!$entity, 404, 'Entity not found');
        abort_if(!$request->user(), 401, 'Authentication required');
        abort_if($request->user()->cannot('entry.edit'), 403);

        $rules = $this->validationCompiler->compile($entity->fields);
        $validated = $request->validate($rules);
        $normalized = $this->entryService->normalizePayload($entity, $validated);

        $entry = CmsEntry::query()->create([
            'entity_id' => $entity->id,
            'data' => $normalized['data'],
            'status' => $request->string('status', 'draft')->toString(),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $this->entryService->syncRelations($entry, $normalized['relations']);

        return response()->json(['data' => $this->transformEntry($entry)], 201);
    }

    public function update(Request $request, string $entitySlug, int $id): JsonResponse
    {
        $entity = $this->schemaCache->getEntityBySlug($entitySlug);

        abort_if(!$entity, 404, 'Entity not found');
        abort_if(!$request->user(), 401, 'Authentication required');
        abort_if($request->user()->cannot('entry.edit'), 403);

        $entry = CmsEntry::query()->where('entity_id', $entity->id)->findOrFail($id);

        $rules = $this->validationCompiler->compile($entity->fields);
        $validated = $request->validate($rules);
        $normalized = $this->entryService->normalizePayload($entity, $validated);

        $entry->update([
            'data' => $normalized['data'],
            'status' => $request->string('status', $entry->status)->toString(),
            'updated_by' => $request->user()->id,
        ]);

        $this->entryService->syncRelations($entry, $normalized['relations']);

        return response()->json(['data' => $this->transformEntry($entry)]);
    }

    public function destroy(Request $request, string $entitySlug, int $id): JsonResponse
    {
        $entity = $this->schemaCache->getEntityBySlug($entitySlug);

        abort_if(!$entity, 404, 'Entity not found');
        abort_if(!$request->user(), 401, 'Authentication required');
        abort_if($request->user()->cannot('entry.delete'), 403);

        $entry = CmsEntry::query()->where('entity_id', $entity->id)->findOrFail($id);
        $entry->delete();

        return response()->json(status: 204);
    }

    private function transformEntry(CmsEntry $entry): array
    {
        $data = $this->localizeValue($entry->data ?? []);

        return [
            'id' => $entry->id,
            'entity_id' => $entry->entity_id,
            'status' => $entry->status,
            'data' => $data,
            'created_at' => $entry->created_at,
            'updated_at' => $entry->updated_at,
        ];
    }

    private function localizeValue(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $keys = array_keys($value);

        if (array_intersect($keys, $this->translations->locales()) !== []) {
            return $this->translations->resolveLocaleValue($value);
        }

        foreach ($value as $key => $child) {
            $value[$key] = $this->localizeValue($child);
        }

        return $value;
    }
}

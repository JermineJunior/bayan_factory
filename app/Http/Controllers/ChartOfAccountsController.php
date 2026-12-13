<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Representative;
use App\Models\Restriction;
use App\Models\Supplier;
use App\Models\Tree1;
use App\Models\Tree2;
use App\Models\Tree3;
use App\Models\Tree4;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ChartOfAccountsController extends Controller
{
    public function index(Request $request): View
    {
        $roots = Tree1::query()
            ->orderBy('tree1_code')
            ->get();

        $level2 = Tree2::query()
            ->orderBy('tree2_code')
            ->get();

        $rootCounts = $this->childCountsForItems(1, $roots);
        $level2Counts = $this->childCountsForItems(2, $level2);
        $rootsByCode = $roots->keyBy(fn (Tree1 $root) => (int) $root->tree1_code);
        $rootsById = $roots->keyBy('id');

        $sidebar = $roots->map(function (Tree1 $root) use ($rootCounts) {
            return [
                'id' => (int) $root->id,
                'code' => (int) $root->tree1_code,
                'name' => $root->tree1_name,
                'children_count' => (int) ($rootCounts[(int) $root->id] ?? 0),
            ];
        })->values()->all();

        $level2Rows = $level2->map(function (Tree2 $child) use ($level2Counts, $rootsByCode, $rootsById) {
            $rootCode = intdiv((int) $child->tree2_code, 10);
            $parent = $rootsByCode->get($rootCode) ?: $rootsById->get((int) $child->tree1_id);

            return [
                'id' => (int) $child->id,
                'code' => (int) $child->tree2_code,
                'name' => $child->tree2_name,
                'children_count' => (int) ($level2Counts[(int) $child->id] ?? 0),
                'parent_id' => $parent ? (int) $parent->id : null,
            ];
        })->values()->all();

        $initialLevel = (int) $request->query('level');
        $initialId = (int) $request->query('id');
        $initial = null;

        $validInitialId = $initialId > 0 || ($initialLevel === 2 && $initialId < 0);

        if (in_array($initialLevel, [1, 2, 3], true) && $validInitialId) {
            $initial = ['level' => $initialLevel, 'id' => $initialId];
        } elseif ($sidebar !== []) {
            $initial = ['level' => 1, 'id' => $sidebar[0]['id']];
        }

        return view('chart.index', [
            'sidebar' => $sidebar,
            'level2' => $level2Rows,
            'initial' => $initial,
            'permissions' => $this->permissions(),
            'contactGroups' => array_keys(config('chart_of_accounts.contact_groups', [])),
            'levels' => config('chart_of_accounts.levels'),
        ]);
    }

    public function children(Request $request): JsonResponse
    {
        $level = (int) $request->query('level');
        $id = (int) $request->query('id');

        if (!in_array($level, [1, 2, 3], true)) {
            abort(404);
        }

        $unclassifiedRoot = null;

        if ($level === 2 && $id < 0) {
            $unclassifiedRoot = Tree1::find(-$id);

            if (!$unclassifiedRoot) {
                abort(404);
            }

            $node = $unclassifiedRoot;
        } else {
            $node = $this->modelClass($level)::find($id);

            if (!$node) {
                abort(404);
            }
        }

        $childLevel = $level + 1;
        $pageSize = (int) config('chart_of_accounts.page_size');
        $offset = max(0, (int) $request->query('offset', 0));
        $q = trim((string) $request->query('q', ''));
        $showInactive = (int) $request->query('inactive', 0) === 1;

        if ($unclassifiedRoot !== null) {
            return response()->json($this->unclassifiedPayload($unclassifiedRoot, $offset, $q));
        }

        $codeColumn = $this->codeColumn($childLevel);
        $nameColumn = $this->nameColumn($childLevel);

        $query = $this->childScope($childLevel, $node);

        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($filter) use ($like, $codeColumn, $nameColumn) {
                $filter->where($nameColumn, 'like', $like)
                    ->orWhere($codeColumn, 'like', $like);
            });
        }

        if ($childLevel === 4 && !$showInactive) {
            $query->where('status', 1);
        }

        $total = (clone $query)->count();

        $items = $query
            ->orderBy($codeColumn)
            ->offset($offset)
            ->limit($pageSize + 1)
            ->get();

        $hasMore = $items->count() > $pageSize;
        $items = $items->take($pageSize)->values();

        $itemIds = $items->pluck('id')->all();
        $balances = $this->balancesForItems($childLevel, $items);
        $childCounts = $this->childCountsForItems($childLevel, $items);
        $contact = $this->contactMaps($level, $node, $items);
        $permissions = $this->permissions();

        $restrictedIds = [];
        $customerIds = [];

        if ($childLevel === 4 && $itemIds !== []) {
            $restrictedIds = Restriction::query()
                ->whereIn('tree4_id', $itemIds)
                ->distinct()
                ->pluck('tree4_id')
                ->mapWithKeys(fn ($value) => [(int) $value => true])
                ->all();

            $customerIds = Customer::query()
                ->whereIn('tree4_id', $itemIds)
                ->whereNotNull('tree4_id')
                ->distinct()
                ->pluck('tree4_id')
                ->mapWithKeys(fn ($value) => [(int) $value => true])
                ->all();
        }

        $rows = $items->map(function ($item) use ($childLevel, $balances, $childCounts, $contact, $restrictedIds, $customerIds, $permissions) {
            return $this->rowPayload(
                $childLevel,
                $item,
                $balances,
                $contact,
                $restrictedIds,
                $customerIds,
                $permissions,
                (int) ($childCounts[(int) $item->id] ?? 0)
            );
        })->all();

        if ($level === 1 && $offset === 0 && $q === '') {
            $orphans = $this->orphanRowsForRoot($node);

            if ($orphans->isNotEmpty()) {
                $orphanBalances = $this->balancesForMixedItems($orphans);
                $orphanBalance = 0.0;

                foreach ($orphans as $orphan) {
                    $orphanBalance += (float) ($orphanBalances[$orphan['level'] . ':' . (int) $orphan['item']->id] ?? 0);
                }

                array_unshift($rows, [
                    'level' => 2,
                    'id' => -(int) $node->id,
                    'code' => null,
                    'name' => 'حسابات غير مصنفة',
                    'is_folder' => true,
                    'children_count' => $orphans->count(),
                    'balance' => round($orphanBalance, 2),
                    'phone' => null,
                    'address' => null,
                    'status' => 1,
                    'is_system' => false,
                    'editable' => false,
                    'can_edit' => false,
                    'can_delete' => false,
                    'delete_reason' => null,
                    'statement_url' => null,
                ]);

                $total++;
            }
        }

        $pageBalance = 0.0;

        foreach ($rows as $row) {
            $pageBalance += (float) $row['balance'];
        }

        $lockedMessage = $this->lockedMessageForNode($level, $node);

        return response()->json([
            'account' => [
                'level' => $level,
                'id' => (int) $node->id,
                'code' => (int) $node->{$this->codeColumn($level)},
                'name' => $node->{$this->nameColumn($level)},
                'locked' => $lockedMessage !== null,
                'can_add' => $level < 4 && $lockedMessage === null && $permissions['add'],
            ],
            'breadcrumb' => $this->breadcrumb($level, $node),
            'child_level' => $childLevel,
            'rows' => $rows,
            'show_contact' => $contact['show'],
            'total' => $total,
            'page_count' => count($rows),
            'page_balance' => round($pageBalance, 2),
            'offset' => $offset,
            'next_offset' => $offset + $items->count(),
            'has_more' => $hasMore,
        ]);
    }

    public function nextCode(Request $request): JsonResponse
    {
        $level = (int) $request->query('level');
        $parentId = (int) $request->query('parent_id');

        if (!in_array($level, [1, 2, 3, 4], true)) {
            return $this->jsonError(config('chart_of_accounts.messages.invalid_level'));
        }

        try {
            if ($level === 1) {
                $code = $this->nextRootCode(false);
            } else {
                if ($parentId <= 0) {
                    throw new RuntimeException(config('chart_of_accounts.messages.parent_not_found'));
                }

                $parent = $this->parentData($level, $parentId, false);

                if ($parent['locked']) {
                    throw new RuntimeException(config('chart_of_accounts.messages.locked_group'));
                }

                $code = $this->generateNextCode($level, $parentId, $parent['code'], false);
            }
        } catch (RuntimeException $exception) {
            return $this->jsonError($exception->getMessage());
        }

        return response()->json(['success' => true, 'code' => $code]);
    }

    public function store(Request $request): JsonResponse
    {
        $level = (int) $request->input('level');

        if (!in_array($level, [1, 2, 3, 4], true)) {
            return $this->jsonError(config('chart_of_accounts.messages.invalid_level'));
        }

        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(
                    config("chart_of_accounts.levels.$level.table"),
                    config("chart_of_accounts.levels.$level.name_column")
                ),
            ],
        ];

        if ($level > 1) {
            $rules['parent_id'] = ['required', 'integer'];
        }

        $validator = Validator::make($request->all(), $rules, $this->nameMessages());

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $name = trim((string) $validator->validated()['name']);
        $parentId = $level > 1 ? (int) $validator->validated()['parent_id'] : null;
        $status = (string) $request->input('status', '1') === '0' ? 0 : 1;

        try {
            $node = DB::transaction(function () use ($level, $parentId, $name, $status) {
                if ($level === 1) {
                    $maxId = (int) (Tree1::lockForUpdate()->max('id') ?? 0);

                    return Tree1::create([
                        'id' => $maxId + 1,
                        'tree1_name' => $name,
                        'tree1_code' => $this->nextRootCode(),
                    ]);
                }

                $parent = $this->parentData($level, $parentId);

                if ($parent['locked']) {
                    throw new RuntimeException(config('chart_of_accounts.messages.locked_group'));
                }

                $code = $this->generateNextCode($level, $parentId, $parent['code']);

                if ($level === 4) {
                    return Tree4::create([
                        'tree4_name' => $name,
                        'tree4_code' => $code,
                        'tree3_id' => $parent['fields']['tree3_id'],
                        'tree3_code' => $parent['fields']['tree3_code'],
                        'status' => $status,
                        'user_id' => Auth::id(),
                    ]);
                }

                $model = $this->modelClass($level);

                return $model::create(array_merge([
                    $this->nameColumn($level) => $name,
                    $this->codeColumn($level) => $code,
                ], $parent['fields']));
            });
        } catch (RuntimeException $exception) {
            return $this->jsonError($exception->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => config('chart_of_accounts.messages.created'),
            'id' => (int) $node->id,
            'level' => $level,
            'parent_id' => $parentId,
            'code' => (int) $node->{$this->codeColumn($level)},
            'name' => $node->{$this->nameColumn($level)},
        ]);
    }

    public function update(Request $request, int $level, int $id): JsonResponse
    {
        if (!in_array($level, [1, 2, 3, 4], true)) {
            return $this->jsonError(config('chart_of_accounts.messages.invalid_level'));
        }

        $model = $this->modelClass($level);
        $node = $model::find($id);

        if (!$node) {
            return $this->jsonError('الحساب غير موجود', 404);
        }

        $lockedMessage = $this->lockedMessageForNode($level, $node);

        if ($lockedMessage !== null) {
            return $this->jsonError($lockedMessage);
        }

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(
                    config("chart_of_accounts.levels.$level.table"),
                    config("chart_of_accounts.levels.$level.name_column")
                )->ignore($id),
            ],
        ], $this->nameMessages());

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $name = trim((string) $validator->validated()['name']);
        $data = [$this->nameColumn($level) => $name];

        if ($level === 4 && $request->has('status')) {
            $data['status'] = (string) $request->input('status') === '0' ? 0 : 1;
        }

        $node->update($data);

        return response()->json([
            'success' => true,
            'message' => config('chart_of_accounts.messages.updated'),
            'id' => (int) $node->id,
            'level' => $level,
            'code' => (int) $node->{$this->codeColumn($level)},
            'name' => $name,
            'status' => $level === 4 ? (int) $node->status : 1,
        ]);
    }

    public function destroy(int $level, int $id): JsonResponse
    {
        if (!in_array($level, [1, 2, 3, 4], true)) {
            return $this->jsonError(config('chart_of_accounts.messages.invalid_level'));
        }

        $model = $this->modelClass($level);
        $node = $model::find($id);

        if (!$node) {
            return $this->jsonError('الحساب غير موجود', 404);
        }

        $reason = $this->deleteReason(
            $level,
            $this->lockedMessageForNode($level, $node),
            $this->childrenCount($level, $id) > 0,
            $level === 4 && Restriction::where('tree4_id', $id)->exists(),
            $level === 4 && Customer::where('tree4_id', $id)->exists(),
            (int) $node->{$this->codeColumn($level)}
        );

        if ($reason !== null) {
            return $this->jsonError($reason);
        }

        $node->delete();

        return response()->json([
            'success' => true,
            'message' => config('chart_of_accounts.messages.deleted'),
            'id' => $id,
            'level' => $level,
        ]);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $node = Tree4::find($id);

        if (!$node) {
            return $this->jsonError('الحساب غير موجود', 404);
        }

        $lockedMessage = $this->lockedMessageForNode(4, $node);

        if ($lockedMessage !== null) {
            return $this->jsonError($lockedMessage);
        }

        $node->status = $node->status ? 0 : 1;
        $node->save();

        return response()->json([
            'success' => true,
            'message' => config('chart_of_accounts.messages.status_updated'),
            'id' => (int) $node->id,
            'status' => (int) $node->status,
        ]);
    }

    private function rowPayload(
        int $level,
        $item,
        array $balances,
        array $contact,
        array $restrictedIds,
        array $customerIds,
        array $permissions,
        int $childrenCount = 0
    ): array {
        $code = (int) $item->{$this->codeColumn($level)};
        $name = $item->{$this->nameColumn($level)};
        $parentTree3Code = $level === 4 ? (int) $item->tree3_code : null;
        $lockedMessage = $this->lockedMessageForValues($level, $code, $parentTree3Code);
        $deleteReason = $this->deleteReason(
            $level,
            $lockedMessage,
            $childrenCount > 0,
            $level === 4 && isset($restrictedIds[(int) $item->id]),
            $level === 4 && isset($customerIds[(int) $item->id]),
            $code
        );
        $statementUrl = null;

        if ($level === 4 && Route::has('account.statement')) {
            $statementUrl = route('account.statement', ['tree4' => (int) $item->id]);
        }

        return [
            'level' => $level,
            'id' => (int) $item->id,
            'code' => $code,
            'name' => $name,
            'is_folder' => $level < 4,
            'children_count' => $childrenCount,
            'balance' => round((float) ($balances[$level . ':' . (int) $item->id] ?? 0), 2),
            'phone' => $contact['phones'][$item->id] ?? null,
            'address' => $contact['addresses'][$item->id] ?? null,
            'status' => $level === 4 ? (int) $item->status : 1,
            'is_system' => $this->isSystemAccount($level, $code, $parentTree3Code),
            'editable' => $lockedMessage === null,
            'can_edit' => $permissions['edit'],
            'can_delete' => $permissions['delete'] && $deleteReason === null,
            'delete_reason' => $deleteReason,
            'statement_url' => $statementUrl,
        ];
    }

    private function balancesForItems(int $level, Collection $items): array
    {
        if ($items->isEmpty()) {
            return [];
        }

        if ($level === 4) {
            $owners = [];

            foreach ($items as $item) {
                $owners[(int) $item->id] = (int) $item->id;
            }

            return $this->aggregateBalances(4, $owners);
        }

        if ($level === 3) {
            return $this->aggregateBalances(3, $this->tree4OwnersForTree3Items($items));
        }

        if ($level === 2) {
            $tree3 = $this->tree3ItemsForTree2Items($items);
            $tree4Owners = $this->tree4OwnersForTree3Items($tree3['items']);
            $owners = [];

            foreach ($tree4Owners as $tree4Id => $tree3Id) {
                if (isset($tree3['owners'][$tree3Id])) {
                    $owners[$tree4Id] = $tree3['owners'][$tree3Id];
                }
            }

            return $this->aggregateBalances(2, $owners);
        }

        return [];
    }

    private function balancesForMixedItems(Collection $entries): array
    {
        $balances = [];

        foreach ($entries->groupBy('level') as $level => $group) {
            $items = $group->pluck('item');
            $balances += $this->balancesForItems((int) $level, $items);
        }

        return $balances;
    }

    private function aggregateBalances(int $level, array $owners): array
    {
        if ($owners === []) {
            return [];
        }

        $sums = Restriction::query()
            ->whereIn('tree4_id', array_keys($owners))
            ->selectRaw('tree4_id as group_id, SUM(madin) - SUM(dain) as balance')
            ->groupBy('tree4_id')
            ->get();

        $result = [];

        foreach ($sums as $row) {
            $ownerId = $owners[(int) $row->group_id] ?? null;

            if ($ownerId !== null) {
                $key = $level . ':' . (int) $ownerId;
                $result[$key] = ($result[$key] ?? 0) + (float) $row->balance;
            }
        }

        return $result;
    }

    private function tree4OwnersForTree3Items(Collection $tree3Items): array
    {
        if ($tree3Items->isEmpty()) {
            return [];
        }

        $query = Tree4::query();
        $this->applyParentScope($query, 4, $this->parentsPayload(3, $tree3Items));
        $rows = $query->get();
        $byCode = $tree3Items->keyBy(fn ($item) => (int) $item->tree3_code);
        $byId = $tree3Items->keyBy('id');
        $owners = [];

        foreach ($rows as $row) {
            $derived = $this->parentCodeForLevel(4, (int) $row->tree4_code);
            $parent = $byCode->get($derived) ?: $byId->get((int) $row->tree3_id);

            if ($parent) {
                $owners[(int) $row->id] = (int) $parent->id;
            }
        }

        return $owners;
    }

    private function tree3ItemsForTree2Items(Collection $tree2Items): array
    {
        if ($tree2Items->isEmpty()) {
            return ['items' => collect(), 'owners' => []];
        }

        $query = Tree3::query();
        $this->applyParentScope($query, 3, $this->parentsPayload(2, $tree2Items));
        $rows = $query->get();
        $byCode = $tree2Items->keyBy(fn ($item) => (int) $item->tree2_code);
        $byId = $tree2Items->keyBy('id');
        $owners = [];

        foreach ($rows as $row) {
            $derived = $this->parentCodeForLevel(3, (int) $row->tree3_code);
            $parent = $byCode->get($derived) ?: $byId->get((int) $row->tree2_id);

            if ($parent) {
                $owners[(int) $row->id] = (int) $parent->id;
            }
        }

        return ['items' => $rows, 'owners' => $owners];
    }

    private function childScope(int $childLevel, $parent)
    {
        $query = $this->modelClass($childLevel)::query();

        return $this->applyParentScope($query, $childLevel, [[
            'id' => (int) $parent->id,
            'code' => (int) $parent->{$this->codeColumn($childLevel - 1)},
        ]]);
    }

    private function applyParentScope($query, int $childLevel, array $parents)
    {
        if ($parents === []) {
            return $query->whereRaw('1 = 0');
        }

        $childTable = config("chart_of_accounts.levels.$childLevel.table");
        $childCode = $childTable . '.' . $this->codeColumn($childLevel);
        $childParentId = $childTable . '.' . $this->parentIdColumn($childLevel);
        $parentTable = config('chart_of_accounts.levels.' . ($childLevel - 1) . '.table');
        $parentCode = $parentTable . '.' . $this->codeColumn($childLevel - 1);
        $divisor = (int) config("chart_of_accounts.multipliers.$childLevel");
        $codes = array_values(array_unique(array_map(fn ($parent) => (int) $parent['code'], $parents)));
        $ids = array_values(array_unique(array_map(fn ($parent) => (int) $parent['id'], $parents)));
        $placeholders = implode(', ', array_fill(0, count($codes), '?'));

        return $query->where(function ($filter) use ($childCode, $childParentId, $parentCode, $parentTable, $divisor, $codes, $ids, $placeholders) {
            $filter->whereRaw("FLOOR($childCode / $divisor) IN ($placeholders)", $codes);

            $filter->orWhere(function ($fallback) use ($childCode, $childParentId, $parentCode, $parentTable, $divisor, $ids) {
                $fallback->whereIn($childParentId, $ids)
                    ->whereNotExists(function ($sub) use ($childCode, $parentCode, $parentTable, $divisor) {
                        $sub->selectRaw('1')
                            ->from($parentTable)
                            ->whereColumn($parentCode, DB::raw("FLOOR($childCode / $divisor)"));
                    });
            });
        });
    }

    private function childCountsForItems(int $level, Collection $items): array
    {
        if ($level >= 4 || $items->isEmpty()) {
            return [];
        }

        $childLevel = $level + 1;
        $parents = $this->parentsPayload($level, $items);
        $query = $this->modelClass($childLevel)::query();
        $this->applyParentScope($query, $childLevel, $parents);
        $rows = $query->get();
        $byCode = collect($parents)->keyBy('code');
        $byId = collect($parents)->keyBy('id');
        $counts = [];

        foreach ($rows as $row) {
            $derived = $this->parentCodeForLevel($childLevel, (int) $row->{$this->codeColumn($childLevel)});
            $parent = $byCode->get($derived) ?: $byId->get((int) $row->{$this->parentIdColumn($childLevel)});

            if ($parent) {
                $counts[$parent['id']] = ($counts[$parent['id']] ?? 0) + 1;
            }
        }

        return $counts;
    }

    private function parentsPayload(int $level, Collection $items): array
    {
        return $items->map(fn ($item) => [
            'id' => (int) $item->id,
            'code' => (int) $item->{$this->codeColumn($level)},
        ])->values()->all();
    }

    private function parentCodeForLevel(int $level, int $code): int
    {
        return intdiv($code, (int) config("chart_of_accounts.multipliers.$level"));
    }

    private function rootCodeForLevel(int $level, int $code): int
    {
        $code = (int) $code;

        for ($current = $level; $current > 1; $current--) {
            $code = $this->parentCodeForLevel($current, $code);
        }

        return $code;
    }

    private function parentIdColumn(int $childLevel): ?string
    {
        return match ($childLevel) {
            2 => 'tree1_id',
            3 => 'tree2_id',
            4 => 'tree3_id',
            default => null,
        };
    }

    private function parentModelForRow(int $level, $row)
    {
        if ($level <= 1) {
            return null;
        }

        $parentLevel = $level - 1;
        $parentCode = $this->parentCodeForLevel($level, (int) $row->{$this->codeColumn($level)});
        $parent = $this->modelClass($parentLevel)::query()
            ->where($this->codeColumn($parentLevel), $parentCode)
            ->first();

        if ($parent) {
            return $parent;
        }

        $parentId = (int) $row->{$this->parentIdColumn($level)};

        return $parentId > 0 ? $this->modelClass($parentLevel)::find($parentId) : null;
    }

    private function countChildrenOfNode(int $level, $node): int
    {
        if ($level >= 4) {
            return 0;
        }

        $childLevel = $level + 1;
        $query = $this->modelClass($childLevel)::query();
        $this->applyParentScope($query, $childLevel, [[
            'id' => (int) $node->id,
            'code' => (int) $node->{$this->codeColumn($level)},
        ]]);

        return $query->count();
    }

    private function orphanRowsForRoot(Tree1 $root): Collection
    {
        $rootCode = (int) $root->tree1_code;
        $rows = collect();

        $tree3 = Tree3::query()
            ->whereRaw('FLOOR(tree3s.tree3_code / 1000) = ?', [$rootCode])
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('tree2s')
                    ->whereColumn('tree2s.tree2_code', DB::raw('FLOOR(tree3s.tree3_code / 100)'));
            })
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('tree2s as parent_tree2')
                    ->whereColumn('parent_tree2.id', 'tree3s.tree2_id');
            })
            ->get();

        foreach ($tree3 as $item) {
            $rows->push(['level' => 3, 'item' => $item]);
        }

        $tree4 = Tree4::query()
            ->whereRaw('FLOOR(FLOOR(FLOOR(tree4s.tree4_code / 100000) / 100) / 10) = ?', [$rootCode])
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('tree3s')
                    ->whereColumn('tree3s.tree3_code', DB::raw('FLOOR(tree4s.tree4_code / 100000)'));
            })
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('tree3s as parent_tree3')
                    ->whereColumn('parent_tree3.id', 'tree4s.tree3_id');
            })
            ->get();

        foreach ($tree4 as $item) {
            $rows->push(['level' => 4, 'item' => $item]);
        }

        return $rows->sort(function ($left, $right) {
            $leftKey = ((int) $left['level']) * 10000000000 + (int) $left['item']->{$this->codeColumn($left['level'])};
            $rightKey = ((int) $right['level']) * 10000000000 + (int) $right['item']->{$this->codeColumn($right['level'])};

            return $leftKey <=> $rightKey;
        })->values();
    }

    private function unclassifiedPayload(Tree1 $root, int $offset, string $q): array
    {
        $orphans = $this->orphanRowsForRoot($root);

        if ($q !== '') {
            $orphans = $orphans->filter(function ($entry) use ($q) {
                $code = (string) $entry['item']->{$this->codeColumn($entry['level'])};
                $name = (string) $entry['item']->{$this->nameColumn($entry['level'])};

                return str_contains($name, $q) || str_contains($code, $q);
            })->values();
        }

        $pageSize = (int) config('chart_of_accounts.page_size');
        $total = $orphans->count();
        $page = $orphans->slice($offset, $pageSize)->values();
        $balances = $this->balancesForMixedItems($page);
        $permissions = $this->permissions();
        $contact = ['show' => false, 'phones' => [], 'addresses' => []];
        $tree4Ids = $page
            ->where('level', 4)
            ->pluck('item.id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
        $restrictedIds = [];
        $customerIds = [];

        if ($tree4Ids !== []) {
            $restrictedIds = Restriction::query()
                ->whereIn('tree4_id', $tree4Ids)
                ->distinct()
                ->pluck('tree4_id')
                ->mapWithKeys(fn ($value) => [(int) $value => true])
                ->all();

            $customerIds = Customer::query()
                ->whereIn('tree4_id', $tree4Ids)
                ->whereNotNull('tree4_id')
                ->distinct()
                ->pluck('tree4_id')
                ->mapWithKeys(fn ($value) => [(int) $value => true])
                ->all();
        }

        $rows = [];

        foreach ($page as $entry) {
            $level = (int) $entry['level'];
            $item = $entry['item'];
            $rows[] = $this->rowPayload(
                $level,
                $item,
                $balances,
                $contact,
                $restrictedIds,
                $customerIds,
                $permissions,
                $this->countChildrenOfNode($level, $item)
            );
        }

        $pageBalance = 0.0;

        foreach ($rows as $row) {
            $pageBalance += (float) $row['balance'];
        }

        return [
            'account' => [
                'level' => 2,
                'id' => -(int) $root->id,
                'code' => null,
                'name' => 'حسابات غير مصنفة',
                'locked' => false,
                'can_add' => false,
            ],
            'breadcrumb' => [
                $this->breadcrumbItem(1, $root),
                [
                    'level' => 2,
                    'id' => -(int) $root->id,
                    'code' => null,
                    'name' => 'حسابات غير مصنفة',
                ],
            ],
            'child_level' => 3,
            'rows' => $rows,
            'show_contact' => false,
            'total' => $total,
            'page_count' => count($rows),
            'page_balance' => round($pageBalance, 2),
            'offset' => $offset,
            'next_offset' => $offset + count($rows),
            'has_more' => $offset + count($rows) < $total,
        ];
    }

    private function contactMaps(int $parentLevel, $parentNode, Collection $items): array
    {
        $result = ['show' => false, 'phones' => [], 'addresses' => []];

        if ($parentLevel !== 3 || $items->isEmpty()) {
            return $result;
        }

        $groups = config('chart_of_accounts.contact_groups', []);
        $code = (int) $parentNode->tree3_code;

        if (!isset($groups[$code])) {
            return $result;
        }

        $result['show'] = true;
        $type = $groups[$code];

        if ($type === 'customers') {
            $records = Customer::whereIn('tree4_id', $items->pluck('id')->all())
                ->get()
                ->keyBy('tree4_id');
        } elseif ($type === 'suppliers') {
            $records = Supplier::whereIn('name', $items->pluck('tree4_name')->all())
                ->get()
                ->keyBy('name');
        } elseif ($type === 'representatives') {
            $records = Representative::whereIn('name', $items->pluck('tree4_name')->all())
                ->get()
                ->keyBy('name');
        } else {
            return $result;
        }

        foreach ($items as $item) {
            $key = $type === 'customers' ? $item->id : $item->tree4_name;
            $record = $records->get($key);

            $result['phones'][$item->id] = $record->phone ?? null;
            $result['addresses'][$item->id] = $record->address ?? null;
        }

        return $result;
    }

    private function breadcrumb(int $level, $node): array
    {
        if ($level === 1) {
            return [$this->breadcrumbItem(1, $node)];
        }

        if ($level === 2) {
            $items = [];
            $root = $this->parentModelForRow(2, $node);

            if ($root) {
                $items[] = $this->breadcrumbItem(1, $root);
            }

            $items[] = $this->breadcrumbItem(2, $node);

            return $items;
        }

        $items = [];
        $tree2 = $this->parentModelForRow(3, $node);

        if ($tree2) {
            $root = $this->parentModelForRow(2, $tree2);

            if ($root) {
                $items[] = $this->breadcrumbItem(1, $root);
            }

            $items[] = $this->breadcrumbItem(2, $tree2);
        } else {
            $rootCode = $this->rootCodeForLevel(3, (int) $node->tree3_code);
            $root = Tree1::query()->where('tree1_code', $rootCode)->first();

            if ($root) {
                $items[] = $this->breadcrumbItem(1, $root);
                $items[] = [
                    'level' => 2,
                    'id' => -(int) $root->id,
                    'code' => null,
                    'name' => 'حسابات غير مصنفة',
                ];
            }
        }

        $items[] = $this->breadcrumbItem(3, $node);

        return $items;
    }

    private function breadcrumbItem(int $level, $node): array
    {
        return [
            'level' => $level,
            'id' => (int) $node->id,
            'code' => (int) $node->{$this->codeColumn($level)},
            'name' => $node->{$this->nameColumn($level)},
        ];
    }

    private function isSystemAccount(int $level, int $code, ?int $parentTree3Code): bool
    {
        if ($level === 1 && $code <= 5) {
            return true;
        }

        return $this->lockedMessageForValues($level, $code, $parentTree3Code) !== null;
    }

    private function permissions(): array
    {
        $user = Auth::user();

        return [
            'add' => $user ? $user->can('اضافة نشاط') : false,
            'edit' => $user ? $user->can('تعديل نشاط') : false,
            'delete' => $user ? $user->can('حذف نشاط') : false,
        ];
    }

    private function parentData(int $level, int $parentId, bool $lock = true): array
    {
        $parentModel = $this->modelClass($level - 1);
        $query = $parentModel::whereKey($parentId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $parent = $query->first();

        if (!$parent) {
            throw new RuntimeException(config('chart_of_accounts.messages.parent_not_found'));
        }

        return match ($level) {
            2 => [
                'code' => (int) $parent->tree1_code,
                'locked' => false,
                'fields' => [
                    'tree1_id' => $parent->id,
                    'tree1_code' => $parent->tree1_code,
                ],
            ],
            3 => [
                'code' => (int) $parent->tree2_code,
                'locked' => false,
                'fields' => [
                    'tree2_id' => $parent->id,
                    'tree2_code' => $parent->tree2_code,
                ],
            ],
            4 => [
                'code' => (int) $parent->tree3_code,
                'locked' => in_array((int) $parent->tree3_code, config('chart_of_accounts.locked_groups'), true),
                'fields' => [
                    'tree3_id' => $parent->id,
                    'tree3_code' => $parent->tree3_code,
                ],
            ],
        };
    }

    private function generateNextCode(int $level, int $parentId, int $parentCode, bool $lock = true): int
    {
        $model = $this->modelClass($level);
        $codeColumn = $this->codeColumn($level);
        $query = $model::query();
        $this->applyParentScope($query, $level, [[
            'id' => $parentId,
            'code' => $parentCode,
        ]]);

        if ($lock) {
            $query->lockForUpdate();
        }

        $max = $query->pluck($codeColumn)->max();

        $multiplier = (int) config("chart_of_accounts.multipliers.$level");
        $limit = (int) config("chart_of_accounts.sibling_limits.$level");
        $next = $max ? ((int) $max + 1) : ($parentCode * $multiplier) + 1;

        if ($next > ($parentCode * $multiplier) + $limit) {
            throw new RuntimeException(config('chart_of_accounts.messages.full'));
        }

        return $next;
    }

    private function nextRootCode(bool $lock = true): int
    {
        $query = Tree1::query();

        if ($lock) {
            $query->lockForUpdate();
        }

        $max = $query->pluck('tree1_code')->max();
        $next = $max ? ((int) $max + 1) : 1;

        if ($next > (int) config('chart_of_accounts.root_limit')) {
            throw new RuntimeException(config('chart_of_accounts.messages.root_limit'));
        }

        return $next;
    }

    private function deleteReason(
        int $level,
        ?string $lockedMessage,
        bool $hasChildren,
        bool $hasRestrictions,
        bool $customerLinked,
        ?int $code = null
    ): ?string {
        $messages = config('chart_of_accounts.messages');

        if ($level === 1 && $code !== null && $code <= 5) {
            return $messages['root_delete_protected'];
        }

        if ($lockedMessage !== null) {
            return $lockedMessage;
        }

        if ($hasChildren) {
            return $messages['has_children'];
        }

        if ($hasRestrictions) {
            return $messages['has_restrictions'];
        }

        if ($customerLinked) {
            return $messages['customer_linked'];
        }

        return null;
    }

    private function childrenCount(int $level, int $id): int
    {
        $node = $this->modelClass($level)::find($id);

        return $node ? $this->countChildrenOfNode($level, $node) : 0;
    }

    private function lockedMessageForNode(int $level, $node): ?string
    {
        return $this->lockedMessageForValues(
            $level,
            (int) $node->{$this->codeColumn($level)},
            $level === 4 ? (int) $node->tree3_code : null
        );
    }

    private function lockedMessageForValues(int $level, int $code, ?int $parentTree3Code): ?string
    {
        $config = config('chart_of_accounts');

        if ($level === 3 && in_array($code, $config['locked_groups'], true)) {
            return $config['messages']['locked_group'];
        }

        if ($level === 4) {
            if (in_array((int) $parentTree3Code, $config['locked_groups'], true)) {
                return $config['messages']['locked_group'];
            }

            if (in_array($code, $config['locked_accounts'], true)) {
                return $config['messages']['locked_account'];
            }
        }

        return null;
    }

    private function nameMessages(): array
    {
        return [
            'name.required' => config('chart_of_accounts.messages.name_required'),
            'name.max' => config('chart_of_accounts.messages.name_max'),
            'name.unique' => config('chart_of_accounts.messages.name_unique'),
            'parent_id.required' => config('chart_of_accounts.messages.parent_not_found'),
        ];
    }

    private function jsonError(string $message, int $status = 422): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }

    private function modelClass(int $level): string
    {
        return match ($level) {
            1 => Tree1::class,
            2 => Tree2::class,
            3 => Tree3::class,
            4 => Tree4::class,
            default => throw new RuntimeException(config('chart_of_accounts.messages.invalid_level')),
        };
    }

    private function nameColumn(int $level): string
    {
        return config("chart_of_accounts.levels.$level.name_column");
    }

    private function codeColumn(int $level): string
    {
        return config("chart_of_accounts.levels.$level.code_column");
    }
}

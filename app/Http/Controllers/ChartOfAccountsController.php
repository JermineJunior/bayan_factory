<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Restriction;
use App\Models\Tree1;
use App\Models\Tree2;
use App\Models\Tree3;
use App\Models\Tree4;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ChartOfAccountsController extends Controller
{
    public function index(): View
    {
        $roots = Tree1::withCount('tree2')->orderBy('tree1_code')->get();
        $nodes = $this->formatNodes(1, $roots);

        return view('chart.index', [
            'nodes' => $nodes,
            'levels' => config('chart_of_accounts.levels'),
        ]);
    }

    public function children(Request $request): View
    {
        $level = (int) $request->query('level');
        $parentId = (int) $request->query('parent');
        $offset = max(0, (int) $request->query('offset', 0));

        if (!in_array($level, [1, 2, 3], true)) {
            abort(404);
        }

        if (!$this->modelClass($level)::find($parentId)) {
            abort(404);
        }

        $childLevel = $level + 1;
        $pageSize = (int) config('chart_of_accounts.page_size');
        $query = $this->childrenQuery($childLevel, $parentId);
        $items = $query
            ->orderBy($this->codeColumn($childLevel))
            ->offset($offset)
            ->limit($pageSize + 1)
            ->get();

        $hasMore = $items->count() > $pageSize;
        $items = $items->take($pageSize);
        $nodes = $this->formatNodes($childLevel, $items);

        return view('chart.partials.children', [
            'nodes' => $nodes,
            'hasMore' => $hasMore,
            'level' => $level,
            'parentId' => $parentId,
            'offset' => $offset,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $limit = (int) config('chart_of_accounts.search_limit');

        if ($q === '') {
            return response()->json(['data' => []]);
        }

        $like = '%' . $q . '%';
        $results = collect();

        Tree1::query()
            ->where(function ($query) use ($like) {
                $query->where('tree1_name', 'like', $like)
                    ->orWhere('tree1_code', 'like', $like);
            })
            ->orderBy('tree1_code')
            ->limit($limit)
            ->get()
            ->each(function (Tree1 $item) use ($results) {
                $results->push($this->searchResult(1, $item->id, $item->tree1_code, $item->tree1_name, []));
            });

        Tree2::with('tree1')
            ->where(function ($query) use ($like) {
                $query->where('tree2_name', 'like', $like)
                    ->orWhere('tree2_code', 'like', $like);
            })
            ->orderBy('tree2_code')
            ->limit($limit)
            ->get()
            ->each(function (Tree2 $item) use ($results) {
                $ancestors = $item->tree1
                    ? [['level' => 1, 'id' => (int) $item->tree1_id]]
                    : [];

                $results->push($this->searchResult(2, $item->id, $item->tree2_code, $item->tree2_name, $ancestors));
            });

        Tree3::with('tree2')
            ->where(function ($query) use ($like) {
                $query->where('tree3_name', 'like', $like)
                    ->orWhere('tree3_code', 'like', $like);
            })
            ->orderBy('tree3_code')
            ->limit($limit)
            ->get()
            ->each(function (Tree3 $item) use ($results) {
                $ancestors = [];

                if ($item->tree2) {
                    $ancestors[] = ['level' => 1, 'id' => (int) $item->tree2->tree1_id];
                    $ancestors[] = ['level' => 2, 'id' => (int) $item->tree2_id];
                }

                $results->push($this->searchResult(3, $item->id, $item->tree3_code, $item->tree3_name, $ancestors));
            });

        Tree4::with('tree3.tree2')
            ->where(function ($query) use ($like) {
                $query->where('tree4_name', 'like', $like)
                    ->orWhere('tree4_code', 'like', $like);
            })
            ->orderBy('tree4_code')
            ->limit($limit)
            ->get()
            ->each(function (Tree4 $item) use ($results) {
                $ancestors = [];

                if ($item->tree3) {
                    if ($item->tree3->tree2) {
                        $ancestors[] = ['level' => 1, 'id' => (int) $item->tree3->tree2->tree1_id];
                        $ancestors[] = ['level' => 2, 'id' => (int) $item->tree3->tree2_id];
                    }

                    $ancestors[] = ['level' => 3, 'id' => (int) $item->tree3_id];
                }

                $results->push($this->searchResult(4, $item->id, $item->tree4_code, $item->tree4_name, $ancestors));
            });

        return response()->json([
            'data' => $results->sortBy('code')->values()->take($limit)->all(),
        ]);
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

        try {
            $node = DB::transaction(function () use ($level, $parentId, $name) {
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

                $code = $this->nextCode($level, $parentId, $parent['code']);

                if ($level === 4) {
                    return Tree4::create([
                        'tree4_name' => $name,
                        'tree4_code' => $code,
                        'tree3_id' => $parent['fields']['tree3_id'],
                        'tree3_code' => $parent['fields']['tree3_code'],
                        'status' => 1,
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
        $node->update([$this->nameColumn($level) => $name]);

        return response()->json([
            'success' => true,
            'message' => config('chart_of_accounts.messages.updated'),
            'id' => (int) $node->id,
            'level' => $level,
            'code' => (int) $node->{$this->codeColumn($level)},
            'name' => $name,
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

    private function formatNodes(int $level, Collection $items): array
    {
        $config = config('chart_of_accounts');
        $levelConfig = $config['levels'][$level];
        $restricted = collect();
        $customerLinked = collect();

        if ($level === 4 && $items->isNotEmpty()) {
            $ids = $items->pluck('id')->all();

            $restricted = Restriction::whereIn('tree4_id', $ids)
                ->distinct()
                ->pluck('tree4_id')
                ->mapWithKeys(fn ($id) => [(int) $id => true]);

            $customerLinked = Customer::whereIn('tree4_id', $ids)
                ->whereNotNull('tree4_id')
                ->distinct()
                ->pluck('tree4_id')
                ->mapWithKeys(fn ($id) => [(int) $id => true]);
        }

        return $items->map(function ($item) use ($level, $levelConfig, $config, $restricted, $customerLinked) {
            $code = (int) $item->{$levelConfig['code_column']};
            $childrenCount = match ($level) {
                1 => (int) ($item->tree2_count ?? 0),
                2 => (int) ($item->tree3_count ?? 0),
                3 => (int) ($item->tree4_count ?? 0),
                default => 0,
            };
            $parentId = match ($level) {
                1 => null,
                2 => (int) $item->tree1_id,
                3 => (int) $item->tree2_id,
                4 => (int) $item->tree3_id,
            };
            $parentCode = match ($level) {
                1 => null,
                2 => (int) $item->tree1_code,
                3 => (int) $item->tree2_code,
                4 => (int) $item->tree3_code,
            };
            $lockedMessage = $this->lockedMessageForValues(
                $level,
                $code,
                $level === 4 ? (int) $item->tree3_code : null
            );
            $hasRestrictions = $restricted->has((int) $item->id);
            $hasCustomer = $customerLinked->has((int) $item->id);
            $deleteReason = $this->deleteReason(
                $level,
                $lockedMessage,
                $childrenCount > 0,
                $hasRestrictions,
                $hasCustomer,
                $code
            );

            return [
                'level' => $level,
                'level_label' => $levelConfig['label'],
                'badge' => $levelConfig['badge'],
                'id' => (int) $item->id,
                'code' => $code,
                'name' => $item->{$levelConfig['name_column']},
                'parent_id' => $parentId,
                'parent_code' => $parentCode,
                'children_count' => $childrenCount,
                'has_children' => $childrenCount > 0,
                'active' => $level === 4 ? (int) $item->status : 1,
                'locked' => $lockedMessage !== null,
                'note' => $lockedMessage === null
                    ? null
                    : ($lockedMessage === $config['messages']['locked_account']
                        ? $config['locked_account_note']
                        : $config['locked_group_note']),
                'can_add' => $level < 4 && $lockedMessage === null,
                'can_edit' => $lockedMessage === null,
                'can_delete' => $deleteReason === null,
                'delete_reason' => $deleteReason,
                'can_toggle' => $level === 4 && $lockedMessage === null,
            ];
        })->all();
    }

    private function childrenQuery(int $childLevel, int $parentId)
    {
        return match ($childLevel) {
            2 => Tree2::where('tree1_id', $parentId)->withCount('tree3'),
            3 => Tree3::where('tree2_id', $parentId)->withCount('tree4'),
            4 => Tree4::where('tree3_id', $parentId),
        };
    }

    private function parentData(int $level, int $parentId): array
    {
        $parentModel = $this->modelClass($level - 1);
        $parent = $parentModel::whereKey($parentId)->lockForUpdate()->first();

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

    private function nextCode(int $level, int $parentId, int $parentCode): int
    {
        $model = $this->modelClass($level);
        $parentField = match ($level) {
            2 => 'tree1_id',
            3 => 'tree2_id',
            4 => 'tree3_id',
        };
        $codeColumn = $this->codeColumn($level);
        $max = $model::where($parentField, $parentId)
            ->lockForUpdate()
            ->pluck($codeColumn)
            ->max();

        $multiplier = (int) config("chart_of_accounts.multipliers.$level");
        $limit = (int) config("chart_of_accounts.sibling_limits.$level");
        $next = $max ? ((int) $max + 1) : ($parentCode * $multiplier) + 1;

        if ($next > ($parentCode * $multiplier) + $limit) {
            throw new RuntimeException(config('chart_of_accounts.messages.full'));
        }

        return $next;
    }

    private function nextRootCode(): int
    {
        $max = Tree1::lockForUpdate()->pluck('tree1_code')->max();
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
        return match ($level) {
            1 => Tree2::where('tree1_id', $id)->count(),
            2 => Tree3::where('tree2_id', $id)->count(),
            3 => Tree4::where('tree3_id', $id)->count(),
            default => 0,
        };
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

    private function searchResult(int $level, int $id, int $code, string $name, array $ancestors): array
    {
        return [
            'level' => $level,
            'id' => (int) $id,
            'code' => (int) $code,
            'name' => $name,
            'ancestors' => $ancestors,
        ];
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

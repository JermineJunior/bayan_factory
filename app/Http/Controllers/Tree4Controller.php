<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class Tree4Controller extends Controller
{
    public function select2(Request $request): JsonResponse
    {
        $search = $request->get('q');
        $exclude = $request->input('exclude', []);
        $formattedResults = collect();

        if ($search != null) {
            $query = Tree4::query();

            $query->where('status', '=', '1');

            if (!empty($search)) {
                $query->where('tree4_name', 'like', '%' . $search . '%');
            }

            if (!empty($exclude)) {
                $query->whereNotIn('id', $exclude);
            }

            $tree4 = $query->get();

            $formattedResults = $tree4->map(function ($item) {
                return [
                    'id' => $item->id,
                    'text' => $item->tree4_name,
                ];
            });
        }

        return response()->json($formattedResults);
    }

    public function filter(Request $request)
    {
        if ($request->type == 'all') {
            $trees = Tree4::whereStatus(1)->get();
        } elseif ($request->type == 'customers') {
            $trees = Tree4::whereStatus(1)->where('tree3_code', 1205)->get();
        } elseif ($request->type == 'suppliers') {
            $trees = Tree4::whereStatus(1)->where('tree3_code', 2301)->get();
        } elseif ($request->type == 'cash') {
            $trees = Tree4::whereStatus(1)->where('tree3_code', 1202)->get();
        } elseif ($request->type == 'others') {
            $trees = Tree4::whereStatus(1)
                ->whereNotIn('tree3_code', [1205, 2301, 1202])
                ->get();
        } else {
            $trees = collect();
        }

        return response()->json($trees);
    }
}

<?php

namespace Core\Financials\Controllers;

use Core\Financials\Services\AccountingAccountFilter;
use Core\Financials\Services\AccountingCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class AccountingController
{
    public function __invoke(Request $request, ?string $resource = null): JsonResponse
    {
        $catalog = AccountingCatalog::columns();

        if ($resource === null) {
            return response()->json([
                'timezone' => config('app.timezone'),
                'resources' => array_map(fn ($fields) => array_map(
                    fn ($field) => $field === 'transaction_id' ? 'payment_ref' : $field, $fields
                ), $catalog),
            ]);
        }
        if (! isset($catalog[$resource])) {
            return response()->json(['error' => 'unknown_resource'], 404);
        }

        $rules = [
            'after_id' => 'sometimes|integer|min:0|max:9223372036854775807',
            'limit' => 'sometimes|integer|between:1,500',
            'since' => 'sometimes|integer|min:0|max:'.time(),
        ];
        $validator = Validator::make($request->query(), $rules);
        if (array_diff_key($request->query(), $rules) || $validator->fails()) {
            return response()->json(['error' => 'invalid_query', 'fields' => $validator->errors()], 422);
        }

        $limit = $request->integer('limit', 100);
        $fields = $catalog[$resource];
        $table = str_replace('-', '_', $resource);
        // Use the FIRST page's checkpoint for the next run. Replay recent writes on purpose.
        $checkpoint = time() - 120;
        $query = DB::table($table)->select($fields)->where('id', '>', $request->integer('after_id'));
        AccountingAccountFilter::apply($query, $table, $fields);
        if ($request->query('since') !== null) {
            $since = date('Y-m-d H:i:s', $request->integer('since'));
            $query->where(function ($changes) use ($since, $fields) {
                $changes->where('updated_at', '>=', $since)->orWhere('created_at', '>=', $since);
                if (in_array('deleted_at', $fields, true)) {
                    $changes->orWhere('deleted_at', '>=', $since);
                }
            });
        }

        $rows = $query->orderBy('id')->limit($limit + 1)->get();
        $more = $rows->count() > $limit;
        if ($more) {
            $rows->pop();
        }
        $data = $rows->map(function ($row) {
            $record = [];
            foreach ($row as $key => $value) {
                if ($key === 'transaction_id') {
                    // Raw checkout identifiers can also be used in payment URLs.
                    $record['payment_ref'] = $value === null || $value === ''
                        ? null : hash_hmac('sha256', 'accounting:'.$value, config('app.key'));
                } else {
                    $record[$key] = $value === null ? null : (string) $value;
                }
            }

            return $record;
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'next_after_id' => $more ? (string) $rows->last()->id : null,
                'checkpoint' => $checkpoint,
                'timezone' => config('app.timezone'),
            ],
        ]);
    }
}

<?php

namespace Core\Users\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserAcquisitionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'acq_source' => ['required', 'string', 'max:255'],
            'acq_campaign' => ['nullable', 'string', 'max:255'],
            'acq_platform' => ['required', 'in:ios,android'],
            'acq_raw' => ['nullable', 'array'],
        ]);

        $user = $request->user();

        $captured = DB::transaction(function () use ($data, $user): bool {
            $lockedUser = DB::table('users')->where('id', $user->id)->lockForUpdate()->first();

            if (!$lockedUser) {
                return false;
            }

            $hasLegacyAcquisitionColumns = Schema::hasColumn('users', 'acq_source');

            if (!Schema::hasTable('user_acquisitions')) {
                if (!$hasLegacyAcquisitionColumns) {
                    return false;
                }

                if (filled($lockedUser->acq_source)) {
                    return false;
                }

                DB::table('users')->where('id', $user->id)->update([
                    'acq_source' => $data['acq_source'],
                    'acq_campaign' => $data['acq_campaign'] ?? null,
                    'acq_platform' => $data['acq_platform'],
                    'acq_raw' => isset($data['acq_raw']) ? json_encode($data['acq_raw'], JSON_THROW_ON_ERROR) : null,
                    'acq_at' => now(),
                ]);

                return true;
            }

            $acquisition = DB::table('user_acquisitions')
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($acquisition && filled($acquisition->acq_source)) {
                return false;
            }

            if ($hasLegacyAcquisitionColumns && filled($lockedUser->acq_source)) {
                $legacyValues = [
                    'acq_source' => $lockedUser->acq_source,
                    'acq_campaign' => $lockedUser->acq_campaign,
                    'acq_platform' => $lockedUser->acq_platform,
                    'acq_raw' => $lockedUser->acq_raw,
                    'acq_at' => $lockedUser->acq_at,
                ];

                if ($acquisition) {
                    foreach ($legacyValues as $field => $value) {
                        if ($acquisition->{$field} === null && $value !== null) {
                            $legacyValues[$field] = $value;
                        } else {
                            $legacyValues[$field] = $acquisition->{$field};
                        }
                    }

                    DB::table('user_acquisitions')->where('id', $acquisition->id)->update($legacyValues);
                } else {
                    DB::table('user_acquisitions')->insert(['user_id' => $user->id] + $legacyValues);
                }

                return false;
            }

            $values = [
                'acq_source' => $data['acq_source'],
                'acq_campaign' => $data['acq_campaign'] ?? null,
                'acq_platform' => $data['acq_platform'],
                'acq_raw' => isset($data['acq_raw']) ? json_encode($data['acq_raw'], JSON_THROW_ON_ERROR) : null,
                'acq_at' => now(),
            ];

            if ($acquisition) {
                DB::table('user_acquisitions')->where('id', $acquisition->id)->update($values);
            } else {
                DB::table('user_acquisitions')->insert(['user_id' => $user->id] + $values);
            }

            return true;
        });

        return response()->json([
            'status' => 'success',
            'captured' => $captured,
        ]);
    }
}

<?php

namespace Core\Users\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

            if (!$lockedUser || filled($lockedUser->acq_source)) {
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
        });

        return response()->json([
            'status' => 'success',
            'captured' => $captured,
        ]);
    }
}

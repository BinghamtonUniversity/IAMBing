<?php

namespace App\Http\Controllers;

use App\Models\IdentityCollision;
use Illuminate\Http\Request;

class IdentityCollisionController extends Controller
{
    public function get_all_collisions(Request $request)
    {
        return IdentityCollision::with([
            'attemptedIdentity:id,first_name,last_name,default_username',
            'conflictingIdentity:id,first_name,last_name,default_username',
        ])
            ->orderBy('last_occurred_at', 'desc')
            ->get()
            ->map(function ($collision) {
                $attemptedName = trim(
                    ($collision->attempted_first_name ?? '') . ' ' . ($collision->attempted_last_name ?? '')
                );

                if ($attemptedName === '' && $collision->attemptedIdentity) {
                    $attemptedName = trim(
                        ($collision->attemptedIdentity->first_name ?? '') . ' ' . ($collision->attemptedIdentity->last_name ?? '')
                    );
                }

                $conflictingName = 'Unknown Identity';
                if ($collision->conflictingIdentity) {
                    $conflictingName = trim(
                        ($collision->conflictingIdentity->first_name ?? '') . ' ' . ($collision->conflictingIdentity->last_name ?? '')
                    );
                    if ($collision->conflictingIdentity->default_username) {
                        $conflictingName .= ' (' . $collision->conflictingIdentity->default_username . ')';
                    }
                }

                return [
                    'id' => $collision->id,
                    'id_name' => $collision->id_name,
                    'id_value' => $collision->id_value,
                    'attempted_identity_id' => $collision->attempted_identity_id,
                    'attempted_exists' => !is_null($collision->attemptedIdentity),
                    'attempted_first_name' => $collision->attempted_first_name,
                    'attempted_last_name' => $collision->attempted_last_name,
                    'attempted_name' => $attemptedName !== '' ? $attemptedName : null,
                    'conflicting_identity_id' => $collision->conflicting_identity_id,
                    'conflicting_exists' => !is_null($collision->conflictingIdentity),
                    'conflicting_name' => $conflictingName,
                    'new_unique_ids' => $collision->new_unique_ids,
                    'existing_unique_ids' => $collision->existing_unique_ids,
                    'last_occurred_at' => optional($collision->last_occurred_at)->toDateTimeString(),
                ];
            });
    }

    public function delete_collision(Request $request, IdentityCollision $collision)
    {
        $collision->delete();
        return response()->json(['deleted' => true]);
    }
}
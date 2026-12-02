<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class IdentityCollision extends Model
{
    protected $table = 'identity_collisions';

    protected $fillable = [
        'id_name',
        'id_value',
        'attempted_identity_id',
        'attempted_first_name',
        'attempted_last_name',
        'conflicting_identity_id',
        'new_unique_ids',
        'existing_unique_ids',
        'last_occurred_at',
    ];

    protected $casts = [
        'new_unique_ids' => 'array',
        'existing_unique_ids' => 'array',
        'last_occurred_at' => 'datetime',
    ];

    public function attemptedIdentity()
    {
        return $this->belongsTo(Identity::class, 'attempted_identity_id');
    }

    public function conflictingIdentity()
    {
        return $this->belongsTo(Identity::class, 'conflicting_identity_id');
    }

    /**
     * Record or update the single collision entry for a given (id_name, id_value),
     * persisting outside any rolled-back transaction.
     */
    public static function recordCollision(
        string $idName,
        ?string $idValue,
        ?int $attemptedIdentityId,
        ?string $attemptedFirstName,
        ?string $attemptedLastName,
        int $conflictingIdentityId,
        array $newUniqueIds,
        array $existingUniqueIds,
    ): void {
        $now = now();

        $filteredNewUniqueIds = array_filter($newUniqueIds, fn ($value) => !is_null($value));
        $filteredExistingUniqueIds = array_filter($existingUniqueIds, fn ($value) => !is_null($value));

        $payload = [
            'id_name' => $idName,
            'id_value' => $idValue,
            'attempted_identity_id' => $attemptedIdentityId,
            'attempted_first_name' => $attemptedFirstName,
            'attempted_last_name' => $attemptedLastName,
            'conflicting_identity_id' => $conflictingIdentityId,
            'new_unique_ids' => json_encode($filteredNewUniqueIds),
            'existing_unique_ids' => json_encode($filteredExistingUniqueIds),
            'last_occurred_at' => $now,
            'updated_at' => $now,
        ];

        $existing = DB::table('identity_collisions')
            ->where('id_name', $idName)
            ->where(function ($q) use ($idValue) {
                if (is_null($idValue)) {
                    $q->whereNull('id_value');
                } else {
                    $q->where('id_value', $idValue);
                }
            })
            ->first();

        if ($existing) {
            DB::table('identity_collisions')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            $payload['created_at'] = $now;
            DB::table('identity_collisions')->insert($payload);
        }
    }
}
<?php

namespace Modules\Weapon\Services;

use App\Exceptions\NotFoundException;
use App\Models\User;
use Modules\User\Models\UserWeapon;
use Modules\Weapon\Models\Caliber;
use Modules\Weapon\Models\WeaponType;
use Modules\Weapon\Dto\SaveUserWeaponData;
use Illuminate\Database\Eloquent\Collection;

class WeaponService
{
    public function gertWeapons(): Collection
    {
        return WeaponType::query()->where('status', '!=', 'draft')->get();
    }
    public function gertCalibers(): Collection
    {
        return Caliber::query()->where('status', '!=', 'draft')->get();
    }

    public function getUserWeapons(int $userId): Collection
    {
        return UserWeapon::query()
            ->with(['type', 'caliber'])
            ->where('user_id', $userId)
            ->get();
    }

    public function storeUserWeapon($userId, SaveUserWeaponData $dto): array
    {
        $this->updateHunterBillet($userId, $dto);

        if ($dto->hasWeaponData()) {
            UserWeapon::create([
                'user_id' => $userId,
                'hunter_license_number' => $dto->hunter_license_number,
                'hunter_license_series' => $dto->hunter_license_series,
                'hunter_license_date' => $dto->hunter_license_date,
                'weapon_type_id' => $dto->weapon_type_id,
                'caliber_id' => $dto->caliber_id,
            ]);
        }

        return [
            'code' => 'save_success',
        ];
    }

    /**
     * @throws NotFoundException
     */
    public function updateUserWeapon(int $userId, int $weaponId, SaveUserWeaponData $dto): array
    {
        $this->updateHunterBillet($userId, $dto);

        if ($dto->hasWeaponData()) {
            $weapon = UserWeapon::where('id', $weaponId)
                ->where('user_id', $userId)
                ->first();

            if (!$weapon) {
                throw new NotFoundException(
                    errorCode: 'weapon_not_found',
                    domain: 'weapon'
                );
            }

            $weapon->update([
                'hunter_license_number' => $dto->hunter_license_number,
                'hunter_license_series' => $dto->hunter_license_series,
                'hunter_license_date' => $dto->hunter_license_date,
                'weapon_type_id' => $dto->weapon_type_id,
                'caliber_id' => $dto->caliber_id,
            ]);
        }

        return [
            'code' => 'update_success',
        ];
    }

    private function updateHunterBillet(int $userId, SaveUserWeaponData $dto): void
    {
        if (!$dto->hasBilletData()) {
            return;
        }

        $attributes = [
            'hunter_billet_number' => $dto->hunter_billet_number,
            'hunter_billet_issuing_authority' => $dto->hunter_billet_issuing_authority,
            'hunter_billet_issue_date' => $dto->hunter_billet_issue_date,
        ];

        if ($dto->hunter_billet_rf_subject !== null) {
            $attributes['hunter_billet_rf_subject'] = $dto->hunter_billet_rf_subject;
        }

        if ($dto->identity_document !== null) {
            $attributes['identity_document'] = $dto->identity_document;
        }

        if ($dto->birthday !== null) {
            $attributes['birthday'] = date('Y-m-d', strtotime($dto->birthday));
        }

        User::where('id', $userId)->update($attributes);
    }

    /**
     * @throws NotFoundException
     */
    public function deleteUserWeapon(int $userId, int $weaponId): array
    {
        $weapon = UserWeapon::where('id', $weaponId)
            ->where('user_id', $userId)
            ->first();

        if (!$weapon) {
            throw new NotFoundException(
                errorCode: 'weapon_not_found',
                domain: 'weapon'
            );
        }

        $weapon->delete();

        return [
            'code' => 'delete_success',
        ];
    }
}

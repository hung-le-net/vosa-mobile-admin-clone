<?php

namespace App\Repositories\User;

use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\IdIsNotProvidedException;
use App\Helpers\Common\MetaInfo;
use App\Models\User;
use App\Repositories\BaseRepository;
use App\Exceptions\DB\RecordIsNotFoundException as DBRecordIsNotFoundException;
use App\Models\UserCompany;
use App\Models\Vessel;
use Hash;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

use function Spatie\SslCertificate\length;

// use function Spatie\SslCertificate\starts_with;

class UserRepository extends BaseRepository implements IUserRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return User::class;
    }

    /**
     * Find user by his/her email
     * @param $email
     * @return User
     */
    public function findByEmail($email): User|null
    {
        $email = strtolower('' . $email);
        return User::query()->where('email', $email)->first();
    }

    /**
     * Find user by his/her username
     * @param $username
     * @return User
     */
    public function findByUsername($username): User|null
    {
        return User::query()->where('username', $username)->first();
    }

    /**
     * change password
     */
    public function changePassword(array $form, ?MetaInfo $meta = null, string $idColumnName = 'id'): User|null
    {
        if (!in_array('id', array_keys($form)))
            throw new IdIsNotProvidedException();

        $entity = $this->getSingleObject($form[$idColumnName], $idColumnName)->first();
        if (isset($entity)) {
            $isExcecuted = User::whereId($form[$idColumnName])->update([
                'password' => $form['password'],
                'plain_password' => $form['plain_password'],
            ]);
            if ($isExcecuted !== false) {
                return $entity;
            } else {
                throw new CannotSaveToDBException();
            }
        }
        throw new DBRecordIsNotFoundException();
    }

    /**
     * Amount users
     */
    public function getAllUsers(): Collection
    {
        return User::all();
    }

    public function createClientAccount($accountName, $transportScheduleId)
    {
        // find name of vessel
        $nameVessel = Vessel::where('identify_number', $accountName)->first()->name;
        $formatnameVessel = strtolower(str_replace(' ', '_', $nameVessel));
        if (strlen($formatnameVessel) > 90) {
            $formatnameVessel = substr($formatnameVessel, 0, 90);
        }
        $password = config('app.client_default_password');
        $user = User::updateOrCreate([
            'username' => $formatnameVessel . '_' . $transportScheduleId,
        ], [
            'username' => $formatnameVessel . '_' . $transportScheduleId,
            'email' => $accountName . '_' . $transportScheduleId . '@gmail.com',
            'password' => Hash::make(md5($password)),
            'transport_schedule_id' => $transportScheduleId,
            'fname' => $accountName,
            'lname' => $transportScheduleId,
            'plain_password' => $password,
        ]);
        $user->assignRole('client');

        return [
            'user' => $user,
            'raw_password' => $password
        ];
    }

    public function changeClientPassword($transportScheduleId)
    {
        $user = User::where('transport_schedule_id', $transportScheduleId)->first();
        if ($user) {
            $user->update([
                'enabled' => false,
            ]);
            $user->delete();
            return true;
        }
        return null;
    }

    public function updateRoleIdForUsersWithNullRoleId(int $roleId): void
    {
        $userRoleClients = User::whereHas('roles', function ($query) use ($roleId) {
            $query->where('id', '=', $roleId);
        })
            ->whereNull('role_id')
            ->pluck('id');

        if ($userRoleClients->count() > 0) {
            User::whereIn('id', $userRoleClients)->update(['role_id' => $roleId]);
        }
    }

    public function searchRoleUser($query, $roleId)
    {
        return $query->whereHas('hasRole', function ($q) use ($roleId) {
            return $q->where('role_id', $roleId);
        });
    }
}

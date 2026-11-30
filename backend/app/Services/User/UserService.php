<?php

namespace App\Services\User;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\MailHelper;
use App\Helpers\Utils\StringHelper;
use App\Jobs\ForgotPasswordJob;
use App\Models\User;
use App\Repositories\MailTemplate\IMailTemplateRepository;
use App\Repositories\TransportSchedule\ITransportScheduleRepository;
use App\Repositories\User\IUserRepository;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;
use Spatie\Permission\Models\Role;
use App\Models\Staff;


class UserService extends \App\Services\BaseService implements IUserService
{
    private ?IUserRepository $userRepos = null;
    private const DEFAULT_FOLDER_TO_UPLOAD_IMAGES = "images/users";

    public function __construct(
        IUserRepository $repos,
        private ITransportScheduleRepository $transportScheduleRepo,
        private IMailTemplateRepository $mailTemplateRepo
    ) {
        $this->userRepos = $repos;
        $this->transportScheduleRepo = $transportScheduleRepo;
        $this->mailTemplateRepo = $mailTemplateRepo;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return User
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): User
    {
        try {
            $query = $this->userRepos->queryOnAField(['id', $id]);
            $query = $this->userRepos->with($withs, $query);
            $record = $query->first();
            if (!is_null($record))
                return $record;
            throw new RecordIsNotFoundException();
        } catch (Exception $e) {
            throw new RecordIsNotFoundException(
                message: 'get single object: ' . json_encode(['id' => $id, 'withs' => $withs]),
                previous: $e
            );
        }
    }

    /**
     * Search list of items
     *
     * @param array $rawConditions
     * @param PaginationInfo|null $paging
     * @param array<string> $withs
     * @return Collection<int,User>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->userRepos->search($basicFilter, onlyTrashed: $onlyTrashed);
            if (isset($rawConditions['name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
                $query = $this->userRepos->queryOnAField(["upper(concat(fname, ' ', lname))", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['name' => $param]);
            }

            if (isset($rawConditions['email'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['email']);
                $query = $this->userRepos->queryOnAField(["upper(email)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['email' => $param]);
            }

            if (isset($rawConditions['username'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['username']);
                $query = $this->userRepos->queryOnAField(["upper(username)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['username' => $param]);
            }

            if (isset($rawConditions['role_id'])) {
                $query = $this->userRepos->searchRoleUser($query, $rawConditions['role_id']);
            }

            if (isset($rawConditions['job_title'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['job_title']);
                $query = $this->userRepos->queryOnAField(["upper(job_title)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['job_title' => $param]);
            }

            if (isset($rawConditions['phone'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['phone']);
                $query = $this->userRepos->queryOnAField(["upper(phone)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['phone' => $param]);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->userRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->userRepos->queryOnDateRangeField($query, 'updated_at', $rawConditions['created_date']);
            }

            $query = $this->userRepos->with($withs, $query);


            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->userRepos->sort($query, $sort)->get();
            }
            return $query->get();
        } catch (Exception $e) {
            throw new ActionFailException(
                message: 'search: ' . json_encode(['conditions' => $rawConditions, 'paging' => $paging, 'withs' => $withs]),
                previous: $e
            );
        }
    }

    /**
     * Create new item
     *
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return User
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): User
    {
        DB::beginTransaction();
        try {
            #1 Register new user
            $user = new User();
            $user->username = $param['username'] ?? null;
            $user->email = $param['email'] ?? null;
            $user->email_verified_at = Carbon::now();
            $user->password = Hash::make(md5($param['password']));
            $user->fname = $param['fname'];
            $user->lname = $param['lname'];
            if (isset($param['phone'])) {
                $user->phone = $param['phone'];
            }
            if (isset($param['address'])) {
                $user->address = $param['address'];
            }
            if (isset($param['gender'])) {
                $user->gender = $param['gender'];
            }
            if (isset($param['email_to_send'])) {
                $user->email_to_send = $param['email_to_send'];
            }
            if (isset($param['enable'])) {
                $user->enable = $param['enable'];
            }
            if (isset($param['birthday'])) {
                $user->birthday = $param['birthday'];
            }
            $user->avatar = $param['avatar'] ?? null;
            #2 Assign account to staff
            if (isset($param['staff_id'])) {
                $staff = Staff::find($param['staff_id']);
                if ($staff) {
                    $user->staff_id = $param['staff_id'];
                }
            }

            #3 Assign role for user if role exist
            if (isset($param['role_id'])) {
                $role = Role::find($param['role_id']);
                if ($role) {
                    $user->role_id = $param['role_id'];
                    $user->assignRole($role->name);
                    if ($role->name == 'client') {
                        $user->plain_password = $param['password'];
                        $user->transport_schedule_id = $param['transport_schedule_id'] ?? null;
                    }
                }
            }

            $user->save();

            #4 Create staff record if necessary
            $staffData = [
                'fname' => $param['fname'] ?? null,
                'lname' => $param['lname'] ?? null,
                'gender' => $param['gender'] ?? null,
                'department_id' => $param['department_id'] ?? null,
                'job_title' => $param['job_title'] ?? null,
                'phone' => $param['phone'] ?? null,
                'address' => $param['address'] ?? null,
                'birthday' => $param['birthday'] ?? null,
                'avatar' => $param['avatar'] ?? null,
            ];

            $staff = new Staff($staffData);
            $staff->save();

            #5 Link user to staff
            $user->staff_id = $staff->id;
            $user->save();

            #2 Check have
            DB::commit();
            #3 Return User
            return $user;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotSaveToDBException(
                message: 'create: ' . json_encode(['param' => $param]),
                previous: $e
            );
        }
    }

    /**
     * @param int $id
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return User
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): User
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->userRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }
            #2: update
            $param = array_merge($param, [
                'id' => $record->id
            ]);

            #3: udpate role
            if (isset($param['role_id'])) {
                $role = Role::find($param['role_id']);
                if ($role) {
                    $record->role_id = $param['role_id'];
                    $record->syncRoles($role->name);
                    if ($role->name != 'client') {
                        $param['plain_password'] = '';
                    }
                }
            }

            $record = $this->userRepos->update($param, $commandMetaInfo);
            DB::commit();
            return $record;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotUpdateDBException(
                message: 'update: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Delete item from resources
     *
     * @param int $id
     * @param bool $softDelete
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws CannotDeleteDBException
     */
    public function delete(int $id, bool $softDelete = true, MetaInfo $commandMetaInfo = null): bool
    {
        DB::beginTransaction();
        try {
            $record = $this->userRepos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }
            $result = $this->userRepos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new CannotDeleteDBException(
                message: 'update: ' . json_encode(['id' => $id, 'softDelete' => $softDelete]),
                previous: $ex
            );
        }
    }

    public function findByUsername($username): User|null
    {
        return $this->userRepos->findByUsername($username);
    }

    public function findByEmail($email): User|null
    {
        return $this->userRepos->findByEmail($email);
    }

    /**
     * Change password
     */
    public function changePassword(int $id, array $param, MetaInfo $commandMetaInfo = null): User|null
    {
        try {
            $sub = auth()->user();

            $record = $this->userRepos->getSingleObject($id)->first();
            $param['plain_password'] = null;
            if ($record->role) {
                $record->role->name == 'client' && $param['plain_password'] = $param['new_password'];
            }

            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            if (!$sub->hasRole(['admin'])) {
                # change password
                if (!Hash::check(md5($param['old_password']), $record->password)) {
                    throw new ActionFailException(
                        message: 'change password failed'
                    );
                }
            }

            $param = array_merge([
                'id' => $record->id,
                'password' => Hash::make(md5($param['new_password'])),
                'plain_password' => $param['plain_password'],
            ]);

            $record = $this->userRepos->changePassword($param, $commandMetaInfo);
            return $record;
        } catch (\Exception $e) {
            throw new ActionFailException(
                message: 'change password failed',
                previous: $e
            );
        }
    }

    /**
     * Forgot password
     */
    public function forgotPassword(string $email): User|null
    {
        try {
            $otp = rand(10000, 99999);
            $record = $this->userRepos->findByEmail($email);
            if (empty($record)) {
                throw new RecordIsNotFoundException(message: 'Email not found');
            }
            # Expire
            $currentDateTime = new DateTime('now');
            $currentDateTime->modify("+5 minutes");
            $expire = $currentDateTime->format('Y-m-d H:i:s');
            # Update record
            $record->request_otp = $otp;
            $record->request_timestamp = $expire;
            if ($record->save()) {
                Log::channel('forgot_password')->info("User:{$record->username} forgot password", ['name' => $record->name, 'email' => $record->email]);
                ForgotPasswordJob::dispatch($record, $otp)->delay(now()->addMinute(1));
            } else {
                throw new CannotUpdateDBException('Cannot update DB');
            }
            return $record;
        } catch (\Exception $e) {
            throw new ActionFailException(
                message: $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Reset password
     */
    public function resetPassword(array $param): User|null
    {
        try {
            $record = $this->userRepos->findByEmail($param['email']);
            if (empty($record)) {
                throw new RecordIsNotFoundException(message: 'Email not found');
            }
            # Check OTP and timestamp
            if ($record->request_otp == $param['otp'] && strtotime($record->request_timestamp) > time()) {
                $record->password = Hash::make($param['password']);
                if (!$record->save()) {
                    Log::channel('forgot_password')->info("User:{$record->username} reset password successfully", ['name' => $record->name, 'email' => $record->email]);
                } else {
                    throw new CannotUpdateDBException('Cannot update DB');
                }
                return $record;
            }
            throw new ActionFailException(message: 'OTP or timestamp invalid');
        } catch (\Exception $e) {
            throw new ActionFailException(
                message: $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Amount users
     */
    public function getAllUsers(): Collection
    {
        return $this->userRepos->getAllUsers();
    }

    public function sendMailSchedule($id, $password)
    {
        $user = $this->getSingleObject($id);
        $username = $user->username;

        if (!Hash::check(md5($user->plain_password), $user->password)) {
            throw new ActionFailException(
                message: 'wrong password'
            );
        }

        $emails = explode(',', $user->email_to_send);

        $this->mailTemplateRepo->sendMailAccountSchedule($user->transport_schedule_id, $username, $password, $emails);

        return true;
    }
}

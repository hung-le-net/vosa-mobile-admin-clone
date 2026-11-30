<?php

namespace App\Services\WeighingSlipRequest;

use App\DataResources\PaginationInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Filters\BasicFilter;
use App\Models\WeighingSlipRequest;
use App\Repositories\WeighingSlipRequest\IWeighingSlipRequestRepository;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Throwable;

class WeighingSlipRequestService extends \App\Services\BaseService implements IWeighingSlipRequestService
{
    public function __construct(
        private IWeighingSlipRequestRepository $weighingSlipRequestRepos
    ) {
        $this->weighingSlipRequestRepos = $weighingSlipRequestRepos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return WeighingSlipRequest
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): WeighingSlipRequest
    {
        try {
            $query  = $this->weighingSlipRequestRepos->queryOnAField(['id', $id]);
            $query  = $this->weighingSlipRequestRepos->with($withs, $query);
            $record = $query->first();
            if (! is_null($record)) {
                return $record;
            }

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
     * @return Collection
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            // Debug: Log input conditions
            // \Log::info('WeighingSlipRequest Search Conditions:', [
            //     'rawConditions' => $rawConditions,
            //     'withs' => $withs,
            //     'onlyTrashed' => $onlyTrashed
            // ]);

            $basicFilter = new BasicFilter();
            $query       = $this->weighingSlipRequestRepos->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['request_type'])) {
                $query = $this->weighingSlipRequestRepos->queryOnAField(['request_type', '=', $rawConditions['request_type']], $query);
            }

            if (isset($rawConditions['weighing_slip_id'])) {
                $query = $this->weighingSlipRequestRepos->queryOnAField(['weighing_slip_id', '=', $rawConditions['weighing_slip_id']], $query);
            }

            if (isset($rawConditions['status'])) {
                $query = $this->weighingSlipRequestRepos->queryOnAField(['status', '=', $rawConditions['status']], $query);
            }

            if (isset($rawConditions['created_by'])) {
                $query = $this->weighingSlipRequestRepos->queryOnAField(['created_by', '=', $rawConditions['created_by']], $query);
            }

            if (isset($rawConditions['slip_number'])) {
                $slipNumberFilter = '%' . $rawConditions['slip_number'] . '%';
                // \Log::info('Applying slip_number filter:', [
                //     'searchValue' => $rawConditions['slip_number'],
                //     'likePattern' => $slipNumberFilter
                // ]);

                // Tìm trong slip_number của request HOẶC trong slip_number của weighing slip liên quan
                $query->where(function ($q) use ($slipNumberFilter) {
                    $q->where('slip_number', 'LIKE', $slipNumberFilter)
                        ->orWhereHas('weighingSlip', function ($subQuery) use ($slipNumberFilter) {
                            $subQuery->where('slip_number', 'LIKE', $slipNumberFilter);
                        });
                });
            }

            if (isset($rawConditions['request_date_from']) && isset($rawConditions['request_date_to'])) {
                $query = $query->whereBetween('request_date', [$rawConditions['request_date_from'], $rawConditions['request_date_to']]);
            }

            $query = $this->weighingSlipRequestRepos->with($withs, $query);

            // Sắp xếp theo id giảm dần
            $query = $query->orderBy('id', 'desc');

            // Debug: Log SQL query
            // \Log::info('Final SQL Query:', [
            //     'sql' => $query->toSql(),
            //     'bindings' => $query->getBindings()
            // ]);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            $results = $query->get();

            // Debug: Log results
            // \Log::info('Search Results:', [
            //     'count' => $results->count(),
            //     'data' => $results->map(function ($item) {
            //         return [
            //             'id' => $item->id,
            //             'slip_number' => $item->slip_number,
            //             'request_type' => $item->request_type,
            //             'status' => $item->status,
            //         ];
            //     })->toArray()
            // ]);

            return $results;
        } catch (Exception $e) {
            throw new ActionFailException(message: 'search items', previous: $e);
        }
    }

    /**
     * Create new weighing slip request
     *
     * @param array $param
     * @param \App\Helpers\Common\MetaInfo|null $commandMetaInfo
     * @return WeighingSlipRequest
     * @throws \App\Exceptions\DB\CannotSaveToDBException
     */
    public function create(array $param, \App\Helpers\Common\MetaInfo $commandMetaInfo = null): WeighingSlipRequest
    {
        try {
            return $this->weighingSlipRequestRepos->create($param);
        } catch (\Exception $e) {
            throw new \App\Exceptions\DB\CannotSaveToDBException(
                message: 'create weighing slip request: ' . json_encode(['param' => $param]),
                previous: $e
            );
        }
    }

    /**
     * Update weighing slip request
     *
     * @param int $id
     * @param array $param
     * @param \App\Helpers\Common\MetaInfo|null $commandMetaInfo
     * @return WeighingSlipRequest
     * @throws \App\Exceptions\DB\RecordIsNotFoundException
     * @throws \App\Exceptions\DB\CannotUpdateDBException
     */
    public function update(int $id, array $param, \App\Helpers\Common\MetaInfo $commandMetaInfo = null): WeighingSlipRequest
    {
        try {
            $request = $this->getSingleObject($id);

            $request->update($param);

            return $request->fresh();
        } catch (\Exception $e) {
            throw new \App\Exceptions\DB\CannotUpdateDBException(
                message: 'update weighing slip request: ' . json_encode(['id' => $id, 'param' => $param]),
                previous: $e
            );
        }
    }

    /**
     * Approve a weighing slip request
     *
     * @param int $id
     * @param int $approvedBy
     * @return void
     */
    public function approveRequest(int $id, int $approvedBy): void
    {
        try {
            $request = $this->getSingleObject($id);

            $request->update([
                'status' => '1', // Đã xác nhận
                'approved_by' => $approvedBy,
                'approved_at' => Carbon::now(),
            ]);
        } catch (Exception $e) {
            throw new ActionFailException(message: 'approve request', previous: $e);
        }
    }

    /**
     * Reject a weighing slip request
     *
     * @param int $id
     * @param int $rejectedBy
     * @return void
     */
    public function rejectRequest(int $id, int $rejectedBy): void
    {
        try {
            $request = $this->getSingleObject($id);

            $request->update([
                'status' => '2', // Không xác nhận
                'approved_by' => $rejectedBy,
                'approved_at' => Carbon::now(),
            ]);
        } catch (Exception $e) {
            throw new ActionFailException(message: 'reject request', previous: $e);
        }
    }

    /**
     * Delete weighing slip request
     *
     * @param int $id
     * @param bool $softDelete
     * @param \App\Helpers\Common\MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws \App\Exceptions\DB\CannotDeleteDBException
     */
    public function delete(int $id, bool $softDelete = true, \App\Helpers\Common\MetaInfo $commandMetaInfo = null): bool
    {
        try {
            $request = $this->getSingleObject($id);

            if ($softDelete) {
                $request->delete();
            } else {
                $request->forceDelete();
            }

            return true;
        } catch (\Exception $e) {
            throw new \App\Exceptions\DB\CannotDeleteDBException(
                message: 'delete weighing slip request: ' . json_encode(['id' => $id, 'softDelete' => $softDelete]),
                previous: $e
            );
        }
    }

    /**
     * Force delete weighing slip request
     *
     * @param int $id
     * @return bool
     * @throws \App\Exceptions\DB\CannotDeleteDBException
     */
    public function forceDelete(int $id): bool
    {
        try {
            $request = $this->getSingleObject($id);
            $request->forceDelete();

            return true;
        } catch (\Exception $e) {
            throw new \App\Exceptions\DB\CannotDeleteDBException(
                message: 'force delete weighing slip request: ' . json_encode(['id' => $id]),
                previous: $e
            );
        }
    }

    /**
     * Restore weighing slip request
     *
     * @param int $id
     * @param \App\Helpers\Common\MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws \App\Exceptions\DB\CannotUpdateDBException
     */
    public function restore(int $id, \App\Helpers\Common\MetaInfo $commandMetaInfo = null): bool
    {
        try {
            $request = $this->getSingleObject($id, [], true);
            $request->restore();

            return true;
        } catch (\Exception $e) {
            throw new \App\Exceptions\DB\CannotUpdateDBException(
                message: 'restore weighing slip request: ' . json_encode(['id' => $id]),
                previous: $e
            );
        }
    }

    /**
     * Set role limitation
     *
     * @param \App\Helpers\Enums\UserRoles $role
     * @return self
     */
    public function withRole(\App\Helpers\Enums\UserRoles $role): self
    {
        $this->role = $role;
        return $this;
    }
}

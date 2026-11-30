<?php

namespace App\DataResources\MinningReport;

use Illuminate\Http\Resources\Json\JsonResource;

class MinningReportResource extends JsonResource
{
    /**
     * @var array|string[]
     */
    protected array $fields = [];

    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        // Assume the resource is getting an array or collection
        return [];
    }
}
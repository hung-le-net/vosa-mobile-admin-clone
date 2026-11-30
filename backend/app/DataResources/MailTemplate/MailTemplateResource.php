<?php

namespace App\DataResources\MailTemplate;

use App\DataResources\BaseDataResource;
use App\Models\MailTemplate;
use App\DataResources\MailTemplateStatus\MailTemplateStatusResource;

class MailTemplateResource extends BaseDataResource
{
    public $status;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'email_type',
        'subject',
        'content',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return MailTemplate::class;
    }

    /**
     * Load data for output
     * @param MailTemplate $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
    }
}

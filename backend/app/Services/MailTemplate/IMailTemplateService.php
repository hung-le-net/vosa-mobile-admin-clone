<?php

namespace App\Services\MailTemplate;

use App\Services\IService;

interface IMailTemplateService extends IService
{
    function resetTemplate($id);
}

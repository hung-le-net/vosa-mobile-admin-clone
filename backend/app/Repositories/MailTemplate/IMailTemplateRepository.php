<?php

namespace App\Repositories\MailTemplate;

use App\Helpers\Common\MetaInfo;
use App\Models\Role;
use App\Repositories\IRepository;

interface IMailTemplateRepository extends IRepository
{
    function sendMailAccountSchedule($scheduleId, $username, $password, $tos);
    function sendMailReport($scheduleId, $username, $password, $to);

}

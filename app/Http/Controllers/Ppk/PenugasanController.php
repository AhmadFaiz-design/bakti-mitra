<?php

namespace App\Http\Controllers\Ppk;

use App\Http\Controllers\Shared\BasePenugasanController;

class PenugasanController extends BasePenugasanController
{
    protected string $role = 'ppk';
    protected string $layout = 'ppk.main';
    protected string $indexRoute = 'ppk.penugasan';
    protected string $routePrefix = 'ppk';
    protected string $exportView = 'admin.export-penugasan';
    protected bool $hanyaTugasSendiri = false;
    protected bool $bisaPilihKoordinator = true;
    protected bool $bisaKelolaBayar = true;
}

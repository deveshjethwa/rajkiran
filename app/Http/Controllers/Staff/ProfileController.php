<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Admin\ProfileController as BaseProfileController;

class ProfileController extends BaseProfileController
{
    protected string $view = 'staff.profile';
}

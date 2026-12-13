<?php

namespace Thinker\JobModule\Http\Controllers\Api;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller as BaseController;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Models\JobListing;

abstract class Controller extends BaseController
{
    use AuthorizesRequests;

    protected function listing(int|string $id): JobListing
    {
        return JobModule::model('listing')::query()->findOrFail($id);
    }

    protected function application(int|string $id): JobApplication
    {
        return JobModule::model('application')::query()->with('listing')->findOrFail($id);
    }
}

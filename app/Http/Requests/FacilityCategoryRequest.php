<?php

namespace App\Http\Requests;

class FacilityCategoryRequest extends SupportingCategoryRequest
{
    protected string $table = 'facility_categories';

    protected string $routeParameter = 'facility_category';
}

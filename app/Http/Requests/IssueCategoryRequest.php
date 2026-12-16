<?php

namespace App\Http\Requests;

class IssueCategoryRequest extends SupportingCategoryRequest
{
    protected string $table = 'issue_categories';

    protected string $routeParameter = 'issue_category';
}

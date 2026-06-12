<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Beneficiary extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'employee_id',
        'first_name',
        'last_name',
        'institution_name',
        'designation',
        'nrc_number',
        'phone',
        'bank_id',
        'bank_branch_id',
        'bank_name',
        'bank_branch_name',
        'bank_account_number',
        'bank_sort_code',
        'other_description',
    ];
}

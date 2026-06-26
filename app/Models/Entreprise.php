<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\BelongsToCompany;

class Entreprise extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    //
}

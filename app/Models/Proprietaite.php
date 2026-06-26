<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\BelongsToCompany;

class Proprietaite extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    //
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\BelongsToProprietaite;

class Fournisseur extends Model
{
    use SoftDeletes;
    use BelongsToProprietaite;

    protected $guarded = [];

    //
}

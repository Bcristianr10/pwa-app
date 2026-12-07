<?php

namespace App\Models;

use Database\Factories\NameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['uuid', 'user_id', 'name'])]
class Name extends Model
{
    /** @use HasFactory<NameFactory> */
    use HasFactory;
}

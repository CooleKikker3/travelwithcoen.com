<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A photo uploaded from the Android app (see AppController::photo). */
#[Fillable(['uuid', 'path', 'gallery_item_id'])]
class AppPhoto extends Model {}

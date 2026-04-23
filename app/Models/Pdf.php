<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pdf extends Model {
    protected $table = 'pdfs'; // Explicitly set table name if needed, though Laravel handles 'pdfs' for 'Pdf'
    protected $fillable = ['nombre','contenido'];
}
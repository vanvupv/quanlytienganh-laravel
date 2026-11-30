<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'color',
        'icon',
        'sort_order',
    ];

    public function assessments()
    {
        return $this->hasMany(Assessment::class, 'category_id');
    }

    public function questions()
    {
        return $this->hasMany(AssessmentDetail::class, 'category_id');
    }
}

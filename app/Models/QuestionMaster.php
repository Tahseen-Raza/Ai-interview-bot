<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class QuestionMaster extends Model
{
    use HasFactory;
    protected $table = 'questions_master'; // ✅ your actual table name

    protected $fillable = [
        'slug',
        'question_text',
        'question_type',
        'options',
        'weight_default',
        'is_required',
        'sequence',
    ];

    public function answers()
    {
        return $this->hasMany(CandidateAnswer::class, 'question_id');
    }
}

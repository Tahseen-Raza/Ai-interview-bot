<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CandidateAnswer extends Model
{
    use HasFactory;

    protected $fillable = ['applicant_id', 'question_id', 'answer', 'score'];

    public function applicant()
    {
        return $this->belongsTo(Applicant::class);
    }

    public function question()
    {
        return $this->belongsTo(QuestionMaster::class, 'question_id');
    }
}

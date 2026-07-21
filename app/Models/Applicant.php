<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Applicant extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'phone'];

    public function answers()
    {
        return $this->hasMany(CandidateAnswer::class);
    }
}

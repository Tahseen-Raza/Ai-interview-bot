<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\CandidateAnswer;
use App\Models\QuestionMaster;
use Illuminate\Http\Request;

class ApplicantsController extends Controller
{
    public function index()
{
    $apps = Applicant::with('answers:id,applicant_id,score')
        ->orderByDesc('created_at')
        ->paginate(20);

    // PHP side pe compute (thoda heavy, lekin kaam chal jayega)
    $apps->getCollection()->transform(function ($a) {
        $a->total_score = $a->answers->sum('score');
        return $a;
    });

    return view('admin.applicants.index', compact('apps'));
}

    public function show(Applicant $applicant)
    {
        $answers = CandidateAnswer::where('applicant_id', $applicant->id)
            ->with('question')
            ->orderBy('id')->get();
    
        $qText = QuestionMaster::pluck('question_text', 'id');
    
        // ✅ Total score calculation
        $totalScore = $answers->sum('score');
    
        return view('admin.applicants.show', compact('applicant', 'answers', 'qText', 'totalScore'));
    }


    public function tag(Request $r, Applicant $applicant)
    {
        $r->validate(['email_status' => 'required|in:pending,approved,rejected']);
        $applicant->email_status = $r->email_status;
        $applicant->save();
        return back()->with('ok','Status updated.');
    }

    /**
     * Compute normalized percentage score from answers.
     * Assumptions:
     * - Each question max score = 1
     * - Weighted by QuestionMaster.weight_default (default 1.0)
     */
    private function computePercentScore($answers): float
    {
        // weights: question_id => weight_default
        $weights = QuestionMaster::pluck('weight_default', 'id');

        $total = 0.0;
        $max   = 0.0;

        foreach ($answers as $ans) {
            $qid = $ans->question_id;
            $w   = (float)($weights[$qid] ?? 1);
            $s   = (float)($ans->score ?? 0);

            $total += $s * $w;
            $max   += 1.0 * $w; // max per question assumed 1
        }

        return $max > 0 ? round(($total / $max) * 100, 2) : 0.0;
    }
}

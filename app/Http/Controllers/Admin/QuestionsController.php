<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuestionMaster;
use Illuminate\Http\Request;

class QuestionsController extends Controller
{
    public function index()
    {
        $questions = QuestionMaster::orderBy('sequence')->paginate(20);
        return view('admin.questions.index', compact('questions'));
    }

    public function create()
    {
        return view('admin.questions.form', ['question' => new QuestionMaster()]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'slug'          => 'required|string|unique:questions_master,slug',
            'question_text' => 'required|string',
            'question_type' => 'required|string',  // e.g. boolean,text
            'options'       => 'nullable|string',  // CSV like Yes,No
            'weight_default'=> 'nullable|numeric',
            'is_required'   => 'boolean',
            'sequence'      => 'required|integer',
        ]);

        // store options as JSON if provided
        if (!empty($data['options'])) {
            $data['options'] = json_encode(array_map('trim', explode(',', $data['options'])));
        }

        QuestionMaster::create($data);
        return redirect()->route('admin.questions.index')->with('ok','Question created.');
    }

    public function edit(QuestionMaster $question)
    {
        return view('admin.questions.form', compact('question'));
    }

    public function update(Request $r, QuestionMaster $question)
    {
        $data = $r->validate([
            'slug'          => 'required|string|unique:questions_master,slug,'.$question->id,
            'question_text' => 'required|string',
            'question_type' => 'required|string',
            'options'       => 'nullable|string',
            'weight_default'=> 'nullable|numeric',
            'is_required'   => 'boolean',
            'sequence'      => 'required|integer',
        ]);

        if (!empty($data['options'])) {
            $data['options'] = json_encode(array_map('trim', explode(',', $data['options'])));
        } else {
            $data['options'] = null;
        }

        $question->update($data);
        return redirect()->route('admin.questions.index')->with('ok','Updated.');
    }

    public function destroy(QuestionMaster $question)
    {
        $question->delete();
        return back()->with('ok','Deleted.');
    }
}

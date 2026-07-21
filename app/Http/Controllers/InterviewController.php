<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use App\Models\Applicant;
use App\Models\CandidateAnswer;
use App\Models\QuestionMaster;

class InterviewController extends Controller
{
    public function showChat()
    {
        if (!Session::has('chat_log')) {
            Session::put('chat_log', []);
            Session::put('chat_stage', 'ask_name');
            $this->botMessage("👋 Welcome to the interview! What's your name?");
        }

        return view('chatbot');
    }

    public function handleChat(Request $request)
    {
        $msg = $request->input('message') ?? $request->input('option');

        switch (Session::get('chat_stage')) {
            case 'ask_name':
                Session::put('name', $msg);
                $this->userMessage($msg, 'name');
                Session::put('chat_stage', 'ask_email');
                $this->botMessage("Nice to meet you, $msg! What's your email?");
                break;

            case 'ask_email':
                Session::put('email', $msg);
                $this->userMessage($msg, 'email');
                Session::put('chat_stage', 'ask_phone');
                $this->botMessage("Thanks! What's your phone number?");
                break;

            case 'ask_phone':
                Session::put('phone', $msg);
                $this->userMessage($msg, 'phone');

                $applicant = Applicant::create([
                    'name' => Session::get('name'),
                    'email' => Session::get('email'),
                    'phone' => Session::get('phone')
                ]);
                Session::put('applicant_id', $applicant->id);
                Session::put('question_index', 0);
                Session::put('chat_stage', 'interview');
                $this->askNextQuestion();
                break;

            case 'interview':
                $index = Session::get('question_index');
                $question = QuestionMaster::orderBy('sequence')->skip($index)->first();

                if ($question) {
                    $score = $this->evaluateAnswer($msg, $question->slug);


                    $answer = CandidateAnswer::create([
                        'applicant_id' => Session::get('applicant_id'),
                        'question_id' => $question->id,
                        'answer' => $msg,
                        'score' => $score,
                    ]);

                    // Save user answer with answer id
                    $this->userMessage($msg, $question->slug, $answer->id);

                    if ($question->slug === 'felony_check' && strtolower($msg) === 'no') {
                        $this->botMessage("Thank you for taking the time to speak with us today. We appreciate your interest in the position. Based on your response, we’ll be concluding the interview process at this point. We wish you all the best moving forward.");
                        Session::put('chat_stage', 'rejected'); // Alag stage set
                        return redirect('/chat');
                    }
                    

                    Session::put('question_index', $index + 1);

                    $nextQuestion = QuestionMaster::orderBy('sequence')->skip($index + 1)->first();
                    if ($nextQuestion) {
                        $text = "Question " . ($index + 2) . ": " . $nextQuestion->question_text;
                        $this->botMessage($text, 'question', $nextQuestion->slug);
                    } else {
                        $name = Session::get('name');
                        // Step 1: Thank you + Job Info
                        $this->botMessage("🎉 Thank you! You have successfully applied to On-Site Fleet Services for the position of Trailer Technician. A member of our team will be in touch with you soon.");
                        Session::put('chat_stage', 'done');
                    }
                }
                break;
        }

        return redirect('/chat');
    }

    private function askNextQuestion()
    {
        $index = Session::get('question_index');
        $question = QuestionMaster::orderBy('sequence')->skip($index)->first();

        if ($question) {
            $text = "Question " . ($index + 1) . ": " . $question->question_text;
            $this->botMessage($text, 'question', $question->slug);
        } else {
            Session::put('chat_stage', 'done');
            $name = Session::get('name');
            $this->botMessage("🎉 Thank you, <strong>$name</strong>! Your interview is complete.");
        }
    }

    private function botMessage($text, $type = 'bot', $slug = null)
    {
        $log = Session::get('chat_log', []);
        $entry = ['from' => 'bot', 'text' => $text];

        if ($type === 'question') {
            $entry['type'] = 'question';
            $entry['slug'] = $slug;
        }

        $log[] = $entry;
        Session::put('chat_log', $log);
    }

    private function userMessage($text, $slug = null, $id = null)
    {
        $log = Session::get('chat_log', []);

        $log[] = [
            'from' => 'user',
            'text' => $text,
            'slug' => $slug,
            'id' => $id
        ];

        Session::put('chat_log', $log);
    }

    private function evaluateAnswer($msg, $questionSlug = null)
    {
        $msg = strtolower(trim($msg));
    
        // Full-time / Part-time scoring
        if ($questionSlug === 'are-you-looking-for-full-or-part-time-work') {
            if ($msg === 'full-time') return 2;
            if ($msg === 'part-time') return 1;
        }
    
        // Experience scoring
        if ($questionSlug === 'experience_years') {
            if (str_contains($msg, '1')) return 1;
            if (str_contains($msg, '3')) return 2;
            if (str_contains($msg, '5')) return 3;
        }
    
        // Yes / No scoring
        if ($msg === 'yes') return 1;
        if ($msg === 'no') return 0;
    
        return null;
    }
    
    // ⬇️ Called when ✏️ edit icon clicked
    public function startEdit(Request $request)
    {
        $slug = $request->input('answer_slug');
        session(['editing_answer_slug' => $slug]);
        return redirect()->back();
    }

    // ⬇️ Called when new option selected from edit buttons
    public function editAnswer(Request $request)
    {
        $slug = $request->input('answer_slug');
        $newAnswer = $request->input('updated_answer');
        $applicantId = Session::get('applicant_id');
    
        if (in_array($slug, ['name', 'email', 'phone'])) {
            // Update applicant info
            $applicant = Applicant::find($applicantId);
            if ($applicant) {
                $applicant->$slug = $newAnswer;
                $applicant->save();
            }
    
            // Update session value
            Session::put($slug, $newAnswer);
        } else {
            // Update interview answer
            $question = QuestionMaster::where('slug', $slug)->first();
            if (!$question) return redirect('/chat');
    
            $answer = CandidateAnswer::where('applicant_id', $applicantId)
                        ->where('question_id', $question->id)
                        ->first();
    
            if ($answer) {
                $answer->answer = $newAnswer;
                $answer->save();
            }
        }
    
        // Update session chat log
        $chatLog = Session::get('chat_log', []);
        foreach ($chatLog as &$msg) {
            if ($msg['from'] === 'user' && isset($msg['slug']) && $msg['slug'] === $slug) {
                $msg['text'] = $newAnswer;
                break;
            }
        }
    
        Session::put('chat_log', $chatLog);
        Session::forget('editing_answer_slug');
    
        return redirect('/chat');
    }
    

    public function resetChat()
    {
        Session::forget([
            'chat_log', 'chat_stage', 'name', 'email', 'phone',
            'applicant_id', 'question_index', 'editing_answer_slug'
        ]);
        return redirect('/chat');
    }
}

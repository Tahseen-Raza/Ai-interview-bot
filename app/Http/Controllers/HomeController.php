<?php


namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct() {
        $this->middleware('auth'); // ✅ only logged-in users can access
    }

    public function index() {
        return view('admin.dashboard'); // we’ll create this next
    }
}

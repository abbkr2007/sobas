<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\User;

class SlipController extends Controller
{
    public function index()
    {
        $userId = session('last_user_id');

        if (!$userId) {
            return redirect('/')->with('error', 'No user found for slip.');
        }

        $user = User::find($userId);
        $payment = Payment::where('user_id', $userId)->where('status', 'success')->latest('id')->first();

        if (!$user || !$payment) {
            return redirect()->route('register')->with('error', 'Payment slip could not be found.');
        }

        return view('auth.slip', compact('user', 'payment'));
    }
}

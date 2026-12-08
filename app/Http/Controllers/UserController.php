<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class UserController extends Controller
{
    public function signupForm()
    {
        return view("auth.signup");
    }

    public function register(Request $request)
    {
        $request->validate([
            "name" => "required|string|min:3",
            "email" => "required|email|unique:users",
            "password" => "required|string|min:6|confirmed",

        ]);


        try {

            $user = User::create([
                "name" => $request->name,
                "email" => $request->email,
                "password" => $request->password, // di-hash oleh cast 'hashed' di model User
            ]);

            if ($user) {
                Auth::login($user);
                $request->session()->regenerate();
                return redirect()->route("dashboard.index");
            } else {
                throw new \Exception("Failed to Register");
            }
        } catch (\Exception $e) {

            report($e);

            return redirect()->back()->with("error", "Gagal mendaftar, coba lagi.")->withInput($request->except("password", "password_confirmation"));
        }
    }

    public function signinFrom()
    {
        return view("auth.signin");
    }
    public function login(Request $request)
    {
        $request->validate([
            "email" => "required|email",
            "password" => "required|string",
        ]);
        // dd($request->all());


        
        try {
            $credentials = $request->only("email", "password");
            if (Auth::attempt($credentials)) {
                $request->session()->regenerate();

                return redirect()->intended(route("dashboard.index"));
                
            }

            return redirect()->back()->withErrors([
                "email" => "Email atau password salah.",
            ])->onlyInput("email");
        } catch (\Exception $e) {
            report($e);

            return redirect()->back()->with("error", "Gagal masuk, coba lagi.");
        }
    }

    public function logout(Request $request)
    {
        Auth::logout(); // or $request->session()->invalidate();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route("sign-in-form");
    }
}

<?php
namespace App\Http\Controllers;
use App\Models\User; use Illuminate\Http\Request; use Illuminate\Support\Facades\Auth; use Illuminate\Support\Facades\Hash;
class AuthController extends Controller {
 public function create() { return view('auth.login'); }
 public function store(Request $request) { $credentials=$request->validate(['email'=>['required','email'],'password'=>['required']]); if (!Auth::attempt($credentials, $request->boolean('remember'))) return back()->withErrors(['email'=>'Email emaw password a dik lo.'])->onlyInput('email'); if (!auth()->user()->is_active) { Auth::logout(); return back()->withErrors(['email'=>'Account hi suspend a ni. Admin contact rawh.']); } $request->session()->regenerate(); return redirect()->intended('/'); }
 public function registerForm() { return view('auth.register'); }
 public function register(Request $request) { $data=$request->validate(['name'=>['required','string','max:255'],'email'=>['required','email','unique:users'],'password'=>['required','confirmed','min:8'],'role'=>['required','in:seller,buyer']]); $user=User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>Hash::make($data['password']),'role'=>$data['role']]); Auth::login($user); return redirect('/')->with('success','Account siam fel a ni.'); }
 public function destroy(Request $request) { Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/'); }
}

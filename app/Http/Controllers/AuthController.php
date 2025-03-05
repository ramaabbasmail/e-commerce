<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Models\UserDevice;
use App\Models\UsersIdentityCode;
use App\Services\OtpService;
use App\Traits\ApiResponseTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{

    public function login(Request $request)
    {
        error_log('1111');

        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {

            return 'invalid_credentials';
        }

        $user = Auth::user();

        $token = $user->createToken('Access Token')->accessToken;


        return response()->json([
            'user' => $user,
            'token' => $token,

        ]);
    }
}
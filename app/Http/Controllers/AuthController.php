<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\OtpCode;
use App\Models\User;
use App\Models\UserDevice;
use App\Models\UserIdentifyCode;
use App\Services\OtpService;
use App\Traits\ApiResponseTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use ApiResponseTrait;

    // public function register(RegisterRequest $request)
    // {
    //     $validated = $request->validated();

    //     $user = User::create([
    //         'name' => $validated['name'],
    //         'email' => $validated['email'],
    //         'phone_number' => $validated['phone_number'],
    //         'country' => $validated['country'],
    //         'password' => Hash::make($validated['password']),
    //         'terms_accepted' => $validated['terms_accepted'],
    //         'type' => 'cutomer'
    //     ]);
    //     $token = $user->createToken('Access Token')->accessToken;

    //     $user->updateQuietly(['email_verified_at' => now()]);

    //     return $this->successResponse([
    //         'user' => $user,
    //         'token' => $token,
    //     ], 'auth', 'login_success');
    //     // $otpService = app(OtpService::class);

    //     // $otp = $otpService->generateOtp($user->id);
    //     // $otpService->sendOtpEmail($user, $otp);

    //     // return $this->successResponse([], 'auth', 'otp_sent');
    // }
    public function register(RegisterRequest $request)
    {
        DB::beginTransaction();

        try {
            $validated = $request->validated();

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'],
                'country' => $validated['country'],
                'password' => Hash::make($validated['password']),
                'terms_accepted' => $validated['terms_accepted'],
                'type' => 'customer',
            ]);

            $user->updateQuietly(['email_verified_at' => now()]);
            $token = $user->createToken('Access Token')->accessToken;

            DB::commit();

            return $this->successResponse([
                'user' => $user,
                'token' => $token,
            ], 'auth', 'login_success');
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->errorResponse('Registration failed.', 500, $e->getMessage());
        }
    }

    public function getProfile(Request $request)
    {
        $user = Auth::guard('api')->user();

        if (!$user) {
            return $this->errorResponse('user_not_found', 'auth', 404);
        }

        return $this->successResponse($user, 'auth', 'user_retrieved');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {

            return $this->errorResponse('invalid_credentials', 'auth', 401);
        }

        $user = Auth::user();


        $token = $user->createToken('Access Token')->accessToken;


        return $this->successResponse([
            'user' => $user,
            'token' => $token,
        ], 'auth', 'login_success');
    }

    public function verifyOtpEndpoint(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required|digits:4',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                'validation_failed',
                'auth',
                422,
                ['errors' => $validator->errors()]
            );
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return $this->errorResponse('user_not_found', 'auth', 404);
        }

        $otpService = app(OtpService::class);

        if (!$otpService->verifyOtp($user->id, $request->otp)) {
            return $this->errorResponse('invalid_otp', 'auth', 400);
        }

        DB::beginTransaction();

        try {

            $otpCode = OtpCode::where('user_id', $user->id)
                ->where('otp', $request->otp)
                ->where('is_used', false)
                ->where('expires_at', '>', now())
                ->first();
            $otpCode->update(['is_used' => true]);
            $token = $user->createToken('Access Token')->accessToken;

            $user->updateQuietly(['email_verified_at' => now()]);

            DB::commit();

            return $this->successResponse([
                'user' => $user,
                'token' => $token,
            ], 'auth', 'otp_verified_and_login_success');
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse(
                'transaction_failed',
                'auth',
                500,
                ['errors' => $e->getMessage()]
            );
        }
    }
    public function logout()
    {
        $user = Auth::guard('api')->user();

        if ($user) {

            $user->token()->revoke();

            return $this->successResponse([], 'auth', 'logout_success');
        }
        return $this->errorResponse('user_not_found', 'auth', 404);
    }

    public function updatePassword(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);
        if ($validator->fails()) {
            return $this->errorResponse(
                'validation_failed',
                'auth',
                422,
                ['errors' => $validator->errors()]
            );
        }
        $user = Auth::guard('api')->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return $this->errorResponse('incorrect_current_password', 'auth', 400);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);
        return $this->successResponse(['user' => $user], 'auth', 'password_updated_successfully');
    }

    public function forgetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email'
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                'validation_failed',
                'auth',
                422,
                ['errors' => $validator->errors()]
            );
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return $this->errorResponse('user_not_found', 'auth', 404);
        }
        $otpService = app(OtpService::class);
        $otp = $otpService->generateOtp($user->id);
        // $otpService->sendOtpEmail($user, $otp);
        return $this->successResponse([], 'auth', 'otp_sent');
    }

    public function verifyOtpForForgetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required|digits:4',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                'validation_failed',
                'auth',
                422,
                ['errors' => $validator->errors()]
            );
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return $this->errorResponse('user_not_found', 'auth', 404);
        }

        $otpService = app(OtpService::class);

        if (!$otpService->verifyOtp($user->id, $request->otp)) {
            return $this->errorResponse('invalid_otp', 'auth', 400);
        }

        DB::beginTransaction();

        try {

            $otpCode = OtpCode::where('user_id', $user->id)
                ->where('otp', $request->otp)
                ->where('is_used', false)
                ->where('expires_at', '>', now())
                ->first();
            $otpCode->update(['is_used' => true]);

            $special_code = Str::random(10);
            UserIdentifyCode::create([
                'user_id' => $user->id,
                'code' => $special_code,
                'expires_at' => Carbon::now()->addHour(),
            ]);
            DB::commit();

            return $this->successResponse(['special_code' => $special_code], 'auth', 'otp_verified');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse(
                'transaction_failed',
                'auth',
                500,
                ['errors' => $e->getMessage()]
            );
        }
    }

    public function resetPasswordWithSpecialCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'special_code' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                'validation_failed',
                'auth',
                422,
                ['errors' => $validator->errors()]
            );
        }


        $code = UserIdentifyCode::where('code', $request->special_code)->orderBy('created_at', 'desc')->first();

        if (!$code || $code->is_used || Carbon::now()->greaterThan($code->expires_at)) {
            return $this->errorResponse('invalid_or_expired_code', 'auth', 404);
        }
        $user = User::findOrFail($code->user_id);
        if (!$user) {
            return $this->errorResponse('user_not_found', 'auth', 404);
        }
        $user->update(['password' => Hash::make($request->new_password)]);
        $code->update(['is_used' => 1]);
        return $this->successResponse(['user' => $user], 'auth', 'password_reset_success');
    }

    public function profileSummary()
    {
        $user = Auth::guard('api')->user();

        $ordersCount = $user->orders()->count();
        $favoritesCount = $user->favorites()->count();
        $addressesCount = $user->addresses()->count();

        return $this->successResponse([
            'orders_count' => $ordersCount,
            'favorites_count' => $favoritesCount,
            'addresses_count' => $addressesCount,
        ], 'profile', 'profile_summary_retrieved_successfully');
    }

    public function dashboardSummary()
    {
        return $this->successResponse([
            'users_count' => \App\Models\User::count(),
            'categories_count' => \App\Models\Category::count(),
            'products_count' => \App\Models\Product::count(),
            'orders_count' => \App\Models\Order::where('payment_status', 'paid')->count(),
            'reviews_count' => \App\Models\Review::count(),
            'coupons_count' => \App\Models\Coupon::where('is_active', 1)->count(),
            'sections_count' => \App\Models\Section::count(),
            'sliders_count' => \App\Models\ImageSlider::where('is_active', 1)->count(),
            'notifications_count' => \App\Models\Notification::count(),
            'order_amount' => \App\Models\Order::where('payment_status', 'paid')->sum('final_price'),
        ], 'dashboard', 'dashboard_summary_retrieved_successfully');
    }
}

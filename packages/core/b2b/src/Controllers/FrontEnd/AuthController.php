<?php

namespace Core\B2B\Controllers\FrontEnd;

use App\Http\Controllers\Controller;
use Core\B2B\Models\B2bLead;
use Core\B2B\Requests\FrontEnd\LoginRequest;
use Core\B2B\Requests\FrontEnd\RegisterRequest;
use Core\Orders\Services\AnalyticsOutboxService;
use Core\Users\Models\Role;
use Core\Users\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;


class AuthController extends Controller
{
    public function register()
    {
        $title = trans('auth.register_title');
        $description = trans('auth.register_description');
        return view('auth.register', compact('title', 'description'));
    }

    public function login()
    {
        $title = trans('auth.login_title');
        $description = trans('auth.login_description');
        return view('b2b::web.auth.login', compact('title', 'description'));
    }

    public function registerStore(RegisterRequest $request)
    {
        try {
            $lead = DB::transaction(function () use ($request): B2bLead {
                $user = User::create([
                    'fullname' => mb_substr($request->company_name . ' ' . $request->contact_person . ' ' . $request->monthly_items, 0, 255),
                    'phone' => $request->phone,
                    'password' => \Str::random(10),
                    'business_field' => $request->type,
                    'is_active' => false,
                ]);
                $role = Role::withTrashed()->where('name', 'company')->first();
                if ($role && $role->trashed()) {
                    $role->restore();
                }
                if (! $role) {
                    $role = Role::updateOrCreate(['name' => 'company'], [
                        'name' => 'company',
                        'guard_name' => 'api',
                        'translations' => [
                            'ar' => ['title' => 'الشركة'],
                            'en' => ['title' => 'Company'],
                        ],
                    ]);
                }
                $user->roles()->attach($role->id);

                $lead = B2bLead::create([
                    'user_id' => $user->id,
                    'event_id' => (string) Str::uuid(),
                    'company_name' => $request->company_name,
                    'contact_person' => $request->contact_person,
                    'sector' => $request->type,
                    'volume_band' => $request->monthly_items,
                    'language' => app()->getLocale() === 'en' ? 'en' : 'ar',
                    'campaign' => $request->campaign() ?: null,
                ]);

                return $lead;
            });
            $queued = app(AnalyticsOutboxService::class)->recordWebsiteLead($lead->event_id, $request->branchFingerprint(), $lead->language);

            return redirect()->to(route('b2b').'#b2b-form')->with([
                'success' => trans('auth.account_review_message'),
                'b2b_lead_event_id' => $lead->event_id,
                'b2b_lead_branch_queued' => $queued,
            ]);
        }
        catch (\Exception $e) {
            Log::warning('Website company registration failed.', ['exception_type' => get_class($e), 'exception_code' => $e->getCode()]);
            return back()->withErrors(['error' => trans('auth.registration_failed')])->withInput();
        }
    }

    public function loginStore(LoginRequest $request)
    {
        try {
            // Find user by phone
            $user = User::where('phone', $request->phone)
                ->first();
            if (!$user) {
                return back()->withErrors(['phone' => trans('auth.failed')])->withInput();
            }
            if (!$user->is_active) {
                return back()->withErrors(['phone' => trans('auth.account_not_active')])->withInput();
            }


            // Check if password is correct
            if (!Hash::check($request->password, $user->password)) {
                return back()->withErrors(['password' => trans('auth.failed')])->withInput();
            }

            // Check if user is active
            if (!$user->is_active) {
                return back()->withErrors(['phone' => trans('auth.account_not_active')])->withInput();
            }

            // Log the user in
            Auth::login($user);

            // Update last login
            $user->update(['last_login_at' => now()]);

            return redirect()->route('client.dashboard')->with('success', trans('auth.login_success'));
        }
        catch (\Exception $e) {
            report($e);
            return back()->withErrors(['error' => trans('auth.login_failed')])->withInput();
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', trans('auth.logout_success'));
    }
}

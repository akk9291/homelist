<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Models\AgentWallet;
use App\Services\PhoneOtp;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Registered;
use Livewire\Component;

class Register extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $role = 'customer'; // customer, agent

    protected array $rules = [
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{10,20}$/'],
        'password' => 'required|min:6|confirmed',
        'role' => 'required|in:customer,agent',
    ];

    public function mount()
    {
        if (in_array(request()->query('role'), ['customer', 'agent'], true)) {
            $this->role = request()->query('role');
        }
    }

    protected array $messages = [
        'phone.required' => 'Enter your mobile number.',
        'phone.regex' => 'Enter a valid 10-digit mobile number.',
    ];

    public function register()
    {
        $this->validate();

        $phone = PhoneOtp::normalize($this->phone);
        if (!$phone) {
            $this->addError('phone', 'Enter a valid 10-digit Indian mobile number.');
            return;
        }
        $otpOn = PhoneOtp::enabled();
        if ($otpOn && !PhoneOtp::isVerified($phone)) {
            $this->addError('phone', 'Please verify your mobile number with the OTP first.');
            return;
        }

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'role' => $this->role,
            'phone' => $phone,
            'phone_verified_at' => $otpOn ? now() : null,
        ]);
        if ($otpOn) {
            PhoneOtp::forget($phone);
        }

        if ($this->role === 'agent') {
            $user->assignRole('Agent');
            // Create Agent Profile
            $user->agent()->create([
                'phone' => $phone,
                'photo' => null,
                'about' => '',
                'kyc_status' => 'unverified',
                'is_verified' => false,
            ]);
            // Create Agent Wallet
            AgentWallet::create([
                'user_id' => $user->id,
                'balance' => 0.00,
                'commission_rate' => 2.50,
            ]);
        } else {
            $user->assignRole('Customer');
        }

        // Trigger Laravel standard registration event which sends the verification email
        event(new Registered($user));

        Auth::login($user);

        session()->flash('success', 'Account registered successfully! A verification link has been sent to your email.');

        return redirect()->route('verification.notice');
    }

    public function render()
    {
        return view('livewire.auth.register')->layout('layouts.app')->title('Create an account');
    }
}

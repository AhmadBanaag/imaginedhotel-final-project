<!-- Register Modal -->
<div x-show="showRegisterModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
    <div @click.outside="showRegisterModal = false" class="bg-white rounded-3xl shadow-xl max-w-md w-full p-6 sm:p-8 space-y-5">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Create an Account</h2>
            <button type="button" @click="showRegisterModal = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                <i class="ri-close-line text-2xl"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="auth_form" value="register">

            <!-- Name -->
            <div>
                <label for="reg_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Full Name</label>
                <input id="reg_name" type="text" name="name" value="{{ old('auth_form') === 'register' ? old('name') : '' }}" required autocomplete="name"
                       placeholder="Juan Dela Cruz"
                       class="w-full text-sm px-4 py-2.5 rounded-xl border-slate-200 focus:border-[#06923E] focus:ring-[#06923E] text-slate-900">
                @if (old('auth_form') === 'register')
                    <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                @endif
            </div>

            <!-- Email -->
            <div>
                <label for="reg_email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Email Address</label>
                <input id="reg_email" type="email" name="email" value="{{ old('auth_form') === 'register' ? old('email') : '' }}" required autocomplete="username"
                       placeholder="name@example.com"
                       class="w-full text-sm px-4 py-2.5 rounded-xl border-slate-200 focus:border-[#06923E] focus:ring-[#06923E] text-slate-900">
                @if (old('auth_form') === 'register')
                    <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
                @endif
            </div>

            <!-- Phone Number -->
            <div>
                <label for="reg_phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Phone Number</label>
                <input id="reg_phone" type="tel" name="phone" value="{{ old('auth_form') === 'register' ? old('phone') : '' }}" required autocomplete="tel"
                       placeholder="0917-000-0000"
                       class="w-full text-sm px-4 py-2.5 rounded-xl border-slate-200 focus:border-[#06923E] focus:ring-[#06923E] text-slate-900">
                @if (old('auth_form') === 'register')
                    <x-input-error :messages="$errors->get('phone')" class="mt-1.5" />
                @endif
            </div>

            <!-- Password -->
            <div>
                <label for="reg_password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Password</label>
                <input id="reg_password" type="password" name="password" required autocomplete="new-password"
                       placeholder="Min. 8 characters"
                       class="w-full text-sm px-4 py-2.5 rounded-xl border-slate-200 focus:border-[#06923E] focus:ring-[#06923E] text-slate-900">
                @if (old('auth_form') === 'register')
                    <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
                @endif
            </div>

            <!-- Confirm Password -->
            <div>
                <label for="reg_password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Confirm Password</label>
                <input id="reg_password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                       placeholder="Repeat password"
                       class="w-full text-sm px-4 py-2.5 rounded-xl border-slate-200 focus:border-[#06923E] focus:ring-[#06923E] text-slate-900">
                @if (old('auth_form') === 'register')
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
                @endif
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-[#EDC92C] hover:bg-[#06923E] text-white font-bold text-sm shadow-xs transition cursor-pointer">
                Create Account
            </button>
        </form>

        <div class="text-center text-xs text-slate-600 pt-1">
            Already have an account?
            <button type="button" @click="showRegisterModal = false; showSignInModal = true" class="font-bold text-[#EDC92C] hover:text-[#06923E] hover:underline cursor-pointer">
                Log in
            </button>
        </div>
    </div>
</div>
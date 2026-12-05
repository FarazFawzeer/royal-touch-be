@extends('layouts.base', ['subtitle' => 'Login'])

@section('content')
    <main class="rt-login">
        <div class="rt-login-inner">
            <div class="rt-login-brand">
                @include('partials.brand-logo', ['width' => 230])
            </div>

            <div class="rt-login-card">
                <h1 class="rt-login-title">Sign in</h1>

                <form method="POST" action="{{ route('login.post') }}" novalidate>
                    @csrf
                    <div class="rt-input @error('email') is-invalid @enderror">
                        <iconify-icon icon="solar:letter-outline"></iconify-icon>
                        <div class="rt-float">
                            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="name@example.com"
                                autocomplete="username" required autofocus>
                            <label for="email">Email address</label>
                        </div>
                    </div>

                    <div class="rt-input @error('email') is-invalid @enderror">
                        <iconify-icon icon="solar:lock-keyhole-minimalistic-outline"></iconify-icon>
                        <div class="rt-float">
                            <input type="password" id="password" name="password" placeholder="Enter your password"
                                autocomplete="current-password" required>
                            <label for="password">Password</label>
                        </div>
                        <button type="button" class="rt-eye" aria-label="Show password"
                            onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.firstElementChild.setAttribute('icon',i.type==='password'?'solar:eye-outline':'solar:eye-closed-outline')">
                            <iconify-icon icon="solar:eye-outline"></iconify-icon>
                        </button>
                    </div>

                    @if ($errors->any())
                        <div class="rt-login-error" role="alert">
                            <iconify-icon icon="solar:danger-circle-outline"></iconify-icon>
                            {{ $errors->first('email') ?: $errors->first() }}
                        </div>
                    @endif

                    <label class="rt-remember">
                        <input type="checkbox" class="form-check-input" name="remember" @checked(old('remember'))>
                        <span>Keep me signed in</span>
                    </label>

                    <button class="btn btn-primary rt-login-btn" type="submit">Sign in</button>
                </form>
            </div>

            <p class="rt-login-foot">&copy; {{ date('Y') }} {{ setting('business_name', config('app.name')) }}</p>
        </div>
    </main>
@endsection

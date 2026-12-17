@extends('emails.layout')

@section('content')

    <h2 style="margin-top: 0; color: #111827;">
        Account created successfully.
    </h2>

    <p>
        Hello {{ $name }},
    </p>

    <p>Your account has been created. Below are your login credentials:</p>
    <p><strong>Email:</strong> {{ $email }}</p>
    <p><strong>Password:</strong> {{ $password }}</p>
    <p>Please change your password after logging in.</p>

@endsection
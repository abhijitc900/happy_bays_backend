@extends('emails.layout')

@section('content')

    <!-- <h2 style="margin-top: 0; color: #111827;">
        Appointment Confirmed
    </h2> -->

    <p>
        Hello {{ $name }},
    </p>

    {!! $body !!}

    <p>
        Thank you for choosing {{ config('app.name') }}.
    </p>

@endsection
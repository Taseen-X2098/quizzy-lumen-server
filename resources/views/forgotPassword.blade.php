@component('mail::message')
# QuizMade
This mail was sent to you because someone tried to reset the password.
If it isn't you then ignore it. Else Cick the link to reset your pasword.

@component('mail::button', ['url' => $link])
Reset password
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent

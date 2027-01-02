# Route statis
W=web; A=W+auth; P=EnsurePrivilegedAuthentication; M=A+EnsureRole(management,superadmin)+P; S=A+EnsureRole(superadmin)+P. Lihat routes/web.php:59-79, bootstrap/app.php:12-28. Fortify bersyarat sesuai config/fortify.php:163-174; path default vendor bukan bukti runtime. GET /up: bootstrap/app.php:17. Console bukan HTTP.
|Metode|Path|Akses|Handler|Sumber|
|---|---|---|---|---|
|POST|`/api/discord/interactions`|API|InteractionController@__invoke|routes/api.php:6|
|PATCH|`/management/scrims/{match}/start-game`|M throttle:30,1|ScrimScheduleController@startGame|routes/scrim_calendar.php:8|
|GET|`/management/scrims/{match}/media`|M|ScrimMediaController@index|routes/scrim_media.php:7|
|POST|`/management/scrims/{match}/media`|M throttle:15,1|ScrimMediaController@store|routes/scrim_media.php:8|
|GET|`/management/scrims/{match}/media/{media}/download`|M|ScrimMediaController@download|routes/scrim_media.php:9|
|GET|`/management/scrims/{match}/results`|M|ScrimResultsController@show|routes/scrim_results.php:6|
|PUT|`/management/scrims/{match}/results`|M|ScrimResultsController@update|routes/scrim_results.php:7|
|ANY|`/settings`|A|REDIRECT /settings/profile|routes/settings.php:10|
|GET|`/settings/profile`|A|ProfileController@edit|routes/settings.php:12|
|PATCH|`/settings/profile`|A throttle:6,1|ProfileController@update|routes/settings.php:13|
|POST|`/settings/roster-profile`|A|PersonalRosterController@update|routes/settings.php:14|
|GET|`/settings/profile/avatar`|A|PersonalRosterController@avatar|routes/settings.php:15|
|DELETE|`/settings/profile`|A|ProfileController@destroy|routes/settings.php:19|
|GET|`/settings/security`|A+RequirePassword|SecurityController@edit|routes/settings.php:21|
|PUT|`/settings/password`|A throttle:6,1|SecurityController@update|routes/settings.php:25|
|GET|`/settings/appearance`|A|INERTIA settings/Appearance|routes/settings.php:29|
|GET|`/`|W|HomeController@__invoke|routes/web.php:35|
|GET|`/roster`|W|RosterController@__invoke|routes/web.php:36|
|GET|`/draft`|W|INERTIA Draft|routes/web.php:39|
|GET|`/sponsor-logos/{file}`|W|Closure|routes/web.php:38|
|GET|`/alliance-media/{campaign}`|W|AllianceCampaignController@publicMedia|routes/web.php:46|
|GET|`/alliance/featured`|W|Closure|routes/web.php:47|
|GET|`/roster-avatars/{file}`|W|Closure|routes/web.php:51|
|GET|`/dashboard`|A|DashboardController@index|routes/web.php:60|
|GET|`/battle-records`|A|DashboardController@battleRecords|routes/web.php:61|
|GET|`/scrims`|A|ScrimOverviewController@index|routes/web.php:62|
|POST|`/scrims/{match}/rsvp`|A+P throttle:30,1|ScrimRsvpController@__invoke|routes/web.php:63|
|GET|`/calendar`|A|CalendarController@index|routes/web.php:64|
|POST|`/view-as`|A+P|ViewAsController@store|routes/web.php:68|
|DELETE|`/view-as`|A|ViewAsController@destroy|routes/web.php:69|
|GET|`/management/alliance/campaigns`|M|AllianceCampaignController@index|routes/web.php:80|
|POST|`/management/alliance/campaigns`|M|AllianceCampaignController@save|routes/web.php:81|
|PATCH|`/management/alliance/campaigns/{id}`|M|AllianceCampaignController@save|routes/web.php:82|
|POST|`/management/alliance/campaigns/{id}/{state}`|M|AllianceCampaignController@transition|routes/web.php:83|
|POST|`/management/alliance/campaigns/{id}/feature`|M|AllianceCampaignController@selectFeatured|routes/web.php:84|
|POST|`/management/alliance/campaigns/preview`|M|AllianceCampaignController@preview|routes/web.php:85|
|GET|`/management/alliance/campaigns/{campaign}/media`|M|AllianceCampaignController@previewMedia|routes/web.php:86|
|GET|`/management`|M|CommandOverviewController@__invoke|routes/web.php:87|
|GET|`/management/calendar`|M|CalendarController@index|routes/web.php:88|
|POST|`/management/calendar`|M throttle:30,1|CalendarController@store|routes/web.php:89|
|PATCH|`/management/calendar/{id}`|M throttle:30,1|CalendarController@update|routes/web.php:90|
|GET|`/management/scrims/records`|M|ScrimNegotiationController@records|routes/web.php:91|
|GET|`/management/scrims`|M|ScrimNegotiationController@index|routes/web.php:92|
|GET|`/management/scrims/builder`|M|ScrimBuilderController@create|routes/web.php:93|
|GET|`/management/scrims/{match}/builder`|M|ScrimBuilderController@edit|routes/web.php:94|
|POST|`/management/scrims`|M throttle:30,1|ScrimBuilderController@store|routes/web.php:95|
|PUT|`/management/scrims/{match}`|M throttle:30,1|ScrimBuilderController@update|routes/web.php:96|
|PUT|`/management/scrims/{match}/schedule`|M throttle:30,1|ScrimScheduleController@update|routes/web.php:97|
|POST|`/management/scrims/{match}/cancel`|M throttle:30,1|ScrimScheduleController@cancel|routes/web.php:98|
|POST|`/management/calendar/{id}/discord`|M throttle:10,1|CalendarController@publishDiscord|routes/web.php:99|
|POST|`/management/calendar/{id}/whatsapp`|M throttle:5,1|CalendarController@publishWhatsapp|routes/web.php:100|
|GET|`/management/roster/import`|M|RosterImportController@index|routes/web.php:101|
|POST|`/management/roster/import`|M|RosterImportController@store|routes/web.php:102|
|GET|`/management/roster/import/template`|M|RosterImportController@template|routes/web.php:103|
|POST|`/management/teams`|M|RosterController@team|routes/web.php:104|
|PATCH|`/management/teams/{team}`|M|RosterController@updateTeam|routes/web.php:105|
|DELETE|`/management/teams/{team}`|M|RosterController@destroyTeam|routes/web.php:106|
|POST|`/management/players/{profile}`|M|RosterController@update|routes/web.php:107|
|GET|`/management/players`|M|RosterController@index|routes/web.php:108|
|POST|`/management/players`|M|RosterController@store|routes/web.php:108|
|PUT/PATCH|`/management/players/{profile}`|M|RosterController@update|routes/web.php:108|
|DELETE|`/management/players/{profile}`|M|RosterController@destroy|routes/web.php:108|
|GET|`/management/roster`|M|RosterController@index|routes/web.php:109|
|POST|`/management/roster`|M|RosterController@store|routes/web.php:109|
|PUT/PATCH|`/management/roster/{profile}`|M|RosterController@update|routes/web.php:109|
|DELETE|`/management/roster/{profile}`|M|RosterController@destroy|routes/web.php:109|
|GET|`/management/staff`|M|StaffProfileController@index|routes/web.php:110|
|PATCH/POST|`/management/staff/{profile}`|M|StaffProfileController@update|routes/web.php:111|
|GET|`/management/settings`|M|SettingsController@index|routes/web.php:112|
|PATCH|`/management/settings`|M|SettingsController@update|routes/web.php:113|
|GET|`/superadmin`|S|INERTIA admin/Overview|routes/web.php:115|
|GET|`/superadmin/staff`|S|StaffController@index|routes/web.php:116|
|POST|`/superadmin/staff`|S|StaffController@store|routes/web.php:116|
|PUT/PATCH|`/superadmin/staff/{account}`|S|StaffController@update|routes/web.php:116|
|PATCH|`/superadmin/accounts/{account}/profile`|S|StaffController@profile|routes/web.php:117|
|POST|`/superadmin/accounts/{account}/profile`|S|StaffController@profile|routes/web.php:118|
|PATCH/POST|`/superadmin/official-staff/{profile}`|S|StaffController@officialProfile|routes/web.php:119|
|GET|`/superadmin/discord`|S|DiscordCenterController@__invoke|routes/web.php:120|
|GET|`/superadmin/system`|S|SystemController@index|routes/web.php:121|
|PATCH|`/superadmin/system/fonnte`|S|SystemController@updateFonnte|routes/web.php:122|
|POST|`/superadmin/system/fonnte/groups/refresh`|S throttle:3,1|SystemController@refreshFonnteGroups|routes/web.php:123|
|PATCH|`/superadmin/system/{flag}`|S|SystemController@update|routes/web.php:124|
|GET|`/management/content`|M|SiteContentController@index|routes/web.php:126|
|GET|`/superadmin/content`|S|SiteContentController@index|routes/web.php:126|
|POST|`/management/content/{section}/{id?}`|M|SiteContentController@save|routes/web.php:127|
|POST|`/superadmin/content/{section}/{id?}`|S|SiteContentController@save|routes/web.php:127|
|GET|`/management/accounts`|M|AccountController@index|routes/web.php:128|
|GET|`/superadmin/accounts`|S|AccountController@index|routes/web.php:128|
|POST|`/management/accounts`|M|AccountController@store|routes/web.php:128|
|POST|`/superadmin/accounts`|S|AccountController@store|routes/web.php:128|
|PUT/PATCH|`/management/accounts/{account}`|M|AccountController@update|routes/web.php:128|
|PUT/PATCH|`/superadmin/accounts/{account}`|S|AccountController@update|routes/web.php:128|
|DELETE|`/management/accounts/{account}`|M|AccountController@destroy|routes/web.php:128|
|DELETE|`/superadmin/accounts/{account}`|S|AccountController@destroy|routes/web.php:128|
|GET|`/management/logs`|M|ActivityLogController@index|routes/web.php:129|
|GET|`/superadmin/logs`|S|ActivityLogController@index|routes/web.php:129|
|GET|`/management/logs/{log}`|M|ActivityLogController@show|routes/web.php:130|
|GET|`/superadmin/logs/{log}`|S|ActivityLogController@show|routes/web.php:130|
|GET|`/login`|Fortify: (['guest:'.config('fortify.guard')])|AuthenticatedSessionController@create|vendor/laravel/fortify/routes/routes.php:32|
|POST|`/login`|Fortify: (array_filter([|AuthenticatedSessionController@store|vendor/laravel/fortify/routes/routes.php:43|
|POST|`/logout`|Fortify: ([config('fortify.auth_middleware', 'auth').':'.config('fortify.guard')])|AuthenticatedSessionController@destroy|vendor/laravel/fortify/routes/routes.php:49|
|GET|`/forgot-password`|Fortify: (['guest:'.config('fortify.guard')])|PasswordResetLinkController@create|vendor/laravel/fortify/routes/routes.php:56|
|GET|`/reset-password/{token}`|Fortify: (['guest:'.config('fortify.guard')])|NewPasswordController@create|vendor/laravel/fortify/routes/routes.php:60|
|POST|`/forgot-password`|Fortify: (['guest:'.config('fortify.guard')])|PasswordResetLinkController@store|vendor/laravel/fortify/routes/routes.php:65|
|POST|`/reset-password`|Fortify: (['guest:'.config('fortify.guard')])|NewPasswordController@store|vendor/laravel/fortify/routes/routes.php:69|
|GET|`/register`|Nonaktif · Fortify: (['guest:'.config('fortify.guard')])|RegisteredUserController@create|vendor/laravel/fortify/routes/routes.php:77|
|POST|`/register`|Nonaktif · Fortify: (['guest:'.config('fortify.guard')])|RegisteredUserController@store|vendor/laravel/fortify/routes/routes.php:82|
|GET|`/email/verify`|Fortify: ([config('fortify.auth_middleware', 'auth').':'.config('fortify.guard')])|EmailVerificationPromptController@__invoke|vendor/laravel/fortify/routes/routes.php:90|
|GET|`/email/verify/{id}/{hash}`|Fortify: ([config('fortify.auth_middleware', 'auth').':'.config('fortify.guard'), 'signed', 'throttle:'.$verificationLimiter])|VerifyEmailController@__invoke|vendor/laravel/fortify/routes/routes.php:95|
|POST|`/email/verification-notification`|Fortify: ([config('fortify.auth_middleware', 'auth').':'.config('fortify.guard'), 'throttle:'.$verificationLimiter])|EmailVerificationNotificationController@store|vendor/laravel/fortify/routes/routes.php:99|
|PUT|`/user/profile-information`|Nonaktif · Fortify: ([config('fortify.auth_middleware', 'auth').':'.config('fortify.guard')])|ProfileInformationController@update|vendor/laravel/fortify/routes/routes.php:106|
|PUT|`/user/password`|Nonaktif · Fortify: ([config('fortify.auth_middleware', 'auth').':'.config('fortify.guard')])|PasswordController@update|vendor/laravel/fortify/routes/routes.php:113|
|GET|`/user/confirm-password`|Fortify: ([config('fortify.auth_middleware', 'auth').':'.config('fortify.guard')])|ConfirmablePasswordController@show|vendor/laravel/fortify/routes/routes.php:120|
|GET|`/user/confirmed-password-status`|Fortify: ([config('fortify.auth_middleware', 'auth').':'.config('fortify.guard')])|ConfirmedPasswordStatusController@show|vendor/laravel/fortify/routes/routes.php:125|
|POST|`/user/confirm-password`|Fortify: ([config('fortify.auth_middleware', 'auth').':'.config('fortify.guard'), 'throttle:'.$confirmPasswordLimiter])|ConfirmablePasswordController@store|vendor/laravel/fortify/routes/routes.php:129|
|GET|`/two-factor-challenge`|Fortify: (['guest:'.config('fortify.guard')])|TwoFactorAuthenticatedSessionController@create|vendor/laravel/fortify/routes/routes.php:136|
|POST|`/two-factor-challenge`|Fortify: (array_filter([|TwoFactorAuthenticatedSessionController@store|vendor/laravel/fortify/routes/routes.php:141|
|POST|`/user/two-factor-authentication`|Fortify: ($twoFactorMiddleware)|TwoFactorAuthenticationController@store|vendor/laravel/fortify/routes/routes.php:151|
|POST|`/user/confirmed-two-factor-authentication`|Fortify: ($twoFactorMiddleware)|ConfirmedTwoFactorAuthenticationController@store|vendor/laravel/fortify/routes/routes.php:155|
|DELETE|`/user/two-factor-authentication`|Fortify: ($twoFactorMiddleware)|TwoFactorAuthenticationController@destroy|vendor/laravel/fortify/routes/routes.php:159|
|GET|`/user/two-factor-qr-code`|Fortify: ($twoFactorMiddleware)|TwoFactorQrCodeController@show|vendor/laravel/fortify/routes/routes.php:163|
|GET|`/user/two-factor-secret-key`|Fortify: ($twoFactorMiddleware)|TwoFactorSecretKeyController@show|vendor/laravel/fortify/routes/routes.php:167|
|GET|`/user/two-factor-recovery-codes`|Fortify: ($twoFactorMiddleware)|RecoveryCodeController@index|vendor/laravel/fortify/routes/routes.php:171|
|POST|`/user/two-factor-recovery-codes`|Fortify: ($twoFactorMiddleware)|RecoveryCodeController@store|vendor/laravel/fortify/routes/routes.php:175|
|GET|`/passkeys/login/options`|Fortify: ($passkeyGuestMiddleware)|PasskeyLoginController@index|vendor/laravel/fortify/routes/routes.php:194|
|POST|`/passkeys/login`|Fortify: ($passkeyGuestMiddleware)|PasskeyLoginController@store|vendor/laravel/fortify/routes/routes.php:198|
|GET|`/passkeys/confirm/options`|Fortify: ($passkeyConfirmMiddleware)|PasskeyConfirmationController@index|vendor/laravel/fortify/routes/routes.php:202|
|POST|`/passkeys/confirm`|Fortify: ($passkeyConfirmMiddleware)|PasskeyConfirmationController@store|vendor/laravel/fortify/routes/routes.php:206|
|GET|`/user/passkeys/options`|Fortify: ($passkeyManageMiddleware)|PasskeyRegistrationController@index|vendor/laravel/fortify/routes/routes.php:210|
|POST|`/user/passkeys`|Fortify: ($passkeyManageMiddleware)|PasskeyRegistrationController@store|vendor/laravel/fortify/routes/routes.php:214|
|DELETE|`/user/passkeys/{passkey}`|Fortify: ($passkeyMiddleware)|PasskeyRegistrationController@destroy|vendor/laravel/fortify/routes/routes.php:218|

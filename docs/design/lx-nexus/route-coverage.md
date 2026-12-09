# Live route coverage and future mapping
Source: main fe7f645, routes/web.php + routes/settings.php and resources/js/pages tree inspected. No changes in this plan. All new Scrim V2 destinations are proposed until API/route agreement. Public home / and /roster remain intact; roster public consent still enforced. No fake route for new UI.
| Existing screen/route | Destination |
|---|---|
| Dashboard /dashboard | REF-01 |
| /calendar, /management/calendar + create/edit/publish | REF-04; V1 mutation intact; future authoritative V2 builder separate |
| /roster public | REF-11 link; public site unchanged |
| /management, /superadmin | REF-12 |
| /management/accounts, /superadmin/accounts | REF-18 |
| /management/players, /management/roster, teams mutations | REF-19 |
| /management/staff, /superadmin/staff, official-staff/account profile mutations | REF-20 |
| /management/roster/import + template | REF-21 |
| /management/content, /superadmin/content, /management/settings | REF-22 |
| /management/logs, /superadmin/logs and detail | REF-23 |
| /superadmin/system, /superadmin/discord | REF-24 |
| /settings/profile, roster-profile, profile avatar, delete | REF-25 |
| /settings/security, password | REF-26 |
| /settings/appearance | REF-27 |
| Fortify auth pages: Login, ConfirmPassword, ForgotPassword, ResetPassword, TwoFactorChallenge, VerifyEmail | REF-28; verify actual enabled route inventory later |
| /view-as POST/DELETE | REF-29 |
| Future Scrim overview, negotiation, builder, detail, results, records, media, map, manual Discord | REF-02/03/05–10/14 |
Preserve all existing public/authorized paths, redirects, permission guards, rate limits and data privacy. No route names invented from conceptual menu. Member no Command; effective role governs View As; public site branding unchanged. Existing feature coverage is design mapping, not proof of visual/functional runtime acceptance.

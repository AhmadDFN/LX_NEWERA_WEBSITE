# Arsitektur kandidat

Laravel menangani request dan policy, Inertia menghubungkan Laravel dengan Svelte. HTTP: public/index.php:9-20. CLI: artisan:10-18. Registrasi web/API/console dan middleware: bootstrap/app.php:12-34. Layout: resources/js/app.ts:11-36.

```mermaid
flowchart TD
 HTTP --> Laravel --> Web
 Web --> Public --> Inertia
 Web --> Fortify --> Workspace
 Workspace --> Member --> Inertia
 Workspace --> Management --> Services
 Workspace --> Superadmin --> Services
 Services --> Storage
 Services --> DB
 Services --> Inertia
 Inertia --> Svelte
 CLI --> Scheduler
```

Jalur utama: [route](ROUTE_MATRIX.md), [data](DATA_ARCHITECTURE.md), [akses](SECURITY_AND_PRIVACY.md). Integrasi kalender melalui HTTP langsung (app/Services/FonnteAgendaPublisher.php:75-93; app/Services/CalendarDiscordSync.php:129-138). Scheduler rekonsiliasi terdaftar di routes/console.php:11, bukan bukti cron aktif. Queue default database (config/queue.php:16). Build biasa public/build vs LX_RELEASE_BUILD=1 public/lx-build (vite.config.ts:19-23); Laravel memilih berdasarkan marker dan kondisi hot/local (app/Providers/AppServiceProvider.php:33-34).
